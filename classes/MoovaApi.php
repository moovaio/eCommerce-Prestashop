<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class MoovaApi
{
    const URLS = [
        MoovaSettings::PROD => 'https://api-prod.moova.io',
        MoovaSettings::TEST => 'https://api-dev.moova.io',
    ];
    const QUOTE_TIMEOUT = 8;

    private $environment;
    private $app;
    private $secret;

    public function __construct($environment, $app, $secret)
    {
        $this->environment = $environment;
        $this->app = $app;
        $this->secret = $secret;
    }

    public static function active()
    {
        $environment = MoovaSettings::environment();
        $credentials = MoovaSettings::credentials($environment);

        return new self($environment, $credentials['app'], $credentials['secret']);
    }

    /**
     * @return array status is 0 when there was no HTTP response at all
     */
    public function call($method, $path, array $data = [], $timeout = 15)
    {
        $query = ['appId' => $this->app] + ($method === 'GET' ? $data : []);
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                // A line break in a pasted key would let it inject headers.
                'Authorization: ' . preg_replace('/[\r\n]/', '', $this->secret),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
        ];
        if ($method !== 'GET') {
            $options[CURLOPT_POSTFIELDS] = json_encode($data ?: new stdClass());
        }
        $curl = curl_init(self::URLS[$this->environment] . $path . '?' . http_build_query($query));
        curl_setopt_array($curl, $options);
        $raw = curl_exec($curl);
        $status = $raw === false ? 0 : (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);

        $body = $raw === false ? null : json_decode($raw, true);
        $summary = sprintf('API %s %s (%s) - %d', $method, $path, $this->environment, $status);
        if ($status === 0) {
            MoovaLog::error($summary . ' - ' . $error);
        } else {
            MoovaLog::info($summary . ' - ' . MoovaLog::json($data) . ' - ' . MoovaLog::json($body));
        }
        MoovaConnection::recordStatus($this->environment, $this->app, $this->secret, $status);

        return ['status' => $status, 'body' => is_array($body) ? $body : []];
    }

    public static function isSuccess(array $response)
    {
        return $response['status'] >= 200 && $response['status'] < 300;
    }
}
