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

class AdminMoovaHomeController extends MoovaAdminController
{
    public function initContent()
    {
        $this->page('home.tpl', MoovaHome::view());
    }
}
