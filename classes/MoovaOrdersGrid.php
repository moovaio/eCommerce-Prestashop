<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Grid\Action\Bulk\Type\ButtonBulkAction;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\HtmlColumn;
use PrestaShop\PrestaShop\Core\Grid\Data\GridData;
use PrestaShop\PrestaShop\Core\Grid\Data\GridDataInterface;
use PrestaShop\PrestaShop\Core\Grid\Definition\GridDefinitionInterface;
use PrestaShop\PrestaShop\Core\Grid\Record\RecordCollection;

class MoovaOrdersGrid
{
    public static function define(GridDefinitionInterface $definition)
    {
        $module = Moova::i();
        $definition->getColumns()->addBefore(
            'actions',
            (new HtmlColumn('moova'))->setName('Moova')->setOptions(['field' => 'moova', 'clickable' => false])
        );
        foreach ([
            'create' => $module->l('Moova: crear envíos', 'moovaordersgrid'),
            'ready' => $module->l('Moova: avisar que están listos para retirar', 'moovaordersgrid'),
            'refresh' => $module->l('Moova: actualizar estado', 'moovaordersgrid'),
        ] as $action => $name) {
            $definition->getBulkActions()->add(
                (new ButtonBulkAction('moova_' . $action))
                    ->setName($name)
                    ->setOptions(['class' => 'js-moova-bulk', 'attributes' => ['data-moova-bulk' => $action]])
            );
        }
    }

    public static function fill(GridDataInterface $data)
    {
        $rows = $data->getRecords()->all();
        $ids = array_map('intval', array_column($rows, 'id_order'));
        $types = self::carrierTypes($ids);
        $shipments = MoovaShipment::findMany($ids);
        foreach ($rows as &$row) {
            $id = (int) $row['id_order'];
            $row['moova'] = self::cell(
                isset($shipments[$id]) ? $shipments[$id] : MoovaShipment::blank($id),
                isset($types[$id]) ? $types[$id] : null
            );
        }

        return new GridData(new RecordCollection($rows), $data->getRecordsTotal(), $data->getQuery());
    }

    private static function carrierTypes(array $ids)
    {
        if (!$ids) {
            return [];
        }
        $references = [];
        foreach (MoovaShippingTypes::ALL as $type) {
            $references[MoovaShippingTypes::reference($type)] = $type;
        }
        $rows = Db::getInstance()->executeS(
            'SELECT o.id_order, c.id_reference FROM ' . _DB_PREFIX_ . 'orders o
            INNER JOIN ' . _DB_PREFIX_ . 'carrier c ON c.id_carrier = o.id_carrier
            WHERE o.id_order IN (' . implode(',', $ids) . ')'
        );
        $types = [];
        foreach ($rows ?: [] as $row) {
            if (isset($references[(int) $row['id_reference']])) {
                $types[(int) $row['id_order']] = $references[(int) $row['id_reference']];
            }
        }

        return $types;
    }

    public static function cellFor(Order $order)
    {
        return self::cell(MoovaShipment::find($order->id), MoovaShippingTypes::fromCarrier($order->id_carrier));
    }

    private static function cell(array $shipment, $carrierType)
    {
        $context = Context::getContext();
        $type = $shipment['type'] ?: $carrierType;
        $created = $shipment['shipment_id'] !== '';
        $context->smarty->assign('cell', [
            'id_order' => (int) $shipment['id_order'],
            'uses_moova' => $carrierType || $created || $shipment['error'] !== '',
            'pill' => MoovaShipmentView::pill($shipment),
            'service' => $type ? MoovaShippingTypes::label($type) : '',
            'type' => $type,
            'created' => $created,
            'error' => $shipment['error'],
            'has_label' => $created && !in_array($shipment['status'], ['CANCELED', 'DELIVERED', 'RETURNED'], true),
            'label_url' => MoovaShipmentView::labelUrl($shipment['id_order']),
            'tracking_url' => MoovaShipmentService::trackingUrl($shipment['shipment_id']),
            'order_url' => $context->link->getAdminLink('AdminOrders', true, [], ['id_order' => (int) $shipment['id_order'], 'vieworder' => 1]),
        ]);

        return $context->smarty->fetch(_PS_MODULE_DIR_ . 'moova/views/templates/hook/order_cell.tpl');
    }
}
