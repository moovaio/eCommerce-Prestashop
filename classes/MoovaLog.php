<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaLog
{
    const PREFIX = 'MoovaModule::';
    const INFO = 1;
    const ERROR = 3;

    const PERSONAL = ['firstName', 'lastName', 'email', 'phone', 'address', 'addressDescription', 'floor', 'apartment', 'instructions', 'description', 'coords', 'query', 'main_text', 'secondary_text'];
    const SECRET = ['appId', 'webhook_headers'];

    public static function info($message)
    {
        if (Configuration::get('MOOVA_DEBUG')) {
            self::write($message, self::INFO);
        }
    }

    public static function error($message)
    {
        self::write($message, self::ERROR);
    }

    public static function json($data)
    {
        return json_encode(self::redact($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function redact($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        foreach ($data as $key => $value) {
            $hidden = in_array($key, self::SECRET, true) || (in_array($key, self::PERSONAL, true) && !empty($value));
            $data[$key] = $hidden ? '***' : self::redact($value);
        }

        return $data;
    }

    private static function write($message, $severity)
    {
        $message = (string) $message;
        foreach ([MoovaSettings::PROD, MoovaSettings::TEST] as $environment) {
            $message = str_replace(array_filter(MoovaSettings::credentials($environment)), '***', $message);
        }
        // PrestaShopLogger rejects anything that looks like HTML.
        $message = str_replace(['<', '>'], ['‹', '›'], $message);
        try {
            PrestaShopLogger::addLog(self::PREFIX . mb_substr($message, 0, 4000), $severity, null, null, null, true);
        } catch (Exception $e) {
            error_log(self::PREFIX . 'log failed: ' . $e->getMessage());
        }
    }
}
