<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'moova/autoload.php';

/**
 * Actions on an order's shipment. Whoever can edit orders can use them, whatever they can see of the module.
 */
class AdminMoovaOrderController extends MoovaAdminController
{
    public function getTabSlug()
    {
        return 'ROLE_MOD_TAB_ADMINORDERS_';
    }

    public function viewAccess($disable = false)
    {
        return $this->access('view', $disable);
    }

    public function postProcess()
    {
        if ($this->ajax) {
            return parent::postProcess();
        }
        // The only GET action: it reads the label, and a link does not trip pop-up blockers.
        if (Tools::getValue('label') && $this->checkToken() && $this->access('view')) {
            $order = $this->order();
            $url = $order ? MoovaShipmentService::labelUrl($order) : '';
            if ($url !== '') {
                Tools::redirect($url);
            }
            $this->errors[] = $this->module->l('Moova todavía no tiene la etiqueta de este envío. Probá de nuevo en unos minutos.', 'adminmoovaordercontroller');
        }

        return false;
    }

    public function initContent()
    {
        if ($this->ajax) {
            return;
        }
        $this->page('order_message.tpl', [
            'message' => $this->errors ? reset($this->errors) : '',
            'orders_url' => $this->context->link->getAdminLink('AdminOrders'),
        ]);
        $this->errors = [];
    }

    private function order()
    {
        $order = new Order((int) Tools::getValue('id_order'));

        return Validate::isLoadedObject($order) ? $order : null;
    }

    private function perform(callable $action)
    {
        $order = $this->isAllowedPost() ? $this->order() : null;
        if (!$order) {
            return $this->deny();
        }
        $error = $action($order);
        $this->answer([
            'ok' => $error === '',
            'message' => $error,
            'reference' => '#' . (int) $order->id,
            'order_url' => $this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => (int) $order->id, 'vieworder' => 1]),
            'box' => MoovaShipmentView::boxContent($order),
            'cell' => MoovaOrdersGrid::cellFor($order),
        ]);
    }

    public function ajaxProcessCreate()
    {
        $this->perform(function (Order $order) {
            $type = Tools::getValue('type') ?: MoovaShippingTypes::fromCarrier($order->id_carrier);
            if (!$type) {
                return $this->module->l('El comprador no eligió Moova. Si querés mandarlo igual, elegí el servicio dentro del pedido.', 'adminmoovaordercontroller');
            }
            if (Tools::getValue('bulk') && MoovaShipmentView::hasLiveShipment(MoovaShipment::find($order->id))) {
                return $this->module->l('Ya tenía un envío creado.', 'adminmoovaordercontroller');
            }

            return MoovaShipmentService::create($order, $type);
        });
    }

    public function ajaxProcessReady()
    {
        $this->perform(['MoovaShipmentService', 'ready']);
    }

    public function ajaxProcessRefresh()
    {
        $this->perform(['MoovaShipmentService', 'refresh']);
    }
}
