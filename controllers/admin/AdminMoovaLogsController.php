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

class AdminMoovaLogsController extends MoovaAdminController
{
    const PER_PAGE = 50;

    public function postProcess()
    {
        if (Tools::isSubmit('submitMoovaDebug') && $this->isAllowedPost()) {
            Configuration::updateValue('MOOVA_DEBUG', (int) (bool) Tools::getValue('debug'));
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminMoovaLogs', true, [], ['saved' => 1]));
        }
    }

    public function initContent()
    {
        $day = Tools::getValue('day');
        $day = is_string($day) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) ? $day : '';
        $level = in_array(Tools::getValue('level'), ['error', 'info'], true) ? Tools::getValue('level') : '';
        $page = max(1, (int) Tools::getValue('p'));

        $where = ' FROM ' . _DB_PREFIX_ . 'log WHERE message LIKE \'' . pSQL(MoovaLog::PREFIX) . '%\'';
        if ($day) {
            $where .= ' AND date_add BETWEEN \'' . pSQL($day) . ' 00:00:00\' AND \'' . pSQL($day) . ' 23:59:59\'';
        }
        if ($level) {
            $where .= ' AND severity ' . ($level === 'error' ? '>=' : '<') . ' ' . MoovaLog::ERROR;
        }
        $total = (int) Db::getInstance()->getValue('SELECT COUNT(*)' . $where, false);
        $rows = Db::getInstance()->executeS(
            'SELECT date_add, severity, message' . $where .
            ' ORDER BY id_log DESC LIMIT ' . (($page - 1) * self::PER_PAGE) . ', ' . self::PER_PAGE,
            true,
            false
        );
        $logs = array_map(function ($row) {
            return [
                'date' => date('d/m/Y H:i:s', strtotime($row['date_add'])),
                'error' => (int) $row['severity'] >= MoovaLog::ERROR,
                'message' => substr($row['message'], strlen(MoovaLog::PREFIX)),
            ];
        }, $rows ?: []);

        $url = function ($target) use ($day, $level) {
            return $this->context->link->getAdminLink('AdminMoovaLogs', true, [], array_filter(['day' => $day, 'level' => $level, 'p' => $target]));
        };
        $this->page('logs.tpl', [
            'logs' => $logs,
            'day' => $day,
            'level' => $level,
            'debug' => (bool) Configuration::get('MOOVA_DEBUG'),
            'saved' => (bool) Tools::getValue('saved'),
            'environment' => MoovaSettings::environmentLabel(MoovaSettings::environment()),
            'form_url' => $this->context->link->getAdminLink('AdminMoovaLogs'),
            'newer_url' => $page > 1 ? $url($page - 1) : '',
            'older_url' => $total > $page * self::PER_PAGE ? $url($page + 1) : '',
        ]);
    }
}
