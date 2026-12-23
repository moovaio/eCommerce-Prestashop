<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaInstaller
{
    const HOOKS = [
        'addWebserviceResources',
        'actionOrderStatusUpdate',
        'displayHeader',
        'displayBackOfficeHeader',
        'displayAdminOrderSide',
        'actionOrderGridDefinitionModifier',
        'actionOrderGridDataModifier',
    ];
    const OLD_HOOKS = ['header', 'backOfficeHeader', 'moduleRoutes', 'displayAdminOrderContentShip', 'displayAdminOrderRight'];

    private $module;

    public function __construct(Moova $module)
    {
        $this->module = $module;
    }

    public function install()
    {
        Configuration::updateValue('PS_WEBSERVICE', 1);
        if (Configuration::get('MOOVA_LIVE_MODE') === false) {
            Configuration::updateValue('MOOVA_LIVE_MODE', 1);
        }
        foreach (MoovaSettings::ADDRESS_MAP as $field => $column) {
            if (!Configuration::get('MAP_MOOVA_CHECKOUT_' . $field)) {
                Configuration::updateValue('MAP_MOOVA_CHECKOUT_' . $field, $column);
            }
        }

        return $this->createTables() && $this->installCarriers(true) && $this->installTabs() && $this->module->registerHook(self::HOOKS);
    }

    public function createTables()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . MoovaShipment::TABLE . '` (
                `id_order` INT(10) UNSIGNED NOT NULL,
                `shipment_id` VARCHAR(64) NOT NULL DEFAULT \'\',
                `type` VARCHAR(16) NOT NULL DEFAULT \'\',
                `status` VARCHAR(32) NOT NULL DEFAULT \'\',
                `error` VARCHAR(500) NOT NULL DEFAULT \'\',
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_order`),
                KEY `shipment_id` (`shipment_id`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public function installCarriers($regularActive)
    {
        foreach (MoovaShippingTypes::ALL as $type) {
            if (!MoovaShippingTypes::carrier($type)
                && !$this->addCarrier($type, $type === MoovaShippingTypes::REGULAR && $regularActive)) {
                return false;
            }
        }

        return true;
    }

    public function addCarrier($type, $active)
    {
        $carrier = new Carrier();
        $carrier->name = MoovaShippingTypes::label($type);
        $carrier->is_module = true;
        $carrier->url = 'https://dashboard.moova.io/external?id=@';
        $carrier->active = (bool) $active;
        $carrier->range_behavior = 0;
        $carrier->shipping_handling = false;
        $carrier->need_range = true;
        $carrier->shipping_external = true;
        $carrier->external_module_name = $this->module->name;
        $carrier->shipping_method = Carrier::SHIPPING_METHOD_PRICE;
        foreach (Language::getLanguages(false) as $lang) {
            $carrier->delay[$lang['id_lang']] = MoovaShippingTypes::defaultDelay($type);
        }
        if (!$carrier->add()) {
            return false;
        }
        MoovaShippingTypes::setReference($type, $carrier->id);
        self::setLogo($carrier, true);

        $carrier->setGroups(array_column(Group::getGroups((int) Configuration::get('PS_LANG_DEFAULT')), 'id_group'));
        self::ensureRange($carrier);
        $zone = (int) (new Country((int) Configuration::get('PS_COUNTRY_DEFAULT')))->id_zone;
        if ($zone) {
            $carrier->addZone($zone);
        }

        return true;
    }

    public static function setLogo(Carrier $carrier, $visible)
    {
        $file = _PS_SHIP_IMG_DIR_ . (int) $carrier->id . '.jpg';
        if ($visible && !is_file($file)) {
            copy(_PS_MODULE_DIR_ . 'moova/views/img/carrier_image.jpg', $file);
        } elseif (!$visible && is_file($file)) {
            unlink($file);
        }
    }

    public function installTabs()
    {
        $parent = $this->addTab('AdminMoova', $this->module->l('Moova', 'moovainstaller'), (int) Tab::getIdFromClassName('IMPROVE'), 'local_shipping');

        return $parent
            && $this->addTab('AdminMoovaHome', $this->module->l('Inicio', 'moovainstaller'), $parent)
            && $this->addTab('AdminMoovaSetup', $this->module->l('Configuración', 'moovainstaller'), $parent)
            && $this->addTab('AdminMoovaLogs', $this->module->l('Registros', 'moovainstaller'), $parent)
            && $this->addTab('AdminMoovaOrder', $this->module->l('Envíos de Moova', 'moovainstaller'), -1);
    }

    private function addTab($class, $name, $idParent, $icon = '')
    {
        $tab = new Tab((int) Tab::getIdFromClassName($class));
        $tab->class_name = $class;
        $tab->module = $this->module->name;
        $tab->id_parent = $idParent;
        $tab->active = true;
        $tab->icon = $icon;
        $tab->name = [];
        foreach (Language::getLanguages(false) as $language) {
            $tab->name[$language['id_lang']] = $name;
        }

        return $tab->save() ? (int) $tab->id : 0;
    }

    public function uninstall()
    {
        foreach (['AdminMoovaOrder', 'AdminMoovaLogs', 'AdminMoovaSetup', 'AdminMoovaHome', 'AdminMoova'] as $class) {
            $id = (int) Tab::getIdFromClassName($class);
            if ($id) {
                (new Tab($id))->delete();
            }
        }
        foreach (MoovaShippingTypes::ALL as $type) {
            $carrier = MoovaShippingTypes::carrier($type);
            if ($carrier) {
                $carrier->active = false;
                $carrier->deleted = true;
                $carrier->update();
            }
        }
        MoovaConnection::deleteWebhookKeys();
        $this->deleteSettings(['MOOVA\\_%', 'DEV\\_MOOVA\\_%', 'MAP\\_MOOVA\\_%', 'RECEIVE\\_MOOVA\\_%']);

        return true;
    }

    // The shipments table stays: it is the store's only link between its orders and Moova.
    private function deleteSettings(array $patterns)
    {
        foreach ($patterns as $pattern) {
            $rows = Db::getInstance()->executeS(
                'SELECT DISTINCT name FROM ' . _DB_PREFIX_ . 'configuration WHERE name LIKE \'' . $pattern . '\''
            );
            foreach ($rows ?: [] as $row) {
                Configuration::deleteByName($row['name']);
            }
        }
    }

    /**
     * From v1.x: one global setup and one carrier become the setup and carrier of Regular.
     */
    // Without a range of its shipping method PrestaShop never offers the carrier; v1.x created the wrong one.
    private static function ensureRange(Carrier $carrier)
    {
        $byPrice = (int) $carrier->getShippingMethod() === Carrier::SHIPPING_METHOD_PRICE;
        if ($byPrice ? RangePrice::getRanges($carrier->id) : RangeWeight::getRanges($carrier->id)) {
            return;
        }
        $range = $byPrice ? new RangePrice() : new RangeWeight();
        $range->id_carrier = $carrier->id;
        $range->delimiter1 = '0';
        $range->delimiter2 = '10000';
        $range->add();
    }

    public function upgradeFromV1()
    {
        $old = Carrier::getCarrierByReference((int) Configuration::get('MOOVA_CARRIER_ID_REFERENCE'));
        $hadCarrier = $old && Validate::isLoadedObject($old);
        if ($hadCarrier) {
            MoovaShippingTypes::setReference(MoovaShippingTypes::REGULAR, $old->id_reference);
            $this->renameOldCarrier($old);
            self::ensureRange($old);
        }

        $prices = [
            'PRICE_MODE' => Configuration::get('SPECIAL_PRICING_OPTIONS') ?: MoovaShippingTypes::PRICE_MOOVA,
            'FIXED_PRICE' => Configuration::get('MOOVA_FIXED_PRICE'),
            'MIN_PRICE' => Configuration::get('MOOVA_MIN_PRICE'),
            'MAX_PRICE' => Configuration::get('MOOVA_MAX_PRICE'),
            'FREE_SHIPPING' => (int) Configuration::get('MOOVA_FREE_SHIPPING'),
            'FREE_SHIPPING_FROM' => Configuration::get('MOOVA_MIN_FREE_SHIPPING_PRICE'),
            'EXTRA' => 0,
        ];
        if (!in_array($prices['PRICE_MODE'], [MoovaShippingTypes::PRICE_MOOVA, MoovaShippingTypes::PRICE_FIXED, MoovaShippingTypes::PRICE_RANGE], true)) {
            $prices['PRICE_MODE'] = MoovaShippingTypes::PRICE_MOOVA;
        }
        foreach (MoovaShippingTypes::ALL as $type) {
            foreach ($prices as $name => $value) {
                MoovaShippingTypes::set($type, $name, (string) $value);
            }
        }

        // v1.x escaped these twice: "O'Higgins" was stored as "O\'Higgins".
        foreach (['ADDRESS', 'NAME', 'SURNAME', 'EMAIL', 'PHONE', 'COMMENT', 'FLOOR', 'APARTMENT'] as $field) {
            $value = Configuration::get('MOOVA_ORIGIN_' . $field);
            if ($value && stripslashes($value) !== $value) {
                Configuration::updateValue('MOOVA_ORIGIN_' . $field, stripslashes($value));
            }
        }
        foreach (['RECEIVE_MOOVA_STATUS_ATPICKUPPOINT', 'RECEIVE_MOOVA_STATUS_WAITINGCLIENT'] as $key) {
            Configuration::deleteByName($key);
        }

        $ok = $this->createTables() && $this->installCarriers(!$hadCarrier) && $this->installTabs();
        foreach (self::OLD_HOOKS as $hook) {
            $this->module->unregisterHook($hook);
        }
        $ok = $ok && $this->module->registerHook(self::HOOKS);
        if ($hadCarrier) {
            $ok = $ok && $this->importShipments((int) $old->id_reference);
        }
        if ($ok) {
            foreach (['MOOVA_CARRIER_ID_REFERENCE', 'SPECIAL_PRICING_OPTIONS', 'MOOVA_FIXED_PRICE', 'MOOVA_MIN_PRICE', 'MOOVA_MAX_PRICE', 'MOOVA_MULTIPLY_PRICE', 'MOOVA_FREE_SHIPPING', 'MOOVA_MIN_FREE_SHIPPING_PRICE'] as $key) {
                Configuration::deleteByName($key);
            }
        }

        return $ok;
    }

    // Only the texts that v1.x wrote; whatever the merchant customized stays.
    private function renameOldCarrier(Carrier $carrier)
    {
        $carrier = new Carrier((int) $carrier->id);
        if ($carrier->name === 'Moova') {
            $carrier->name = MoovaShippingTypes::label(MoovaShippingTypes::REGULAR);
        }
        foreach ($carrier->delay as $idLang => $delay) {
            if (in_array($delay, ['24 hours delivery', 'Entrega en 24 horas'], true)) {
                $carrier->delay[$idLang] = MoovaShippingTypes::defaultDelay(MoovaShippingTypes::REGULAR);
            }
        }
        $carrier->update();
    }

    private function importShipments($reference)
    {
        return Db::getInstance()->execute(
            'INSERT IGNORE INTO ' . _DB_PREFIX_ . MoovaShipment::TABLE . ' (id_order, shipment_id, type, status, error, date_upd)
            SELECT oc.id_order, LEFT(MAX(oc.tracking_number), 64), \'' . pSQL(MoovaShippingTypes::REGULAR) . '\', \'\', \'\', MAX(oc.date_add)
            FROM ' . _DB_PREFIX_ . 'order_carrier oc
            INNER JOIN ' . _DB_PREFIX_ . 'carrier c ON c.id_carrier = oc.id_carrier
            WHERE c.id_reference = ' . (int) $reference . ' AND oc.tracking_number <> \'\'
            GROUP BY oc.id_order'
        );
    }
}
