<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_0_0($module)
{
    // PrestaShop 9 passes the module without its id when its cache is warm, and then no hook registers.
    if (!$module->id) {
        $module->id = (int) Module::getModuleIdByName($module->name);
    }
    $ok = (new MoovaInstaller($module))->upgradeFromV1();
    MoovaSetup::adoptExistingStore();

    $environment = MoovaSettings::environment();
    if (MoovaConnection::savedIsVerified($environment)) {
        // Without connection the old key stays, and the next connection test replaces it.
        MoovaConnection::registerWebhook(MoovaApi::active(), $environment);
    }

    return $ok;
}
