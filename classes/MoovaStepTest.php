<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaStepTest
{
    const PRODUCT_LIMIT = 200;

    public static function products()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT p.id_product, pl.name, p.weight, p.width, p.height, p.depth
            FROM ' . _DB_PREFIX_ . 'product p' . Shop::addSqlAssociation('product', 'p') . '
            INNER JOIN ' . _DB_PREFIX_ . 'product_lang pl ON pl.id_product = p.id_product
                AND pl.id_lang = ' . (int) Context::getContext()->language->id . Shop::addSqlRestrictionOnLang('pl') . '
            WHERE product_shop.active = 1 AND p.is_virtual = 0
            ORDER BY pl.name LIMIT ' . self::PRODUCT_LIMIT
        );
        $products = [];
        foreach ($rows ?: [] as $row) {
            $products[(int) $row['id_product']] = sprintf(
                '%s · %s kg · %s × %s × %s cm',
                $row['name'],
                self::number($row['weight']),
                self::number($row['depth']),
                self::number($row['width']),
                self::number($row['height'])
            );
        }

        return $products;
    }

    private static function number($value)
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',');
    }

    public static function view()
    {
        return ['products' => self::products()];
    }

    /**
     * Same request and same price rules as the checkout, without a cart.
     *
     * @return array options, or the message that says what is missing
     */
    public static function quote($address, $detail, $idProduct)
    {
        $module = Moova::i();
        if (!MoovaSetup::isDone(MoovaSetup::ORIGIN)) {
            return self::failed($module->l('Falta la dirección de origen. Cargala en el paso Origen.', 'moovasteptest'));
        }
        if ($address === '') {
            return self::failed($module->l('Escribí la dirección de entrega.', 'moovasteptest'));
        }
        $product = new Product((int) $idProduct, false, (int) Context::getContext()->language->id);
        if (!Validate::isLoadedObject($product)) {
            return self::failed($module->l('Elegí un producto.', 'moovasteptest'));
        }
        $active = MoovaShippingTypes::active();
        if (!$active) {
            return self::failed($module->l('No tenés envíos activos. Activá Regular o Día siguiente en el paso Checkout.', 'moovasteptest'));
        }
        $place = self::locate($detail !== '' ? $detail : $address);
        $zone = new Zone($place['zone']);
        $offered = array_filter($active, function ($type) use ($place) {
            return in_array($place['zone'], MoovaShippingTypes::zoneIds(MoovaShippingTypes::carrier($type)), true);
        });
        if (!$offered) {
            return self::failed(sprintf($module->l('La dirección está en la zona %s, donde no ofrecés envíos de Moova. Sumala en el paso Checkout.', 'moovasteptest'), $zone->name));
        }

        $item = [
            'name' => $product->name,
            'price' => (float) Product::getPriceStatic($product->id, true),
            'weight' => (float) $product->weight,
            'depth' => $product->depth,
            'width' => $product->width,
            'height' => $product->height,
            'quantity' => 1,
        ];
        $to = ['address' => $address, 'floor' => '', 'postalCode' => '', 'instructions' => '', 'phone' => '', 'country' => $place['iso']];
        $options = [];
        $reasons = [];
        foreach ($offered as $type) {
            $quote = MoovaQuoter::quote($type, $to, [$item]);
            if ($quote['price'] === null) {
                $reasons[] = MoovaShippingTypes::label($type) . ': ' . $quote['reason'];
                continue;
            }
            $carrier = MoovaShippingTypes::carrier($type);
            $options[] = [
                'name' => $carrier->name,
                'delay' => $carrier->delay[(int) Context::getContext()->language->id] ?? '',
                'price' => self::buyerPrice($type, $carrier, $quote['price'], $product, $place),
            ];
        }
        if (!$options) {
            if ($item['weight'] <= 0 || $item['depth'] <= 0 || $item['width'] <= 0 || $item['height'] <= 0) {
                $reasons[] = $module->l('Al producto le faltan el peso o las medidas: cargalos en su ficha.', 'moovasteptest');
            }

            return self::failed(implode("\n", $reasons));
        }
        Configuration::updateValue('MOOVA_SETUP_TEST', 1);
        self::remember(true);

        return ['ok' => true, 'options' => $options, 'warnings' => $reasons, 'zone' => sprintf($module->l('Zona de envío detectada: %s.', 'moovasteptest'), $zone->name)];
    }

    private static function failed($message)
    {
        self::remember(false);

        return ['ok' => false, 'message' => $message];
    }

    private static function key()
    {
        return 'MOOVA_LAST_TEST_' . strtoupper(MoovaSettings::environment());
    }

    private static function remember($ok)
    {
        Configuration::updateValue(self::key(), time() . ':' . (int) $ok);
    }

    private static function buyerPrice($type, Carrier $carrier, $tariff, Product $product, array $place)
    {
        $total = (float) Product::getPriceStatic($product->id, false);
        $free = (float) Configuration::get('PS_SHIPPING_FREE_PRICE');
        if ($free > 0 && (float) Product::getPriceStatic($product->id, true) >= $free) {
            $price = 0;
        } else {
            $destination = new Address();
            $destination->id_country = $place['country'];
            $destination->id_state = $place['state'];
            $price = MoovaShippingTypes::price($type, $tariff, $total) * (1 + $carrier->getTaxesRate($destination) / 100);
        }

        return $price > 0 ? MoovaSettings::money($price) : Moova::i()->l('Gratis', 'moovasteptest');
    }

    /**
     * The zone comes from the province and country at the end of the address, like PrestaShop does with the buyer's.
     */
    private static function locate($address)
    {
        $parts = array_reverse(array_filter(array_map('trim', explode(',', $address))));
        $idCountry = 0;
        foreach ($parts as $part) {
            $idCountry = (int) Country::getIdByName(null, $part);
            if ($idCountry) {
                break;
            }
        }
        $idCountry = $idCountry ?: (int) Configuration::get('PS_COUNTRY_DEFAULT');
        $country = new Country($idCountry);
        $state = null;
        $rows = State::getStatesByIdCountry($idCountry);
        $states = array_change_key_case(array_column($rows, null, 'name'), CASE_LOWER);
        $byIso = array_column($rows, null, 'iso_code');
        foreach ($parts as $part) {
            // Google calls the city "Buenos Aires" and the province "Provincia de Buenos Aires".
            if ($country->iso_code === 'AR' && isset($byIso['C']) && preg_match('/^(\w+ )?(buenos aires|caba|(cdad\.?|ciudad)( aut[oó]noma)? de buenos aires)$/iu', $part)) {
                $state = $byIso['C'];
                break;
            }
            $name = mb_strtolower(preg_replace('/^(provincia de|province of)\s+/iu', '', $part));
            if (isset($states[$name])) {
                $state = $states[$name];
                break;
            }
        }

        return [
            'country' => $idCountry,
            'iso' => $country->iso_code,
            'state' => $state ? (int) $state['id_state'] : 0,
            'zone' => $state ? (int) $state['id_zone'] : (int) $country->id_zone,
        ];
    }

    public static function lastFailed()
    {
        return substr((string) Configuration::get(self::key()), -2) === ':0';
    }

    public static function summary()
    {
        $module = Moova::i();
        $last = explode(':', (string) Configuration::get(self::key()));
        if (count($last) !== 2) {
            return $module->l('Todavía no hiciste una prueba en este entorno', 'moovasteptest');
        }

        return sprintf(
            $last[1] ? $module->l('Última prueba %s: cotizó bien', 'moovasteptest') : $module->l('Última prueba %s: no cotizó', 'moovasteptest'),
            MoovaSettings::relativeDate($last[0])
        );
    }
}
