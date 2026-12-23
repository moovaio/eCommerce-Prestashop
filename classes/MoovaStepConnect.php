<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaStepConnect
{
    const ENVIRONMENTS = [MoovaSettings::PROD, MoovaSettings::TEST];

    // The page never carries the saved credentials: these stand for "the saved one".
    public static function mask($name, $value)
    {
        if ($value === '') {
            return '';
        }
        if ($name === 'app' && strlen($value) > 12) {
            return substr($value, 0, 4) . '••••••••' . substr($value, -4);
        }

        return '••••••••••••••••';
    }

    public static function values()
    {
        $isNew = !MoovaSetup::isDone(MoovaSetup::CONNECT) && MoovaSettings::credentials(MoovaSettings::TEST)['app'] === '';
        $values = ['environment' => $isNew ? MoovaSettings::PROD : MoovaSettings::environment()];
        foreach (self::ENVIRONMENTS as $environment) {
            foreach (MoovaSettings::credentials($environment) as $name => $value) {
                $values[$name . '_' . $environment] = self::mask($name, $value);
            }
        }

        return $values;
    }

    public static function read(array $post)
    {
        $values = ['environment' => ($post['environment'] ?? '') === MoovaSettings::TEST ? MoovaSettings::TEST : MoovaSettings::PROD];
        foreach (self::ENVIRONMENTS as $environment) {
            foreach (['app', 'secret'] as $name) {
                $key = $name . '_' . $environment;
                $values[$key] = isset($post[$key]) && is_string($post[$key]) ? trim($post[$key]) : '';
            }
        }

        return $values;
    }

    public static function credentials(array $values, $environment)
    {
        $credentials = [];
        foreach (MoovaSettings::credentials($environment) as $name => $saved) {
            $posted = $values[$name . '_' . $environment];
            $credentials[$name] = $saved !== '' && $posted === self::mask($name, $saved) ? $saved : $posted;
        }

        return $credentials;
    }

    public static function validate(array $values)
    {
        $credentials = self::credentials($values, $values['environment']);
        $known = MoovaConnection::isVerified($values['environment'], $credentials['app'], $credentials['secret']);
        if ($known && !MoovaConnection::isRejected($values['environment'])) {
            return [];
        }
        // Reached without JavaScript, where there is no test button.
        $error = MoovaConnection::test($values['environment'], $credentials['app'], $credentials['secret']);

        return $error === '' ? [] : ['connection' => $error];
    }

    public static function save(array $values)
    {
        foreach (self::ENVIRONMENTS as $environment) {
            $credentials = self::credentials($values, $environment);
            // The pair of the other environment is kept only if it was tested too.
            if ($environment === $values['environment'] || MoovaConnection::isVerified($environment, $credentials['app'], $credentials['secret'])) {
                MoovaSettings::saveCredentials($environment, $credentials['app'], $credentials['secret']);
            }
        }
        Configuration::updateValue('MOOVA_LIVE_MODE', $values['environment'] === MoovaSettings::PROD ? 1 : 0);
    }

    // Typed credentials do not travel back in the HTML after a rejected save.
    public static function redisplay(array $values)
    {
        $safe = self::values();
        $safe['environment'] = $values['environment'];

        return $safe;
    }

    public static function view(array $values)
    {
        $environments = [];
        foreach (self::ENVIRONMENTS as $environment) {
            $environments[$environment] = [
                'label' => MoovaSettings::environmentLabel($environment),
                'verified' => MoovaConnection::savedIsVerified($environment) && !MoovaConnection::isRejected($environment),
                'dashboard_url' => MoovaSettings::DASHBOARD_URLS[$environment],
                'app' => $values['app_' . $environment],
                'secret' => $values['secret_' . $environment],
            ];
        }

        return ['environments' => $environments];
    }
}
