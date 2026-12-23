<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaStepStates
{
    const RECEIVED = ['CONFIRMED', 'PICKEDUP', 'INTRANSIT', 'DELIVERED', 'INCIDENCE', 'CANCELED', 'TOBERETURNED', 'RETURNED'];
    const DISABLED = 'disabled';

    /** @return array id => name, with the ones other modules add */
    public static function orderStates()
    {
        return array_column(OrderState::getOrderStates((int) Context::getContext()->language->id), 'name', 'id_order_state');
    }

    private static function recommended()
    {
        return array_merge(array_fill_keys(self::RECEIVED, self::DISABLED), [
            'PICKEDUP' => (string) (int) Configuration::get('PS_OS_SHIPPING'),
            'DELIVERED' => (string) (int) Configuration::get('PS_OS_DELIVERED'),
        ]);
    }

    public static function values()
    {
        if (!Configuration::get('MOOVA_SETUP_STATES') && Configuration::get('MOOVA_STATUS_START_SHIPPING') === false) {
            return ['mode' => 'auto', 'ready_state' => (string) (int) Configuration::get('PS_OS_PREPARATION'), 'receive' => self::recommended()];
        }
        $ready = (int) Configuration::get('MOOVA_STATUS_START_SHIPPING');
        $values = [
            'mode' => $ready ? 'auto' : 'manual',
            'ready_state' => (string) ($ready ?: (int) Configuration::get('PS_OS_PREPARATION')),
            'receive' => [],
        ];
        foreach (self::RECEIVED as $status) {
            $values['receive'][$status] = (string) (int) Configuration::get('RECEIVE_MOOVA_STATUS_' . $status) ?: self::DISABLED;
        }

        return $values;
    }

    public static function read(array $post)
    {
        $states = self::orderStates();
        $state = function ($value) use ($states) {
            return is_scalar($value) && isset($states[(int) $value]) ? (string) (int) $value : self::DISABLED;
        };
        $values = [
            'mode' => ($post['mode'] ?? '') === 'manual' ? 'manual' : 'auto',
            'ready_state' => $state($post['ready_state'] ?? ''),
            'receive' => [],
        ];
        foreach (self::RECEIVED as $status) {
            $values['receive'][$status] = $state($post['receive'][$status] ?? '');
        }

        return $values;
    }

    public static function validate(array $values)
    {
        return $values['mode'] === 'auto' && $values['ready_state'] === self::DISABLED
            ? ['ready_state' => Moova::i()->l('Elegí el estado del pedido que dispara el aviso.', 'moovastepstates')]
            : [];
    }

    public static function save(array $values)
    {
        Configuration::updateValue('MOOVA_STATUS_START_SHIPPING', $values['mode'] === 'auto' ? $values['ready_state'] : self::DISABLED);
        foreach ($values['receive'] as $status => $state) {
            Configuration::updateValue('RECEIVE_MOOVA_STATUS_' . $status, $state);
        }
        Configuration::updateValue('MOOVA_SETUP_STATES', 1);
    }

    public static function redisplay(array $values)
    {
        return $values;
    }

    public static function view(array $values)
    {
        $module = Moova::i();

        return [
            'order_states' => self::orderStates(),
            'recommended' => self::recommended(),
            'rows' => [
                'CONFIRMED' => ['label' => $module->l('Confirmado', 'moovastepstates'), 'tone' => 'neutral', 'meaning' => $module->l('Moova aceptó el envío.', 'moovastepstates')],
                'PICKEDUP' => ['label' => $module->l('Retirado', 'moovastepstates'), 'tone' => 'neutral', 'meaning' => $module->l('El repartidor ya tiene el paquete.', 'moovastepstates')],
                'INTRANSIT' => ['label' => $module->l('En camino', 'moovastepstates'), 'tone' => 'neutral', 'meaning' => $module->l('Va hacia la casa del comprador.', 'moovastepstates')],
                'DELIVERED' => ['label' => $module->l('Entregado', 'moovastepstates'), 'tone' => 'ok', 'meaning' => $module->l('El comprador lo recibió.', 'moovastepstates')],
                'INCIDENCE' => ['label' => $module->l('Con incidencia', 'moovastepstates'), 'tone' => 'warning', 'meaning' => $module->l('No se pudo entregar. Conviene revisarlo.', 'moovastepstates')],
                'CANCELED' => ['label' => $module->l('Cancelado', 'moovastepstates'), 'tone' => 'error', 'meaning' => $module->l('El envío se canceló del lado de Moova.', 'moovastepstates')],
                'TOBERETURNED' => ['label' => $module->l('En devolución', 'moovastepstates'), 'tone' => 'neutral', 'meaning' => $module->l('El paquete está volviendo a tu local.', 'moovastepstates')],
                'RETURNED' => ['label' => $module->l('Devuelto', 'moovastepstates'), 'tone' => 'neutral', 'meaning' => $module->l('El paquete ya volvió a tu local.', 'moovastepstates')],
            ],
        ];
    }

    public static function summary()
    {
        $module = Moova::i();
        $count = count(array_filter(self::values()['receive'], function ($state) {
            return $state !== self::DISABLED;
        }));
        if ($count === 1) {
            return $module->l('1 estado de Moova actualiza el pedido', 'moovastepstates');
        }

        return $count
            ? sprintf($module->l('%d estados de Moova actualizan el pedido', 'moovastepstates'), $count)
            : $module->l('Los avisos de Moova no cambian el pedido', 'moovastepstates');
    }
}
