<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaHome
{
    public static function view()
    {
        $module = Moova::i();
        $link = Context::getContext()->link;
        $environment = MoovaSettings::environment();
        $done = MoovaSetup::done();
        $next = MoovaSetup::next();
        $rejected = MoovaConnection::isRejected($environment);
        $rows = [];
        $warnings = 0;
        foreach (range(1, MoovaSetup::LAST) as $number) {
            $step = MoovaSetup::step($number);
            $isDone = in_array($number, $done, true);
            $warning = $isDone ? self::warning($number, $environment) : '';
            $warnings += $warning === '' ? 0 : 1;
            $rows[$number] = [
                'title' => $step['long'],
                'text' => $isDone ? self::summary($number, $environment) : $step['description'],
                'warning' => $warning,
                'error' => $number === MoovaSetup::CONNECT && $rejected,
                'state' => $isDone ? 'done' : ($number === $next ? 'next' : 'later'),
                'url' => $link->getAdminLink('AdminMoovaSetup', true, [], ['step' => $number]),
                'action' => $number === MoovaSetup::TEST ? $module->l('Probar de nuevo', 'moovahome') : $module->l('Editar', 'moovahome'),
                'wait' => sprintf($module->l('Después del paso %d', 'moovahome'), $number - 1),
            ];
        }
        $missing = MoovaSetup::LAST - count($done);
        if ($rejected) {
            $pill = ['error', $module->l('Sin conexión', 'moovahome')];
        } elseif ($missing) {
            $pill = ['warning', $missing === 1 ? $module->l('Te falta 1 paso', 'moovahome') : sprintf($module->l('Te faltan %d pasos', 'moovahome'), $missing)];
        } elseif ($warnings) {
            $pill = ['warning', $warnings === 1 ? $module->l('Funcionando, con 1 aviso', 'moovahome') : sprintf($module->l('Funcionando, con %d avisos', 'moovahome'), $warnings)];
        } else {
            $pill = ['ok', $module->l('Funcionando', 'moovahome')];
        }

        return [
            'rows' => $rows,
            'done_count' => count($done),
            'pill' => $pill,
            // TODO: mostrar el nombre de la cuenta cuando la API lo exponga — INT-775.
            'subtitle' => in_array(MoovaSetup::CONNECT, $done, true)
                ? sprintf($module->l('Entorno: %s', 'moovahome'), MoovaSettings::environmentLabel($environment))
                : $module->l('Conectá tu cuenta para empezar a ofrecer envíos con Moova.', 'moovahome'),
            'orders_url' => $link->getAdminLink('AdminOrders'),
            'support_url' => MoovaSettings::SUPPORT_URL,
        ];
    }

    private static function summary($step, $environment)
    {
        switch ($step) {
            case MoovaSetup::CONNECT:
                return MoovaSetup::shortSummary($step);
            case MoovaSetup::ORIGIN:
                return MoovaStepOrigin::summary(true);
            case MoovaSetup::CHECKOUT:
                return MoovaStepCheckout::summary();
            case MoovaSetup::STATES:
                $last = MoovaSettings::relativeDate(Configuration::get('MOOVA_LAST_NOTICE_' . strtoupper($environment)));

                return MoovaStepStates::summary() . ' · ' . ($last
                    ? sprintf(Moova::i()->l('último aviso recibido %s', 'moovahome'), $last)
                    : Moova::i()->l('todavía no llegó ningún aviso de Moova', 'moovahome'));
        }

        return MoovaStepTest::summary();
    }

    private static function warning($step, $environment)
    {
        $module = Moova::i();
        if ($step === MoovaSetup::CONNECT) {
            if (MoovaConnection::isRejected($environment)) {
                return $module->l('Moova rechazó las credenciales. Volvé a probar la conexión.', 'moovahome');
            }

            return MoovaConnection::hasWebhook($environment)
                ? ''
                : $module->l('Los avisos de estado no están activados. Volvé a probar la conexión.', 'moovahome');
        }
        if ($step === MoovaSetup::CHECKOUT) {
            $active = MoovaShippingTypes::active();
            if (!$active) {
                return $module->l('Sin envíos activos: el comprador no ve Moova.', 'moovahome');
            }
            foreach ($active as $type) {
                if (!MoovaShippingTypes::zoneIds(MoovaShippingTypes::carrier($type))) {
                    return sprintf($module->l('%s no tiene zonas: no aparece en el checkout.', 'moovahome'), MoovaShippingTypes::label($type));
                }
            }
        }
        if ($step === MoovaSetup::STATES && !Configuration::get('PS_WEBSERVICE')) {
            return $module->l('El webservice de PrestaShop está apagado: no pueden entrar los avisos de Moova.', 'moovahome');
        }
        if ($step === MoovaSetup::TEST && MoovaStepTest::lastFailed()) {
            return $module->l('La última prueba no cotizó. Probá de nuevo para ver el motivo.', 'moovahome');
        }

        return '';
    }
}
