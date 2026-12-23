<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/classes/WebserviceSpecificManagementWebhookMoova.php';

class Moova extends CarrierModule
{
    public $id_carrier;

    public function __construct()
    {
        $this->name = 'moova';
        $this->tab = 'shipping_logistics';
        $this->version = '2.0.0';
        $this->author = 'Moova.io';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->module_key = '8d7853cc1d2a2821ca4e4e41dc2db3e6';
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.2.99'];

        parent::__construct();

        $this->displayName = $this->l('Moova');
        $this->description = $this->l('Cotizá, creá y seguí tus envíos con Moova.');
        $this->confirmUninstall = $this->l('¿Querés desinstalar Moova?');
    }

    /** @return Moova */
    public static function i()
    {
        return Module::getInstanceByName('moova');
    }

    public function install()
    {
        if (!extension_loaded('curl')) {
            $this->_errors[] = $this->l('Para instalar este módulo, activá la extensión cURL en tu servidor.');

            return false;
        }

        return parent::install() && (new MoovaInstaller($this))->install();
    }

    public function uninstall()
    {
        return (new MoovaInstaller($this))->uninstall() && parent::uninstall();
    }

    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminMoovaHome'));
    }

    /**
     * PrestaShop sets id_carrier to the carrier it is pricing.
     *
     * @return float|false false hides the carrier
     */
    public function getOrderShippingCost($cart, $shipping_cost)
    {
        $type = MoovaShippingTypes::fromCarrier($this->id_carrier);
        $to = $type ? MoovaAddress::destination($cart->id_address_delivery) : null;
        $products = $to ? $cart->getProducts() : [];
        if (!$products) {
            return false;
        }
        $quote = MoovaQuoter::quote($type, $to, $products);
        if ($quote['price'] === null) {
            return false;
        }

        return MoovaShippingTypes::price($type, $quote['price'], $cart->getOrderTotal(false, Cart::ONLY_PRODUCTS)) + $shipping_cost;
    }

    public function getOrderShippingCostExternal($params)
    {
        return $this->getOrderShippingCost($params, 0);
    }

    public function hookActionOrderStatusUpdate($params)
    {
        // A Moova failure must never stop the merchant from changing the order.
        try {
            $order = new Order((int) $params['id_order']);
            if (Validate::isLoadedObject($order)) {
                MoovaShipmentService::onOrderStatus($order, $params['newOrderStatus']->id);
            }
        } catch (Exception $e) {
            MoovaLog::error('actionOrderStatusUpdate - ' . $e->getMessage());
        }
    }

    public function hookAddWebserviceResources()
    {
        return [
            'WebhookMoova' => [
                'description' => 'Moova shipment notices',
                'specific_management' => true,
                'forbidden_method' => ['GET', 'PUT', 'PATCH', 'DELETE', 'HEAD'],
            ],
        ];
    }

    public function hookDisplayHeader()
    {
        $key = Configuration::get('GOOGLE_API_KEY');
        if ($key && in_array($this->context->controller->php_self, ['order', 'address'], true)) {
            Media::addJsDef(['moova' => ['key' => $key]]);
            $this->context->controller->registerJavascript('moova', 'modules/moova/views/js/checkout.js');
        }
    }

    private function isOrdersPage()
    {
        $controller = $this->context->controller;

        return ($controller && isset($controller->controller_name) && $controller->controller_name === 'AdminOrders')
            || Tools::getValue('controller') === 'AdminOrders';
    }

    public function hookDisplayBackOfficeHeader()
    {
        if (!$this->isOrdersPage()) {
            return '';
        }
        $this->context->smarty->assign([
            'moova_css' => $this->_path . 'views/css/moova.css?v=' . $this->version,
            'moova_js' => $this->_path . 'views/js/orders.js?v=' . $this->version,
            'moova_orders' => json_encode([
                'url' => $this->context->link->getAdminLink('AdminMoovaOrder', true, [], ['ajax' => 1]),
                'texts' => MoovaShipmentView::bulkTexts(),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ]);

        return $this->fetch('module:moova/views/templates/hook/orders_header.tpl');
    }

    public function hookDisplayAdminOrderSide($params)
    {
        $order = new Order((int) $params['id_order']);

        return Validate::isLoadedObject($order) ? MoovaShipmentView::box($order) : '';
    }

    public function hookActionOrderGridDefinitionModifier($params)
    {
        MoovaOrdersGrid::define($params['definition']);
    }

    public function hookActionOrderGridDataModifier($params)
    {
        $params['data'] = MoovaOrdersGrid::fill($params['data']);
    }
}
