<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Which steps are done, which one is next and how far the store got.
 */
class MoovaSetup
{
    const CONNECT = 1;
    const ORIGIN = 2;
    const CHECKOUT = 3;
    const STATES = 4;
    const TEST = 5;
    const LAST = self::TEST;

    public static function step($step)
    {
        $module = Moova::i();
        $steps = [
            self::CONNECT => [
                'title' => $module->l('Conectar', 'moovasetup'),
                'hint' => $module->l('Tu cuenta de Moova', 'moovasetup'),
                'long' => $module->l('Conectar tu cuenta de Moova', 'moovasetup'),
                'description' => $module->l('Pegás tus credenciales y las probamos.', 'moovasetup'),
                'unsaved' => $module->l('Cambiaste datos de la conexión y todavía no los guardaste. Si continuás sin guardar, se pierden.', 'moovasetup'),
            ],
            self::ORIGIN => [
                'title' => $module->l('Origen', 'moovasetup'),
                'hint' => $module->l('De dónde salen los envíos', 'moovasetup'),
                'long' => $module->l('Cargar el origen de los envíos', 'moovasetup'),
                'description' => $module->l('La dirección donde Moova pasa a retirar los pedidos.', 'moovasetup'),
                'unsaved' => $module->l('Cambiaste datos del origen y todavía no los guardaste. Si continuás sin guardar, se pierden.', 'moovasetup'),
            ],
            self::CHECKOUT => [
                'title' => $module->l('Checkout', 'moovasetup'),
                'hint' => $module->l('Qué ve tu comprador', 'moovasetup'),
                'long' => $module->l('Elegir los envíos y sus precios', 'moovasetup'),
                'description' => $module->l('Qué envíos ofrecés, en qué zonas y cuánto paga el comprador.', 'moovasetup'),
                'unsaved' => $module->l('Cambiaste datos del checkout y todavía no los guardaste. Si continuás sin guardar, se pierden.', 'moovasetup'),
            ],
            self::STATES => [
                'title' => $module->l('Estados', 'moovasetup'),
                'hint' => $module->l('Pedido y envío al día', 'moovasetup'),
                'long' => $module->l('Sincronizar los estados', 'moovasetup'),
                'description' => $module->l('Cómo se actualizan el pedido y el envío entre tu tienda y Moova.', 'moovasetup'),
                'unsaved' => $module->l('Cambiaste datos de los estados y todavía no los guardaste. Si continuás sin guardar, se pierden.', 'moovasetup'),
            ],
            self::TEST => [
                'title' => $module->l('Probar', 'moovasetup'),
                'hint' => $module->l('Una cotización de prueba', 'moovasetup'),
                'long' => $module->l('Probar una cotización', 'moovasetup'),
                'description' => $module->l('Comprobás que el comprador ve el precio antes de salir a vender.', 'moovasetup'),
                'unsaved' => '',
            ],
        ];

        return $steps[$step];
    }

    public static function isDone($step)
    {
        switch ($step) {
            case self::CONNECT:
                return MoovaConnection::savedIsVerified(MoovaSettings::environment());
            case self::ORIGIN:
                return (string) Configuration::get('MOOVA_ORIGIN_ADDRESS') !== '';
            case self::CHECKOUT:
                return (bool) Configuration::get('MOOVA_SETUP_CHECKOUT');
            case self::STATES:
                return (bool) Configuration::get('MOOVA_SETUP_STATES');
            case self::TEST:
                return (bool) Configuration::get('MOOVA_SETUP_TEST');
        }

        return false;
    }

    /** @return int[] */
    public static function done()
    {
        return array_values(array_filter(range(1, self::LAST), [self::class, 'isDone']));
    }

    /** @return int the first step that is not done, 0 with everything done */
    public static function next()
    {
        foreach (range(1, self::LAST) as $step) {
            if (!self::isDone($step)) {
                return $step;
            }
        }

        return 0;
    }

    public static function reached()
    {
        return max((int) Configuration::get('MOOVA_SETUP_REACHED'), self::next() ?: self::LAST);
    }

    public static function rememberReached()
    {
        $reached = self::reached();
        if ($reached > (int) Configuration::get('MOOVA_SETUP_REACHED')) {
            Configuration::updateValue('MOOVA_SETUP_REACHED', $reached);
        }
    }

    // A store that was already selling with v1.x starts with everything it had marked as done.
    public static function adoptExistingStore()
    {
        foreach ([MoovaSettings::PROD, MoovaSettings::TEST] as $environment) {
            $credentials = MoovaSettings::credentials($environment);
            if ($credentials['app'] !== '' && $credentials['secret'] !== '') {
                MoovaConnection::markVerified($environment, $credentials['app'], $credentials['secret']);
            }
        }
        if (self::isDone(self::CONNECT) && self::isDone(self::ORIGIN)) {
            foreach (['CHECKOUT', 'STATES', 'TEST'] as $step) {
                Configuration::updateValue('MOOVA_SETUP_' . $step, 1);
            }
        }
        self::rememberReached();
    }

    public static function shortSummary($step)
    {
        $module = Moova::i();
        $environment = MoovaSettings::environment();
        switch ($step) {
            case self::CONNECT:
                return sprintf(
                    MoovaConnection::isRejected($environment) ? $module->l('%s · sin conexión', 'moovasetup') : $module->l('%s · conectada', 'moovasetup'),
                    MoovaSettings::environmentLabel($environment)
                );
            case self::ORIGIN:
                return MoovaStepOrigin::summary();
            case self::CHECKOUT:
                $labels = array_map(['MoovaShippingTypes', 'label'], MoovaShippingTypes::active());

                return $labels ? implode($module->l(' y ', 'moovasetup'), $labels) : $module->l('Sin envíos activos', 'moovasetup');
            case self::STATES:
                return MoovaStepStates::summary();
            case self::TEST:
                return MoovaStepTest::summary();
        }

        return '';
    }
}
