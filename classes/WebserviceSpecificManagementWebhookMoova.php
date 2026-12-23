<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class WebserviceSpecificManagementWebhookMoova implements WebserviceSpecificManagementInterface
{
    protected $objOutput;
    protected $output = '';
    protected $wsObject;
    protected $urlSegment;

    public function setUrlSegment($segments)
    {
        $this->urlSegment = $segments;

        return $this;
    }

    public function getUrlSegment()
    {
        return $this->urlSegment;
    }

    public function getWsObject()
    {
        return $this->wsObject;
    }

    public function getObjectOutput()
    {
        return $this->objOutput;
    }

    public function getContent()
    {
        return $this->objOutput->getObjectRender()->overrideContent($this->output);
    }

    public function setWsObject(WebserviceRequestCore $obj)
    {
        $this->wsObject = $obj;

        return $this;
    }

    public function setObjectOutput(WebserviceOutputBuilderCore $obj)
    {
        $this->objOutput = $obj;

        return $this;
    }

    public function manage()
    {
        $this->objOutput->setHeaderParams('Content-Type', 'application/json');
        $body = json_decode((string) Tools::file_get_contents('php://input'), true);
        $text = function ($key) use ($body) {
            return is_array($body) && isset($body[$key]) && is_scalar($body[$key]) ? (string) $body[$key] : '';
        };
        MoovaLog::info('Aviso de Moova - ' . MoovaLog::json($body));

        // Always 200: Moova would retry a notice that this store cannot use.
        $applied = false;
        try {
            if (Validate::isReference($text('internalCode'))) {
                $applied = MoovaShipmentService::receive($text('id'), $text('internalCode'), $text('status'));
            }
            if ($applied) {
                Configuration::updateValue('MOOVA_LAST_NOTICE_' . strtoupper(MoovaSettings::environment()), time());
            }
        } catch (Throwable $e) {
            MoovaLog::error('Aviso de Moova - ' . $e->getMessage());
        }
        $this->output = json_encode(['applied' => $applied]);

        return true;
    }
}
