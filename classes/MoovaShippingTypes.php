<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaShippingTypes
{
    const REGULAR = 'regular';
    const NEXT_DAY = 'next_day';
    const ALL = [self::REGULAR, self::NEXT_DAY];

    const PRICE_MOOVA = 'default';
    const PRICE_FIXED = 'fixed';
    const PRICE_RANGE = 'range';
    const PRICE_MODES = [self::PRICE_MOOVA, self::PRICE_FIXED, self::PRICE_RANGE];

    const DEFAULTS = [
        'PRICE_MODE' => self::PRICE_MOOVA,
        'FIXED_PRICE' => '',
        'MIN_PRICE' => '',
        'MAX_PRICE' => '',
        'FREE_SHIPPING' => 0,
        'FREE_SHIPPING_FROM' => '',
        'EXTRA' => 0,
    ];

    public static function label($type)
    {
        return $type === self::NEXT_DAY
            ? Moova::i()->l('Día siguiente', 'moovashippingtypes')
            : Moova::i()->l('Regular', 'moovashippingtypes');
    }

    public static function defaultDelay($type)
    {
        return $type === self::NEXT_DAY
            ? Moova::i()->l('Llega mañana', 'moovashippingtypes')
            : Moova::i()->l('Llega en 1 a 3 días hábiles', 'moovashippingtypes');
    }

    private static function key($type, $name)
    {
        return 'MOOVA_' . strtoupper($type) . '_' . $name;
    }

    public static function get($type, $name)
    {
        $value = Configuration::get(self::key($type, $name));

        return $value === false ? self::DEFAULTS[$name] : $value;
    }

    public static function set($type, $name, $value)
    {
        Configuration::updateValue(self::key($type, $name), $value);
    }

    // PrestaShop changes id_carrier on every edit from its own screens; the reference is the stable id.
    public static function reference($type)
    {
        return (int) Configuration::get(self::key($type, 'CARRIER_REFERENCE'));
    }

    public static function setReference($type, $reference)
    {
        Configuration::updateValue(self::key($type, 'CARRIER_REFERENCE'), (int) $reference);
    }

    /** @return Carrier|null */
    public static function carrier($type)
    {
        $reference = self::reference($type);
        $carrier = $reference ? Carrier::getCarrierByReference($reference) : false;

        return $carrier && Validate::isLoadedObject($carrier) ? $carrier : null;
    }

    /** @return string|null */
    public static function fromCarrier($idCarrier)
    {
        $reference = (int) Db::getInstance()->getValue(
            'SELECT id_reference FROM ' . _DB_PREFIX_ . 'carrier WHERE id_carrier = ' . (int) $idCarrier
        );
        foreach (self::ALL as $type) {
            if ($reference && $reference === self::reference($type)) {
                return $type;
            }
        }

        return null;
    }

    public static function active()
    {
        return array_values(array_filter(self::ALL, function ($type) {
            $carrier = self::carrier($type);

            return $carrier && $carrier->active;
        }));
    }

    public static function zoneIds(Carrier $carrier)
    {
        return array_map('intval', array_column($carrier->getZones() ?: [], 'id_zone'));
    }

    /**
     * @return float what the buyer pays, before taxes
     */
    public static function price($type, $tariff, $productsTotal)
    {
        $freeFrom = (float) self::get($type, 'FREE_SHIPPING_FROM');
        if (self::get($type, 'FREE_SHIPPING') && $freeFrom > 0 && $productsTotal > $freeFrom) {
            return 0.0;
        }
        $price = (float) $tariff;
        $mode = self::get($type, 'PRICE_MODE');
        if ($mode === self::PRICE_FIXED) {
            $price = (float) self::get($type, 'FIXED_PRICE');
        } elseif ($mode === self::PRICE_RANGE) {
            $max = (float) self::get($type, 'MAX_PRICE');
            $price = max($price, (float) self::get($type, 'MIN_PRICE'));
            $price = $max > 0 ? min($price, $max) : $price;
        }

        return $price + (float) self::get($type, 'EXTRA');
    }
}
