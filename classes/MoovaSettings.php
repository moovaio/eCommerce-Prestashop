<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaSettings
{
    const PROD = 'prod';
    const TEST = 'test';
    const DOCS_URL = 'https://moova1.atlassian.net/servicedesk/customer/portal/3/topic/5c404312-979b-47ce-8152-5978b023f4aa/article/525402113';
    const DASHBOARD_URL = 'https://dashboard.moova.io/';
    const SUPPORT_URL = 'mailto:integrations@moova.io';

    const ADDRESS_MAP = [
        'address' => 'address1',
        'floor' => 'address2',
        'instructions' => 'other',
        'city' => 'city',
        'state' => 'id_state',
        'postalCode' => 'postcode',
    ];

    public static function environment()
    {
        return Configuration::get('MOOVA_LIVE_MODE') ? self::PROD : self::TEST;
    }

    public static function environmentLabel($environment)
    {
        return $environment === self::PROD
            ? Moova::i()->l('Producción', 'moovasettings')
            : Moova::i()->l('Prueba', 'moovasettings');
    }

    private static function prefix($environment)
    {
        return $environment === self::PROD ? '' : 'DEV_';
    }

    public static function credentials($environment)
    {
        $prefix = self::prefix($environment);

        return [
            'app' => (string) Configuration::get($prefix . 'MOOVA_APP_ID'),
            'secret' => (string) Configuration::get($prefix . 'MOOVA_APP_KEY'),
        ];
    }

    public static function saveCredentials($environment, $app, $secret)
    {
        $prefix = self::prefix($environment);
        Configuration::updateValue($prefix . 'MOOVA_APP_ID', $app);
        Configuration::updateValue($prefix . 'MOOVA_APP_KEY', $secret);
    }

    /**
     * "2.900" is two thousand nine hundred; "2900.50" and "2.900,50" have cents.
     *
     * @return float|null null when it is not an amount
     */
    public static function parseAmount($text)
    {
        $text = preg_replace('/[\s$]/u', '', (string) $text);
        if (strpos($text, ',') !== false) {
            $text = str_replace(',', '.', str_replace('.', '', $text));
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        return preg_match('/^\d{1,12}(\.\d{1,6})?$/', $text) ? (float) $text : null;
    }

    public static function formatAmount($amount)
    {
        $amount = round((float) $amount, 2);

        return number_format($amount, floor($amount) == $amount ? 0 : 2, ',', '.');
    }

    public static function currencySign()
    {
        $currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));

        return $currency->sign ?: '$';
    }

    public static function money($amount)
    {
        return self::currencySign() . ' ' . self::formatAmount($amount);
    }

    public static function relativeDate($date)
    {
        $time = is_numeric($date) ? (int) $date : strtotime((string) $date);
        if (!$time) {
            return '';
        }
        $day = date('Y-m-d', $time) === date('Y-m-d') ? Moova::i()->l('hoy', 'moovasettings') : date('d/m/Y', $time);

        return $day . ', ' . date('H:i', $time);
    }
}
