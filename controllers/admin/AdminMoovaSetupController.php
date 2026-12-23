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

class AdminMoovaSetupController extends MoovaAdminController
{
    const STEPS = [
        MoovaSetup::CONNECT => 'MoovaStepConnect',
        MoovaSetup::ORIGIN => 'MoovaStepOrigin',
        MoovaSetup::CHECKOUT => 'MoovaStepCheckout',
        MoovaSetup::STATES => 'MoovaStepStates',
    ];
    const TEMPLATES = [
        MoovaSetup::CONNECT => 'connect',
        MoovaSetup::ORIGIN => 'origin',
        MoovaSetup::CHECKOUT => 'checkout',
        MoovaSetup::STATES => 'states',
        MoovaSetup::TEST => 'test',
    ];

    private $errorsByField = [];
    private $rejected;
    private $quote;

    private function step()
    {
        $step = (int) Tools::getValue('step');
        if ($step >= 1 && $step <= MoovaSetup::LAST && $step <= MoovaSetup::reached()) {
            return $step;
        }

        return MoovaSetup::next() ?: MoovaSetup::CONNECT;
    }

    private function url($step, array $extra = [])
    {
        return $this->context->link->getAdminLink('AdminMoovaSetup', true, [], ['step' => $step] + $extra);
    }

    public function postProcess()
    {
        if ($this->ajax) {
            return parent::postProcess();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->isAllowedPost()) {
            return false;
        }
        $step = $this->step();
        if ($step === MoovaSetup::TEST) {
            if (Tools::isSubmit('submitMoovaQuote')) {
                $this->quote = $this->quoteFromRequest();
            }

            return true;
        }
        $class = self::STEPS[$step];
        $values = $class::read(Tools::getAllValues());
        $this->errorsByField = $class::validate($values);
        if ($this->errorsByField) {
            $this->rejected = $class::redisplay($values);

            return false;
        }
        $class::save($values);
        MoovaSetup::rememberReached();

        $target = (string) Tools::getValue('moova_goto');
        if ($target === 'home') {
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminMoovaHome'));
        } elseif ((int) $target >= 1) {
            Tools::redirectAdmin($this->url((int) $target));
        } elseif (Tools::isSubmit('submitMoovaContinue')) {
            Tools::redirectAdmin($this->url($step + 1));
        } else {
            Tools::redirectAdmin($this->url($step, ['saved' => 1]));
        }

        return true;
    }

    public function initContent()
    {
        if ($this->ajax) {
            return;
        }
        MoovaSetup::rememberReached();
        $step = $this->step();
        $vars = [
            'step' => $step,
            'steps' => $this->bar($step),
            'template' => 'step_' . self::TEMPLATES[$step] . '.tpl',
            'form_url' => $this->url($step),
            'ajax_url' => $this->context->link->getAdminLink('AdminMoovaSetup', true, [], ['ajax' => 1]),
            'back_url' => $step === 1 ? $this->context->link->getAdminLink('AdminMoovaHome') : $this->url($step - 1),
            'back_target' => $step === 1 ? 'home' : $step - 1,
            'next_reached' => $step < MoovaSetup::reached(),
            'next_url' => $step < MoovaSetup::LAST ? $this->url($step + 1) : '',
            'saved' => (bool) Tools::getValue('saved') && !$this->rejected,
            'dirty' => $this->rejected !== null,
            'errors_by_field' => $this->errorsByField,
            'unsaved_text' => MoovaSetup::step($step)['unsaved'],
        ];
        if ($step === MoovaSetup::TEST) {
            $vars['values'] = [
                'address' => (string) Tools::getValue('address'),
                'detail' => (string) Tools::getValue('detail'),
                'product' => (int) Tools::getValue('product'),
            ];
            $vars['view'] = MoovaStepTest::view();
            $vars['quote'] = $this->quote;
        } else {
            $class = self::STEPS[$step];
            $vars['values'] = $this->rejected ?: $class::values();
            $vars['view'] = $class::view($vars['values']);
        }
        $this->page('setup.tpl', $vars);
    }

    private function bar($current)
    {
        $bar = [];
        $reached = MoovaSetup::reached();
        foreach (range(1, MoovaSetup::LAST) as $number) {
            $done = MoovaSetup::isDone($number);
            $step = MoovaSetup::step($number);
            $bar[$number] = [
                'title' => $step['title'],
                'state' => $number === $current ? 'current' : ($done ? 'done' : 'todo'),
                'text' => $done && $number !== $current ? MoovaSetup::shortSummary($number) : $step['hint'],
                'url' => $number !== $current && $number <= $reached ? $this->url($number) : '',
            ];
        }

        return $bar;
    }

    private function quoteFromRequest()
    {
        $text = function ($key) {
            $value = Tools::getValue($key);

            return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, 255) : '';
        };

        return MoovaStepTest::quote($text('address'), $text('detail'), (int) Tools::getValue('product'));
    }

    public function ajaxProcessTest()
    {
        if (!$this->isAllowedPost()) {
            return $this->deny();
        }
        $values = MoovaStepConnect::read(Tools::getAllValues());
        $credentials = MoovaStepConnect::credentials($values, $values['environment']);
        $error = MoovaConnection::test($values['environment'], $credentials['app'], $credentials['secret']);
        $this->answer(['ok' => $error === '', 'message' => $error]);
    }

    public function ajaxProcessReveal()
    {
        if (!$this->isAllowedPost()) {
            return $this->deny();
        }
        $environment = Tools::getValue('environment') === MoovaSettings::PROD ? MoovaSettings::PROD : MoovaSettings::TEST;
        $this->answer(['ok' => true, 'secret' => MoovaSettings::credentials($environment)['secret']]);
    }

    public function ajaxProcessSearch()
    {
        if (!$this->isAllowedPost()) {
            return $this->deny();
        }
        $query = Tools::getValue('query');
        $this->answer(['ok' => true, 'places' => MoovaAddress::search(is_string($query) ? $query : '')]);
    }

    public function ajaxProcessQuote()
    {
        if (!$this->isAllowedPost()) {
            return $this->deny();
        }
        $this->context->smarty->assign('quote', $this->quoteFromRequest());
        $this->answer(['ok' => true, 'html' => $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'moova/views/templates/admin/quote_result.tpl')]);
    }
}
