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
 * Paints a shipment from what is stored. Nothing here calls the API.
 */
class MoovaShipmentView
{
    const PROGRESS = ['DRAFT' => 0, 'READY' => 1, 'CONFIRMED' => 1, 'PICKEDUP' => 2, 'INTRANSIT' => 3, 'DELIVERED' => 4];

    public static function hasLiveShipment(array $shipment)
    {
        return $shipment['shipment_id'] !== '' && $shipment['status'] !== 'CANCELED';
    }

    /** @return array tone and text of the pill */
    public static function pill(array $shipment)
    {
        $module = Moova::i();
        if ($shipment['shipment_id'] === '') {
            return $shipment['error'] !== ''
                ? ['error', $module->l('No se pudo crear', 'moovashipmentview')]
                : ['neutral', $module->l('Sin envío', 'moovashipmentview')];
        }
        $pills = [
            '' => ['neutral', $module->l('Envío creado', 'moovashipmentview')],
            'DRAFT' => ['warning', $module->l('Falta avisar que está listo', 'moovashipmentview')],
            'READY' => ['ok', $module->l('Esperando retiro', 'moovashipmentview')],
            'CONFIRMED' => ['ok', $module->l('Esperando retiro', 'moovashipmentview')],
            'PICKEDUP' => ['ok', $module->l('Retirado', 'moovashipmentview')],
            'INTRANSIT' => ['ok', $module->l('En camino', 'moovashipmentview')],
            'DELIVERED' => ['ok', $module->l('Entregado', 'moovashipmentview')],
            'INCIDENCE' => ['warning', $module->l('Con incidencia', 'moovashipmentview')],
            'CANCELED' => ['error', $module->l('Cancelado', 'moovashipmentview')],
            'TOBERETURNED' => ['warning', $module->l('En devolución', 'moovashipmentview')],
            'RETURNED' => ['neutral', $module->l('Devuelto', 'moovashipmentview')],
        ];

        return isset($pills[$shipment['status']]) ? $pills[$shipment['status']] : ['neutral', $shipment['status']];
    }

    private static function explanation($status)
    {
        $module = Moova::i();
        $texts = [
            '' => $module->l('Este envío se creó con una versión anterior del módulo. Tocá «Actualizar estado» para ver cómo está.', 'moovashipmentview'),
            'INCIDENCE' => $module->l('No se pudo entregar. Revisalo en el seguimiento.', 'moovashipmentview'),
            'CANCELED' => $module->l('El envío se canceló. Si el pedido sigue en pie, podés crear otro.', 'moovashipmentview'),
            'TOBERETURNED' => $module->l('El paquete está volviendo a tu local.', 'moovashipmentview'),
            'RETURNED' => $module->l('El paquete ya volvió a tu local.', 'moovashipmentview'),
        ];

        return isset($texts[$status]) ? $texts[$status] : '';
    }

    public static function box(Order $order)
    {
        return '<div class="moova moova-box card" data-moova-box data-id-order="' . (int) $order->id . '">' . self::boxContent($order) . '</div>';
    }

    public static function boxContent(Order $order)
    {
        $module = Moova::i();
        $context = Context::getContext();
        $shipment = MoovaShipment::find($order->id);
        $carrierType = MoovaShippingTypes::fromCarrier($order->id_carrier);
        $progress = isset(self::PROGRESS[$shipment['status']]) ? self::PROGRESS[$shipment['status']] : -1;
        $steps = [];
        foreach ([
            $module->l('Envío creado', 'moovashipmentview'),
            $module->l('Listo para retirar', 'moovashipmentview'),
            $module->l('Retirado', 'moovashipmentview'),
            $module->l('En camino', 'moovashipmentview'),
            $module->l('Entregado', 'moovashipmentview'),
        ] as $index => $label) {
            $steps[] = ['label' => $label, 'done' => $index <= $progress];
        }
        $types = [];
        foreach (MoovaShippingTypes::ALL as $type) {
            $types[$type] = MoovaShippingTypes::label($type);
        }
        $view = 'none';
        if ($shipment['shipment_id'] !== '') {
            $view = 'shipment';
        } elseif ($shipment['error'] !== '') {
            $view = 'error';
        }
        $context->smarty->assign('moova', [
            'view' => $view,
            'pill' => self::pill($shipment),
            'shipment_id' => $shipment['shipment_id'],
            'type_label' => $shipment['type'] ? MoovaShippingTypes::label($shipment['type']) : '',
            'type' => $shipment['type'] ?: $carrierType,
            'types' => $types,
            'error' => $shipment['error'],
            'carrier_name' => $carrierType ? '' : (string) (new Carrier((int) $order->id_carrier))->name,
            'can_create' => $view === 'none' || $shipment['status'] === 'CANCELED',
            'can_ready' => $shipment['status'] === 'DRAFT',
            'explanation' => self::explanation($shipment['status']),
            'show_progress' => $progress >= 0,
            'progress' => $steps,
            'updated' => $shipment['date_upd'] ? sprintf($module->l('Actualizado %s', 'moovashipmentview'), MoovaSettings::relativeDate($shipment['date_upd'])) : '',
            'label_url' => self::labelUrl($order->id),
            'tracking_url' => MoovaShipmentService::trackingUrl($shipment['shipment_id']),
            'logs_url' => $context->link->getAdminLink('AdminMoovaLogs'),
        ]);

        return $context->smarty->fetch(_PS_MODULE_DIR_ . 'moova/views/templates/hook/order_box.tpl');
    }

    public static function labelUrl($idOrder)
    {
        return Context::getContext()->link->getAdminLink('AdminMoovaOrder', true, [], ['label' => 1, 'id_order' => (int) $idOrder]);
    }

    public static function bulkTexts()
    {
        $module = Moova::i();

        return [
            'working' => $module->l('Moova: vamos %1 de %2 pedidos…', 'moovashipmentview'),
            'createOne' => $module->l('Creamos 1 envío en Moova:', 'moovashipmentview'),
            'createMany' => $module->l('Creamos %d envíos en Moova:', 'moovashipmentview'),
            'readyOne' => $module->l('Avisamos que 1 envío está listo:', 'moovashipmentview'),
            'readyMany' => $module->l('Avisamos que %d envíos están listos:', 'moovashipmentview'),
            'refreshOne' => $module->l('Actualizamos 1 envío:', 'moovashipmentview'),
            'refreshMany' => $module->l('Actualizamos %d envíos:', 'moovashipmentview'),
            'createFailed' => $module->l('%d no se pudo crear:', 'moovashipmentview'),
            'createFailedMany' => $module->l('%d no se pudieron crear:', 'moovashipmentview'),
            'readyFailed' => $module->l('Salteamos %d:', 'moovashipmentview'),
            'readyFailedMany' => $module->l('Salteamos %d:', 'moovashipmentview'),
            'refreshFailed' => $module->l('%d no se pudo actualizar:', 'moovashipmentview'),
            'refreshFailedMany' => $module->l('%d no se pudieron actualizar:', 'moovashipmentview'),
            'and' => $module->l(' y ', 'moovashipmentview'),
            'fix' => $module->l('Corregir en el pedido', 'moovashipmentview'),
            'network' => $module->l('No pudimos completar la acción. Actualizá la página y fijate cómo quedó.', 'moovashipmentview'),
            'none' => $module->l('Seleccioná al menos un pedido.', 'moovashipmentview'),
            'close' => $module->l('Cerrar', 'moovashipmentview'),
        ];
    }
}
