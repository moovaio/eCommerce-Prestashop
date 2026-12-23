<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaAddress
{
    /**
     * @return array|null the "to" of the API
     */
    public static function destination($idAddress)
    {
        $row = Db::getInstance()->getRow(
            'SELECT * FROM ' . _DB_PREFIX_ . 'address WHERE id_address = ' . (int) $idAddress
        );
        if (!$row) {
            return null;
        }
        $country = new Country((int) $row['id_country'], (int) Configuration::get('PS_LANG_DEFAULT'));
        $state = self::column('state') === 'id_state'
            ? (string) (new State((int) $row['id_state']))->name
            : self::mapped($row, 'state');

        $street = self::mapped($row, 'address');
        if (!Configuration::get('GOOGLE_API_KEY')) {
            $street = implode(',', array_filter([$street, self::mapped($row, 'city'), $state, $country->name]));
        }

        $lat = self::mapped($row, 'lat');
        $lng = self::mapped($row, 'lng');
        $address = $lat && $lng
            ? ['addressDescription' => $street, 'coords' => ['lat' => $lat, 'lng' => $lng]]
            : ['address' => $street];

        return $address + [
            'floor' => self::mapped($row, 'floor'),
            'postalCode' => self::mapped($row, 'postalCode'),
            'instructions' => self::mapped($row, 'instructions'),
            'phone' => $row['phone'] ?: $row['phone_mobile'],
            'country' => $country->iso_code,
        ];
    }

    public static function column($field)
    {
        $default = isset(MoovaSettings::ADDRESS_MAP[$field]) ? MoovaSettings::ADDRESS_MAP[$field] : 'disabled';

        return Configuration::get('MAP_MOOVA_CHECKOUT_' . $field) ?: $default;
    }

    private static function mapped(array $row, $field)
    {
        $column = self::column($field);

        return empty($row[$column]) ? '' : (string) $row[$column];
    }

    public static function columns()
    {
        $columns = Db::getInstance()->executeS('SHOW COLUMNS FROM ' . _DB_PREFIX_ . 'address');

        return array_column($columns ?: [], 'Field');
    }

    /** @return array the places that match what the merchant typed */
    public static function search($text)
    {
        $text = mb_substr(trim(strip_tags($text)), 0, 255);
        if (mb_strlen($text) < 4) {
            return [];
        }
        $response = MoovaApi::active()->call('GET', '/autocomplete', ['query' => $text], 6);
        $places = [];
        foreach ($response['body'] as $place) {
            if (is_array($place) && !empty($place['place_id']) && !empty($place['main_text'])) {
                $places[] = [
                    'id' => (string) $place['place_id'],
                    'main' => (string) $place['main_text'],
                    'address' => implode(', ', array_filter([(string) $place['main_text'], (string) ($place['secondary_text'] ?? '')])),
                ];
            }
        }

        return $places;
    }

    /** @return array the "from" of the API */
    public static function origin()
    {
        return [
            'address' => (string) Configuration::get('MOOVA_ORIGIN_ADDRESS'),
            'googlePlaceId' => (string) Configuration::get('MOOVA_ORIGIN_GOOGLE_PLACE_ID'),
            'floor' => (string) Configuration::get('MOOVA_ORIGIN_FLOOR'),
            'apartment' => (string) Configuration::get('MOOVA_ORIGIN_APARTMENT'),
            'instructions' => (string) Configuration::get('MOOVA_ORIGIN_COMMENT'),
            'contact' => [
                'firstName' => (string) Configuration::get('MOOVA_ORIGIN_NAME'),
                'lastName' => (string) Configuration::get('MOOVA_ORIGIN_SURNAME'),
                'email' => (string) Configuration::get('MOOVA_ORIGIN_EMAIL'),
                'phone' => (string) Configuration::get('MOOVA_ORIGIN_PHONE'),
            ],
            'country' => '',
        ];
    }
}
