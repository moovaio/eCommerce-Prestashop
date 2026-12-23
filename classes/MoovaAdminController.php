<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

abstract class MoovaAdminController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->show_page_header_toolbar = false;
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        $this->addCSS($this->module->getPathUri() . 'views/css/moova.css?v=' . $this->module->version);
        $this->addJS($this->module->getPathUri() . 'views/js/admin.js?v=' . $this->module->version);
    }

    protected function page($template, array $vars)
    {
        $link = $this->context->link;
        $this->context->smarty->assign($vars + [
            'home_url' => $link->getAdminLink('AdminMoovaHome'),
            'logs_url' => $link->getAdminLink('AdminMoovaLogs'),
            'docs_url' => MoovaSettings::DOCS_URL,
            'moova_tpl' => _PS_MODULE_DIR_ . 'moova/views/templates/admin/',
        ]);
        $this->content = $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'moova/views/templates/admin/' . $template);
        $this->context->smarty->assign('content', $this->content);
    }

    // PrestaShop's own check depends on the version and on the kind of request, so nothing here relies on it.
    protected function isAllowedPost()
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST' && $this->checkToken() && $this->access('edit');
    }

    protected function answer(array $data)
    {
        header('Content-Type: application/json');
        $this->ajaxRender(json_encode($data));
    }

    protected function deny()
    {
        http_response_code(403);
        $this->answer(['ok' => false, 'message' => $this->module->l('No tenés permiso para hacer esto, o la sesión venció. Actualizá la página.', 'moovaadmincontroller')]);
    }

    public function displayAjax()
    {
    }
}
