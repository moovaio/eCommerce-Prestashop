<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaShipmentService
{
    /**
     * A status that came from Moova must not be sent back to Moova.
     *
     * @var bool
     */
    private static $receiving = false;

    /**
     * @return string error for the merchant, empty when the order has its shipment
     */
    public static function create(Order $order, $type)
    {
        if (!in_array($type, MoovaShippingTypes::ALL, true)) {
            return Moova::i()->l('Elegí el servicio: Regular o Día siguiente.', 'moovashipmentservice');
        }
        $lock = pSQL('moova_' . _DB_NAME_ . '_' . (int) $order->id);
        if (!Db::getInstance()->getValue('SELECT GET_LOCK(\'' . $lock . '\', 20)', false)) {
            return Moova::i()->l('Ya estamos creando este envío. Actualizá la página en unos segundos.', 'moovashipmentservice');
        }
        try {
            $shipment = MoovaShipment::find($order->id);
            if ($shipment['shipment_id'] !== '' && $shipment['status'] !== 'CANCELED') {
                return '';
            }

            return self::send($order, $type);
        } catch (Throwable $e) {
            MoovaLog::error('Pedido ' . (int) $order->id . ' - ' . $e->getMessage());

            return self::fail($order, $type, Moova::i()->l('No pudimos armar el envío. El detalle está en Registros.', 'moovashipmentservice'));
        } finally {
            Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . $lock . '\')', false);
        }
    }

    private static function send(Order $order, $type)
    {
        $to = MoovaAddress::destination($order->id_address_delivery);
        if (!$to) {
            return self::fail($order, $type, Moova::i()->l('El pedido no tiene dirección de envío.', 'moovashipmentservice'));
        }
        $customer = new Customer((int) $order->id_customer);
        $address = new Address((int) $order->id_address_delivery);
        $to['description'] = (string) $order->getFirstMessage();
        $to['contact'] = [
            'firstName' => $address->firstname ?: $customer->firstname,
            'lastName' => $address->lastname ?: $customer->lastname,
            'email' => $customer->email,
            'phone' => $to['phone'],
        ];
        $payload = MoovaQuoter::payload($type, $to, $order->getProductsDetail());
        $payload['internalCode'] = $order->reference;

        $api = MoovaApi::active();
        $response = $api->call('POST', '/b2b/shippings', $payload);
        $body = $response['body'];
        $id = isset($body['id']) && is_scalar($body['id']) ? (string) $body['id'] : '';
        if (!MoovaApi::isSuccess($response) || !MoovaShipment::isValidId($id) || !empty($body['addressErrors'])) {
            if (MoovaApi::isSuccess($response) && MoovaShipment::isValidId($id)) {
                // Moova keeps a draft it could not locate; the retry creates another one.
                $api->call('POST', '/b2b/shippings/' . $id . '/cancel', ['reason' => 'Address not found']);
                $response['status'] = 422;
                $response['body']['errors'] = [['detail' => 'The to.address']];
            }
            MoovaLog::error(sprintf('Pedido %d - POST /b2b/shippings - %d - %s', $order->id, $response['status'], MoovaLog::json($body)));

            return self::fail($order, $type, self::reason($response));
        }

        MoovaShipment::save($order->id, [
            'shipment_id' => $id,
            'type' => $type,
            'status' => MoovaShipment::normalizeStatus(isset($body['status']) ? $body['status'] : '') ?: 'DRAFT',
            'error' => '',
        ]);
        if (MoovaShippingTypes::fromCarrier($order->id_carrier)) {
            $orderCarrier = new OrderCarrier((int) $order->getIdOrderCarrier());
            if (Validate::isLoadedObject($orderCarrier)) {
                $orderCarrier->tracking_number = $id;
                $orderCarrier->update();
            }
        }

        return '';
    }

    private static function fail(Order $order, $type, $reason)
    {
        MoovaShipment::save($order->id, ['shipment_id' => '', 'type' => $type, 'status' => '', 'error' => $reason]);

        return $reason;
    }

    private static function reason(array $response)
    {
        $module = Moova::i();
        $status = $response['status'];
        if ($status === 0) {
            return $module->l('Moova no respondió a tiempo. Antes de reintentar, fijate en el panel de Moova si el envío se creó.', 'moovashipmentservice');
        }
        if ($status === 401) {
            return $module->l('Moova no aceptó las credenciales. Revisalas en la configuración, paso Conectar.', 'moovashipmentservice');
        }
        if ($status === 429 || $status >= 500) {
            return $module->l('Moova no respondió. Probá de nuevo en unos minutos.', 'moovashipmentservice');
        }
        $details = [];
        foreach (isset($response['body']['errors']) && is_array($response['body']['errors']) ? $response['body']['errors'] : [] as $error) {
            $details[] = is_array($error) && isset($error['detail']) ? (string) $error['detail'] : '';
        }
        $message = isset($response['body']['message']) && is_string($response['body']['message']) ? $response['body']['message'] : '';
        $text = implode(' ', $details) . ' ' . $message;
        if (strpos($text, 'The to.') !== false || strpos($text, 'To address') !== false) {
            return $module->l('No pudimos ubicar la dirección de envío. Revisá calle, altura y localidad en el pedido y volvé a intentar.', 'moovashipmentservice');
        }
        if (strpos($text, 'The from.') !== false || strpos($text, 'From address') !== false) {
            return $module->l('Falta la dirección de origen. Revisala en la configuración, paso Origen.', 'moovashipmentservice');
        }

        return sprintf($module->l('Moova rechazó los datos del envío (código %d). El detalle está en Registros.', 'moovashipmentservice'), $status);
    }

    /** @return string error, empty when it went well */
    public static function ready(Order $order)
    {
        $shipment = MoovaShipment::find($order->id);
        if ($shipment['shipment_id'] === '') {
            return Moova::i()->l('El pedido no tiene un envío creado.', 'moovashipmentservice');
        }
        if (!in_array($shipment['status'], ['', 'DRAFT'], true)) {
            return Moova::i()->l('Moova ya sabe que este envío está listo.', 'moovashipmentservice');
        }

        return self::changeStatus($order, $shipment, 'ready', 'READY');
    }

    public static function cancel(Order $order)
    {
        $shipment = MoovaShipment::find($order->id);
        if ($shipment['shipment_id'] === '' || in_array($shipment['status'], ['CANCELED', 'DELIVERED', 'RETURNED'], true)) {
            return '';
        }

        return self::changeStatus($order, $shipment, 'cancel', 'CANCELED', ['reason' => 'Order canceled in prestashop']);
    }

    private static function changeStatus(Order $order, array $shipment, $action, $status, array $data = [])
    {
        $response = MoovaApi::active()->call('POST', '/b2b/shippings/' . rawurlencode($shipment['shipment_id']) . '/' . $action, $data);
        if (!MoovaApi::isSuccess($response)) {
            MoovaLog::error(sprintf('Pedido %d - %s - %d - %s', $order->id, $action, $response['status'], MoovaLog::json($response['body'])));
            if ($response['status'] === 409) {
                return Moova::i()->l('Moova no pudo aceptar el cambio: revisá la dirección del pedido y actualizá el estado.', 'moovashipmentservice');
            }

            return self::reason($response);
        }
        MoovaShipment::save($order->id, ['status' => $status]);

        return '';
    }

    public static function refresh(Order $order)
    {
        $shipment = MoovaShipment::find($order->id);
        if ($shipment['shipment_id'] === '') {
            return Moova::i()->l('El pedido no tiene un envío creado.', 'moovashipmentservice');
        }
        $response = MoovaApi::active()->call('GET', '/b2b/shippings/' . rawurlencode($shipment['shipment_id']));
        if ($response['status'] === 404) {
            return sprintf(
                Moova::i()->l('Moova no encuentra este envío en %s.', 'moovashipmentservice'),
                MoovaSettings::environmentLabel(MoovaSettings::environment())
            );
        }
        if (!MoovaApi::isSuccess($response)) {
            return self::reason($response);
        }
        $status = MoovaShipment::normalizeStatus(isset($response['body']['status']) ? $response['body']['status'] : '');
        $history = isset($response['body']['statusHistory']) && is_array($response['body']['statusHistory']) ? $response['body']['statusHistory'] : [];
        if ($status === '' && $history) {
            usort($history, function ($a, $b) {
                return strcmp((string) ($a['createdAt'] ?? ''), (string) ($b['createdAt'] ?? ''));
            });
            $status = MoovaShipment::normalizeStatus(end($history)['status'] ?? '');
        }
        MoovaShipment::save($order->id, ['status' => $status ?: $shipment['status']]);

        return '';
    }

    /** @return string https URL, or empty */
    public static function labelUrl(Order $order)
    {
        $shipment = MoovaShipment::find($order->id);
        if ($shipment['shipment_id'] === '') {
            return '';
        }
        $response = MoovaApi::active()->call('GET', '/b2b/shippings/' . rawurlencode($shipment['shipment_id']) . '/label');
        $url = isset($response['body']['label']) && is_string($response['body']['label']) ? $response['body']['label'] : '';

        return strpos($url, 'https://') === 0 ? $url : '';
    }

    public static function trackingUrl($shipmentId)
    {
        return MoovaSettings::DASHBOARD_URLS[MoovaSettings::environment()] . 'external?id=' . rawurlencode($shipmentId);
    }

    /**
     * @return bool false when the notice does not belong to any order with a Moova shipment
     */
    public static function receive($shipmentId, $reference, $status)
    {
        $idOrder = MoovaShipment::isValidId($shipmentId) ? MoovaShipment::findOrderByShipment($shipmentId) : 0;
        if (!$idOrder && $reference !== '') {
            foreach (Order::getByReference($reference) as $candidate) {
                $known = MoovaShipment::find($candidate->id)['shipment_id'];
                // A late notice of a shipment that was replaced must not touch the order.
                if ($known !== '' && ($shipmentId === '' || $known === $shipmentId)) {
                    $idOrder = (int) $candidate->id;
                    break;
                }
            }
        }
        $status = MoovaShipment::normalizeStatus($status);
        $order = new Order($idOrder);
        if (!$idOrder || $status === '' || !Validate::isLoadedObject($order)) {
            return false;
        }
        MoovaShipment::save($idOrder, ['status' => $status]);

        $target = (int) Configuration::get('RECEIVE_MOOVA_STATUS_' . $status);
        if ($target && $target !== (int) $order->current_state && Validate::isLoadedObject(new OrderState($target))) {
            self::$receiving = true;
            try {
                $history = new OrderHistory();
                $history->id_order = $idOrder;
                $history->changeIdOrderState($target, $idOrder);
                $history->addWithemail();
            } finally {
                self::$receiving = false;
            }
        }

        return true;
    }

    public static function onOrderStatus(Order $order, $idState)
    {
        $type = MoovaShippingTypes::fromCarrier($order->id_carrier);
        if (self::$receiving || !$type) {
            return;
        }
        if ((int) $idState === (int) Configuration::get('PS_OS_CANCELED')) {
            self::cancel($order);

            return;
        }
        $shipment = MoovaShipment::find($order->id);
        if ($shipment['status'] === 'CANCELED' || self::create($order, $shipment['type'] ?: $type) !== '') {
            return;
        }
        if ((int) $idState === (int) Configuration::get('MOOVA_STATUS_START_SHIPPING')
            && MoovaShipment::find($order->id)['status'] === 'DRAFT') {
            self::ready($order);
        }
    }
}
