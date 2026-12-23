<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaConnection
{
    // Testing another pair must not turn the saved, working one back into "sin probar".
    const KEEP_VERIFIED = 3;

    private static function key($name, $environment)
    {
        return 'MOOVA_' . $name . '_' . strtoupper($environment);
    }

    private static function fingerprint($app, $secret)
    {
        return hash_hmac('sha256', $app . '|' . $secret, _COOKIE_KEY_);
    }

    private static function verified($environment)
    {
        return array_filter(explode(',', (string) Configuration::get(self::key('VERIFIED', $environment))));
    }

    public static function isVerified($environment, $app, $secret)
    {
        return $app !== '' && $secret !== '' && in_array(self::fingerprint($app, $secret), self::verified($environment), true);
    }

    public static function savedIsVerified($environment)
    {
        $credentials = MoovaSettings::credentials($environment);

        return self::isVerified($environment, $credentials['app'], $credentials['secret']);
    }

    public static function markVerified($environment, $app, $secret)
    {
        $fingerprint = self::fingerprint($app, $secret);
        $list = array_merge([$fingerprint], array_diff(self::verified($environment), [$fingerprint]));
        Configuration::updateValue(self::key('VERIFIED', $environment), implode(',', array_slice($list, 0, self::KEEP_VERIFIED)));
    }

    // Written only when it changes: a busy checkout quotes many times a minute.
    public static function recordStatus($environment, $app, $secret, $status)
    {
        $credentials = MoovaSettings::credentials($environment);
        $proves = $status === 401 || ($status >= 200 && $status < 300);
        if (!$proves || $credentials['app'] !== $app || $credentials['secret'] !== $secret) {
            return;
        }
        $rejected = $status === 401 ? self::fingerprint($app, $secret) : '';
        $key = self::key('REJECTED', $environment);
        if ((string) Configuration::get($key) !== $rejected) {
            Configuration::updateValue($key, $rejected);
        }
    }

    public static function isRejected($environment)
    {
        $credentials = MoovaSettings::credentials($environment);
        $rejected = (string) Configuration::get(self::key('REJECTED', $environment));

        return $rejected !== '' && $rejected === self::fingerprint($credentials['app'], $credentials['secret']);
    }

    /**
     * @return string error for the merchant, empty when it connected
     */
    public static function test($environment, $app, $secret)
    {
        $module = Moova::i();
        if ($app === '' || $secret === '') {
            return $module->l('Completá el App ID y la Secret key.', 'moovaconnection');
        }
        $api = new MoovaApi($environment, $app, $secret);
        $response = $api->call('GET', '/b2b/shippings', ['limit' => 1]);
        if (!MoovaApi::isSuccess($response)) {
            MoovaLog::error(sprintf('Prueba de conexión (%s) - %d', $environment, $response['status']));
            if (in_array($response['status'], [400, 401, 403, 404], true)) {
                return sprintf(
                    $module->l('Moova no reconoce estas credenciales en %s. Fijate que no sean las del otro entorno y que estén completas, sin espacios.', 'moovaconnection'),
                    MoovaSettings::environmentLabel($environment)
                );
            }

            return $module->l('No pudimos comunicarnos con Moova. Probá de nuevo en unos minutos.', 'moovaconnection');
        }
        if (!self::registerWebhook($api, $environment)) {
            return $module->l('Las credenciales son correctas, pero no pudimos activar los avisos de estado. Probá de nuevo.', 'moovaconnection');
        }
        self::markVerified($environment, $app, $secret);

        return '';
    }

    public static function webhookUrl()
    {
        $base = Configuration::get('PS_SSL_ENABLED') ? Tools::getShopDomainSsl(true) : Tools::getShopDomain(true);

        return $base . __PS_BASE_URI__ . 'api/WebhookMoova';
    }

    /**
     * The new key replaces the old one only once Moova accepted it, so a failure keeps the notices working.
     */
    public static function registerWebhook(MoovaApi $api, $environment)
    {
        $access = new WebserviceKey();
        $access->key = strtoupper(bin2hex(random_bytes(16)));
        $access->description = 'Moova (' . $environment . ')';
        $access->active = true;
        if (!$access->add()) {
            return false;
        }
        // setPermissionForAccount() drops resources whose module hook is not running yet, as in an upgrade.
        Db::getInstance()->insert('webservice_permission', [
            'resource' => 'WebhookMoova',
            'method' => 'POST',
            'id_webservice_account' => (int) $access->id,
        ]);

        $response = $api->call('PATCH', '/b2b/applications/webhooks', [
            'webhook_enabled' => true,
            'webhook_giveup_count' => 0,
            'webhook_method' => 'POST',
            'webhook_url' => self::webhookUrl(),
            'webhook_headers' => [
                ['Authorization' => 'Basic ' . base64_encode($access->key . ':')],
            ],
        ]);
        if (!MoovaApi::isSuccess($response)) {
            MoovaLog::error(sprintf('No se registró el webhook (%s) - %d', $environment, $response['status']));
            $access->delete();

            return false;
        }

        $setting = self::key('WEBHOOK_KEY', $environment);
        self::deleteWebserviceKey(Configuration::get($setting));
        Configuration::updateValue($setting, (int) $access->id);
        if ($environment === MoovaSettings::environment()) {
            // Key of v1.x: predictable, because it came from rand().
            self::deleteWebserviceKey(Configuration::get('MOOVA_WEBHOOK_API_ACCESS'));
            Configuration::deleteByName('MOOVA_WEBHOOK_API_ACCESS');
        }

        return true;
    }

    private static function deleteWebserviceKey($id)
    {
        $access = new WebserviceKey((int) $id);
        if (Validate::isLoadedObject($access)) {
            $access->delete();
        }
    }

    public static function hasWebhook($environment)
    {
        return Configuration::get(self::key('WEBHOOK_KEY', $environment)) || Configuration::get('MOOVA_WEBHOOK_API_ACCESS');
    }

    public static function deleteWebhookKeys()
    {
        foreach (['MOOVA_WEBHOOK_API_ACCESS', 'MOOVA_WEBHOOK_KEY_PROD', 'MOOVA_WEBHOOK_KEY_TEST'] as $setting) {
            self::deleteWebserviceKey(Configuration::get($setting));
            Configuration::deleteByName($setting);
        }
    }
}
