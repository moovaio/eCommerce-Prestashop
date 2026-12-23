<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaStepCheckout
{
    const AMOUNTS = ['fixed' => 'FIXED_PRICE', 'min' => 'MIN_PRICE', 'max' => 'MAX_PRICE', 'free_from' => 'FREE_SHIPPING_FROM', 'extra' => 'EXTRA'];

    /** @return array id => name */
    public static function zones()
    {
        return array_column(Zone::getZones(true), 'name', 'id_zone');
    }

    public static function values()
    {
        $values = [
            'types' => [],
            'logo' => Configuration::get('MOOVA_SHOW_LOGO') === false || Configuration::get('MOOVA_SHOW_LOGO'),
            'google_key' => (string) Configuration::get('GOOGLE_API_KEY'),
            'map' => [],
        ];
        foreach (MoovaShippingTypes::ALL as $type) {
            $carrier = MoovaShippingTypes::carrier($type);
            $row = [
                'on' => $carrier && $carrier->active,
                'name' => $carrier ? $carrier->name : MoovaShippingTypes::label($type),
                'delay' => self::delays($carrier, $type),
                'zones' => $carrier ? MoovaShippingTypes::zoneIds($carrier) : [],
                'mode' => MoovaShippingTypes::get($type, 'PRICE_MODE'),
                'free' => (bool) MoovaShippingTypes::get($type, 'FREE_SHIPPING'),
            ];
            foreach (self::AMOUNTS as $name => $key) {
                $amount = MoovaShippingTypes::get($type, $key);
                $row[$name] = is_numeric($amount) ? MoovaSettings::formatAmount($amount) : '';
            }
            $values['types'][$type] = $row;
        }
        $columns = MoovaAddress::columns();
        foreach (MoovaSettings::ADDRESS_MAP as $field => $default) {
            $column = MoovaAddress::column($field);
            $values['map'][$field] = in_array($column, $columns, true) ? $column : 'disabled';
        }

        return $values;
    }

    /** @return array id_lang => text */
    private static function delays($carrier, $type)
    {
        $delays = [];
        foreach (array_keys(self::languages()) as $idLang) {
            $delays[$idLang] = $carrier && !empty($carrier->delay[$idLang]) ? $carrier->delay[$idLang] : MoovaShippingTypes::defaultDelay($type);
        }

        return $delays;
    }

    private static function languages()
    {
        return array_map('strtoupper', array_column(Language::getLanguages(false), 'iso_code', 'id_lang'));
    }

    public static function read(array $post)
    {
        $text = function ($data, $key) {
            return isset($data[$key]) && is_string($data[$key]) ? trim(strip_tags($data[$key])) : '';
        };
        $values = ['types' => [], 'logo' => !empty($post['logo']), 'google_key' => $text($post, 'google_key'), 'map' => []];
        foreach (MoovaShippingTypes::ALL as $type) {
            $data = isset($post['types'][$type]) && is_array($post['types'][$type]) ? $post['types'][$type] : [];
            $row = [
                'on' => !empty($data['on']),
                'name' => $text($data, 'name'),
                'delay' => [],
                'zones' => array_map('intval', isset($data['zones']) && is_array($data['zones']) ? $data['zones'] : []),
                'mode' => in_array($text($data, 'mode'), MoovaShippingTypes::PRICE_MODES, true) ? $text($data, 'mode') : MoovaShippingTypes::PRICE_MOOVA,
                'free' => !empty($data['free']),
            ];
            foreach (array_keys(self::languages()) as $idLang) {
                $row['delay'][$idLang] = $text(isset($data['delay']) && is_array($data['delay']) ? $data['delay'] : [], $idLang);
            }
            foreach (self::AMOUNTS as $name => $key) {
                $row[$name] = $text($data, $name);
            }
            $values['types'][$type] = $row;
        }
        $columns = MoovaAddress::columns();
        foreach (MoovaSettings::ADDRESS_MAP as $field => $default) {
            $column = isset($post['map']) && is_array($post['map']) ? $text($post['map'], $field) : $default;
            $values['map'][$field] = in_array($column, $columns, true) ? $column : 'disabled';
        }

        return $values;
    }

    public static function validate(array $values)
    {
        $module = Moova::i();
        $errors = [];
        foreach ($values['types'] as $type => $row) {
            // A type that is off keeps what it had, so only what will be used has to be right.
            if (!$row['on']) {
                continue;
            }
            $amounts = [];
            foreach (self::AMOUNTS as $name => $key) {
                $amounts[$name] = $row[$name] === '' ? null : MoovaSettings::parseAmount($row[$name]);
                if ($row[$name] !== '' && $amounts[$name] === null && self::isUsed($row, $name)) {
                    $errors[$type . '_' . $name] = $module->l('Escribí un monto, como 2.900.', 'moovastepcheckout');
                }
            }
            if ($row['name'] === '' || !Validate::isCarrierName($row['name']) || mb_strlen($row['name']) > 64) {
                $errors[$type . '_name'] = $module->l('Escribí un nombre de hasta 64 letras, sin llaves ni signos de mayor o menor.', 'moovastepcheckout');
            }
            foreach ($row['delay'] as $delay) {
                if ($delay === '' || !Validate::isGenericName($delay) || mb_strlen($delay) > 512) {
                    $errors[$type . '_delay'] = $module->l('Escribí el plazo de entrega, sin llaves ni signos de mayor o menor.', 'moovastepcheckout');
                }
            }
            if ($row['mode'] === MoovaShippingTypes::PRICE_FIXED && !$amounts['fixed']) {
                $errors[$type . '_fixed'] = $module->l('Escribí el precio fijo.', 'moovastepcheckout');
            }
            if ($row['mode'] === MoovaShippingTypes::PRICE_RANGE) {
                if (!$amounts['max']) {
                    $errors[$type . '_max'] = $module->l('Escribí el máximo.', 'moovastepcheckout');
                } elseif ((float) $amounts['min'] > $amounts['max']) {
                    $errors[$type . '_min'] = $module->l('El mínimo no puede ser mayor que el máximo.', 'moovastepcheckout');
                }
            }
            if ($row['free'] && !$amounts['free_from']) {
                $errors[$type . '_free_from'] = $module->l('Escribí desde qué monto es gratis.', 'moovastepcheckout');
            }
        }

        return $errors;
    }

    private static function isUsed(array $row, $amount)
    {
        $modes = ['fixed' => MoovaShippingTypes::PRICE_FIXED, 'min' => MoovaShippingTypes::PRICE_RANGE, 'max' => MoovaShippingTypes::PRICE_RANGE];

        return $amount === 'extra' || ($amount === 'free_from' && $row['free']) || (isset($modes[$amount]) && $row['mode'] === $modes[$amount]);
    }

    public static function save(array $values)
    {
        foreach ($values['types'] as $type => $row) {
            $carrier = MoovaShippingTypes::carrier($type);
            if (!$carrier && $row['on']) {
                // Someone deleted it from PrestaShop's own carriers screen.
                (new MoovaInstaller(Moova::i()))->addCarrier($type, true);
                $carrier = MoovaShippingTypes::carrier($type);
            }
            if (!$carrier) {
                continue;
            }
            $carrier->active = $row['on'];
            if ($row['on']) {
                self::saveType($type, $row, $carrier);
            }
            $carrier->update();
            MoovaInstaller::setLogo($carrier, $values['logo']);
        }
        Configuration::updateValue('MOOVA_SHOW_LOGO', (int) $values['logo']);
        Configuration::updateValue('GOOGLE_API_KEY', $values['google_key']);
        foreach ($values['map'] as $field => $column) {
            Configuration::updateValue('MAP_MOOVA_CHECKOUT_' . $field, $column);
        }
        Configuration::updateValue('MOOVA_SETUP_CHECKOUT', 1);
    }

    private static function saveType($type, array $row, Carrier $carrier)
    {
        $carrier->name = $row['name'];
        $carrier->delay = $row['delay'];
        $current = MoovaShippingTypes::zoneIds($carrier);
        foreach (array_keys(self::zones()) as $idZone) {
            $wanted = in_array((int) $idZone, $row['zones'], true);
            if ($wanted && !in_array((int) $idZone, $current, true)) {
                $carrier->addZone((int) $idZone);
            } elseif (!$wanted && in_array((int) $idZone, $current, true)) {
                $carrier->deleteZone((int) $idZone);
            }
        }
        MoovaShippingTypes::set($type, 'PRICE_MODE', $row['mode']);
        MoovaShippingTypes::set($type, 'FREE_SHIPPING', (int) $row['free']);
        foreach (self::AMOUNTS as $name => $key) {
            $amount = MoovaSettings::parseAmount($row[$name]);
            MoovaShippingTypes::set($type, $key, $amount === null ? '' : (string) $amount);
        }
        // PrestaShop's own handling fee would be charged on top of this one.
        if ((float) MoovaShippingTypes::get($type, 'EXTRA') > 0) {
            $carrier->shipping_handling = false;
        }
    }

    public static function redisplay(array $values)
    {
        return $values;
    }

    public static function view(array $values)
    {
        $module = Moova::i();
        $labels = [];
        foreach (MoovaShippingTypes::ALL as $type) {
            $labels[$type] = MoovaShippingTypes::label($type);
        }

        return [
            'labels' => $labels,
            'languages' => self::languages(),
            'example' => [MoovaShippingTypes::REGULAR => 3450, MoovaShippingTypes::NEXT_DAY => 4900],
            'origin' => MoovaStepOrigin::summary(),
            'zones' => self::zones(),
            'zones_url' => Context::getContext()->link->getAdminLink('AdminZones'),
            'currency' => MoovaSettings::currencySign(),
            'columns' => MoovaAddress::columns(),
            'map_labels' => [
                'address' => $module->l('Calle y número', 'moovastepcheckout'),
                'floor' => $module->l('Piso y departamento', 'moovastepcheckout'),
                'instructions' => $module->l('Indicaciones', 'moovastepcheckout'),
                'city' => $module->l('Ciudad', 'moovastepcheckout'),
                'state' => $module->l('Provincia', 'moovastepcheckout'),
                'postalCode' => $module->l('Código postal', 'moovastepcheckout'),
            ],
        ];
    }

    /** @return string "Regular en CABA y Gran Buenos Aires · Día siguiente en CABA" */
    public static function summary()
    {
        $module = Moova::i();
        $zones = self::zones();
        $parts = [];
        foreach (MoovaShippingTypes::active() as $type) {
            $names = array_values(array_intersect_key($zones, array_flip(MoovaShippingTypes::zoneIds(MoovaShippingTypes::carrier($type)))));
            if (!$names) {
                $where = $module->l('%s sin zonas', 'moovastepcheckout');
            } elseif (count($names) === count($zones)) {
                $where = $module->l('%s en todas tus zonas', 'moovastepcheckout');
            } else {
                $last = array_pop($names);
                $list = $names ? implode(', ', $names) . $module->l(' y ', 'moovastepcheckout') . $last : $last;
                $where = $module->l('%s en ', 'moovastepcheckout') . str_replace('%', '%%', $list);
            }
            $parts[] = sprintf($where, MoovaShippingTypes::label($type));
        }

        return implode(' · ', $parts);
    }
}
