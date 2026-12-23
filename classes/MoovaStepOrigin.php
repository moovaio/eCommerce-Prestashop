<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaStepOrigin
{
    const FIELDS = [
        'address' => 'MOOVA_ORIGIN_ADDRESS',
        'place_id' => 'MOOVA_ORIGIN_GOOGLE_PLACE_ID',
        'floor' => 'MOOVA_ORIGIN_FLOOR',
        'apartment' => 'MOOVA_ORIGIN_APARTMENT',
        'comment' => 'MOOVA_ORIGIN_COMMENT',
        'name' => 'MOOVA_ORIGIN_NAME',
        'surname' => 'MOOVA_ORIGIN_SURNAME',
        'email' => 'MOOVA_ORIGIN_EMAIL',
        'phone' => 'MOOVA_ORIGIN_PHONE',
    ];

    public static function values()
    {
        $values = [];
        foreach (self::FIELDS as $name => $key) {
            $values[$name] = (string) Configuration::get($key);
        }
        $values['place_for'] = $values['address'];
        if ($values['name'] . $values['surname'] . $values['email'] . $values['phone'] === '') {
            $employee = Context::getContext()->employee;
            $values['name'] = (string) $employee->firstname;
            $values['surname'] = (string) $employee->lastname;
            $values['email'] = (string) Configuration::get('PS_SHOP_EMAIL');
            $values['phone'] = (string) Configuration::get('PS_SHOP_PHONE');
        }

        return $values;
    }

    public static function read(array $post)
    {
        $values = [];
        foreach (self::FIELDS as $name => $key) {
            $value = isset($post[$name]) && is_string($post[$name]) ? $post[$name] : '';
            $values[$name] = self::clean($value);
        }
        $picked = isset($post['suggestion']) && is_string($post['suggestion']) ? explode('|', $post['suggestion'], 2) : [];
        $values['place_for'] = isset($post['place_for']) && is_string($post['place_for']) ? self::clean($post['place_for']) : '';
        // The place belongs to the text it was chosen with; edited by hand, it is another address.
        if ($values['place_for'] !== $values['address']) {
            $values['place_id'] = '';
        }
        if ($values['place_id'] === '' && count($picked) === 2) {
            $values['place_id'] = self::clean($picked[0]);
            $values['address'] = $values['place_for'] = self::clean($picked[1]);
        }

        return $values;
    }

    private static function clean($text)
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 0, 255);
    }

    public static function validate(array $values)
    {
        $module = Moova::i();
        $errors = [];
        $unchanged = $values['address'] !== '' && $values['address'] === self::clean((string) Configuration::get('MOOVA_ORIGIN_ADDRESS'));
        if ($values['address'] === '') {
            $errors['address'] = $module->l('Escribí la dirección y elegí una opción de la lista.', 'moovasteporigin');
        } elseif ($values['place_id'] === '' && !$unchanged) {
            $errors['address'] = $module->l('Falta validar la dirección: elegí una opción de la lista.', 'moovasteporigin');
        }
        foreach (['name', 'surname', 'email', 'phone'] as $field) {
            if ($values[$field] === '') {
                $errors[$field] = $module->l('Completá este campo.', 'moovasteporigin');
            }
        }
        if ($values['email'] !== '' && !Validate::isEmail($values['email'])) {
            $errors['email'] = $module->l('Escribí un email válido, como nombre@tienda.com.', 'moovasteporigin');
        }
        $digits = strlen(preg_replace('/\D/', '', $values['phone']));
        if ($values['phone'] !== '' && (!preg_match('/^[0-9 +\-().]+$/', $values['phone']) || $digits < 8 || $digits > 15)) {
            $errors['phone'] = $module->l('Revisá el teléfono: con código de área, de 8 a 15 números y sin letras.', 'moovasteporigin');
        }

        return $errors;
    }

    public static function save(array $values)
    {
        foreach (self::FIELDS as $name => $key) {
            Configuration::updateValue($key, $values[$name]);
        }
    }

    public static function redisplay(array $values)
    {
        return $values;
    }

    public static function storeAddress()
    {
        $street = trim((string) Configuration::get('PS_SHOP_ADDR1'));
        if ($street === '') {
            return '';
        }
        $state = new State((int) Configuration::get('PS_SHOP_STATE_ID'));
        $country = new Country((int) Configuration::get('PS_SHOP_COUNTRY_ID'), (int) Configuration::get('PS_LANG_DEFAULT'));

        return implode(', ', array_filter([$street, trim((string) Configuration::get('PS_SHOP_CITY')), $state->name, $country->name]));
    }

    public static function mapsUrl($address, $placeId)
    {
        $url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);

        return $placeId === '' ? $url : $url . '&query_place_id=' . rawurlencode($placeId);
    }

    public static function view(array $values)
    {
        $store = self::storeAddress();

        return [
            'validated' => $values['address'] !== '' && $values['place_id'] !== '',
            'suggestions' => $values['address'] !== '' && $values['place_id'] === '' && $values['place_for'] !== $values['address'] ? MoovaAddress::search($values['address']) : [],
            'store_address' => $store !== '' && strpos($values['address'], (string) Configuration::get('PS_SHOP_ADDR1')) === false ? $store : '',
            'maps_url' => self::mapsUrl($values['address'], $values['place_id']),
        ];
    }

    public static function summary($long = false)
    {
        $address = explode(',', (string) Configuration::get('MOOVA_ORIGIN_ADDRESS'));
        $street = trim(array_shift($address));
        $unit = trim(Configuration::get('MOOVA_ORIGIN_FLOOR') . ' ' . Configuration::get('MOOVA_ORIGIN_APARTMENT'));
        $city = isset($address[0]) ? trim($address[0]) : '';
        if ($long && $unit !== '') {
            $street .= ', ' . sprintf(Moova::i()->l('piso %s', 'moovasteporigin'), $unit);
        }

        return implode(', ', array_filter([$street, $city]));
    }
}
