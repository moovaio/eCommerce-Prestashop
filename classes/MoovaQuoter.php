<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaQuoter
{
    // PrestaShop asks for the same price several times per page.
    private static $cache = [];

    public static function payload($type, array $to, array $items)
    {
        return [
            'from' => MoovaAddress::origin(),
            'to' => $to,
            'description' => isset($to['description']) ? $to['description'] : '',
            'conf' => ['assurance' => false],
            'items' => self::items($items),
            'type' => $type,
            'flow' => 'manual',
        ];
    }

    private static function items(array $items)
    {
        return array_values(array_map(function ($item) {
            $prefix = isset($item['name']) ? '' : 'product_';

            return [
                'name' => $item[$prefix . 'name'],
                'price' => $item[$prefix . 'price'],
                'weight' => $item['weight'] * 1000,
                'length' => $item['depth'],
                'width' => $item['width'],
                'height' => $item['height'],
                'quantity' => $item[$prefix . 'quantity'],
            ];
        }, $items));
    }

    /**
     * @return array price is null when Moova did not quote, and reason says why
     */
    public static function quote($type, array $to, array $items)
    {
        $payload = self::payload($type, $to, $items);
        $key = md5(MoovaSettings::environment() . json_encode($payload));
        if (!isset(self::$cache[$key])) {
            self::$cache[$key] = self::request($payload);
        }

        return self::$cache[$key];
    }

    private static function request(array $payload)
    {
        $api = MoovaApi::active();
        $first = $api->call('POST', '/b2b/budgets/estimate', $payload, MoovaApi::QUOTE_TIMEOUT);
        $response = $first;
        // An answer without a price may still have one for the postal code; with no answer, a retry only delays the checkout.
        if (empty($response['body']['budget_id']) && $response['status'] > 0 && $response['status'] !== 401 && !empty($payload['to']['postalCode'])) {
            unset($payload['to']['address'], $payload['to']['coords']);
            $response = $api->call('POST', '/b2b/budgets/estimate', $payload, MoovaApi::QUOTE_TIMEOUT);
        }
        if (!empty($response['body']['budget_id']) && isset($response['body']['price']) && is_numeric($response['body']['price'])) {
            return ['price' => (float) $response['body']['price'], 'reason' => ''];
        }

        return ['price' => null, 'reason' => self::reason($first)];
    }

    private static function reason(array $response)
    {
        $module = Moova::i();
        if ($response['status'] === 0 || $response['status'] >= 500) {
            return $module->l('No pudimos comunicarnos con Moova. Probá de nuevo en unos minutos.', 'moovaquoter');
        }
        if ($response['status'] === 401) {
            return $module->l('Moova no aceptó las credenciales. Revisalas en el paso Conectar.', 'moovaquoter');
        }
        $message = isset($response['body']['message']) && is_string($response['body']['message']) ? trim(strip_tags($response['body']['message'])) : '';
        if ($message === 'To address not found') {
            return $module->l('No encontramos la dirección de entrega. Revisá calle, número, ciudad y provincia.', 'moovaquoter');
        }
        if ($message === 'From address not found') {
            return $module->l('No encontramos la dirección de origen. Revisala en el paso Origen.', 'moovaquoter');
        }
        if ($message !== '') {
            return sprintf($module->l('Moova respondió: %s', 'moovaquoter'), mb_substr($message, 0, 300));
        }

        return $module->l('Moova no devolvió un precio para este envío.', 'moovaquoter');
    }
}
