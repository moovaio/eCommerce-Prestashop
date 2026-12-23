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
 * What the module knows about each order's shipment. The orders screens read it and never call the API.
 */
class MoovaShipment
{
    const TABLE = 'moova_shipment';

    public static function blank($idOrder)
    {
        return [
            'id_order' => (int) $idOrder,
            'shipment_id' => '',
            'type' => '',
            'status' => '',
            'error' => '',
            'date_upd' => null,
        ];
    }

    public static function find($idOrder)
    {
        $found = self::findMany([$idOrder]);

        return isset($found[(int) $idOrder]) ? $found[(int) $idOrder] : self::blank($idOrder);
    }

    public static function findMany(array $idOrders)
    {
        $idOrders = array_filter(array_map('intval', $idOrders));
        if (!$idOrders) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT id_order, shipment_id, type, status, error, date_upd FROM ' . _DB_PREFIX_ . self::TABLE .
            ' WHERE id_order IN (' . implode(',', $idOrders) . ')',
            true,
            false
        );

        return array_column($rows ?: [], null, 'id_order');
    }

    public static function findOrderByShipment($shipmentId)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT id_order FROM ' . _DB_PREFIX_ . self::TABLE . ' WHERE shipment_id = \'' . pSQL($shipmentId) . '\'',
            false
        );
    }

    public static function save($idOrder, array $changes)
    {
        $row = array_merge(self::find($idOrder), $changes, ['id_order' => (int) $idOrder, 'date_upd' => date('Y-m-d H:i:s')]);
        foreach (['shipment_id', 'type', 'status', 'error', 'date_upd'] as $field) {
            $row[$field] = pSQL($row[$field]);
        }

        return Db::getInstance()->insert(self::TABLE, $row, false, true, Db::REPLACE);
    }

    public static function normalizeStatus($status)
    {
        return is_scalar($status) ? substr(preg_replace('/[^A-Z_]/', '', strtoupper((string) $status)), 0, 32) : '';
    }

    public static function isValidId($shipmentId)
    {
        return is_string($shipmentId) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $shipmentId) === 1;
    }
}
