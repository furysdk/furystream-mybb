<?php
/**
 * Optional read-only FuryStream API client. Pure PHP, no MyBB dependency.
 * The transport is a callable (string $url, array $headers, int $timeout): array [int $status, string $body].
 */

require_once __DIR__ . '/embed.php';

if (!class_exists('FuryStreamApi')) {

    class FuryStreamApi
    {
        private $apiKey;
        private $transport;

        public function __construct($apiKey, $transport = null)
        {
            $this->apiKey = trim((string) $apiKey);
            $this->transport = $transport ? $transport : array('FuryStreamApi', 'curlTransport');
        }

        /**
         * List files. Returns array(ok, data, next_cursor, error). Never throws.
         */
        public function listFiles($q = '', $status = '', $limit = 25, $cursor = '')
        {
            $params = array('limit' => max(1, min(100, (int) $limit)));
            $q = trim((string) $q);
            if ($q !== '') {
                $params['q'] = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
            }
            if ($status !== '' && preg_match('/^[a-z_]{1,20}$/', (string) $status)) {
                $params['status'] = $status;
            }
            if ($cursor !== '' && preg_match('/^[A-Za-z0-9_\-=.]{1,512}$/', (string) $cursor)) {
                $params['cursor'] = $cursor;
            }
            $res = $this->get('/files', $params);
            if (!$res['ok']) {
                return array('ok' => false, 'data' => array(), 'next_cursor' => '', 'error' => $res['error']);
            }
            $json = $res['json'];
            $data = (isset($json['data']) && is_array($json['data'])) ? $json['data'] : array();
            $next = (isset($json['next_cursor']) && is_string($json['next_cursor'])) ? $json['next_cursor'] : '';
            return array('ok' => true, 'data' => $data, 'next_cursor' => $next, 'error' => '');
        }

        private function get($path, array $params)
        {
            if ($this->apiKey === '') {
                return array('ok' => false, 'error' => 'No API key configured.');
            }
            $url = FuryStreamEmbed::API_BASE . $path . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            $headers = array(
                'Authorization: Bearer ' . $this->apiKey,
                'Accept: application/json',
            );
            try {
                $out = call_user_func($this->transport, $url, $headers, 15);
            } catch (Exception $e) {
                return array('ok' => false, 'error' => 'Could not reach FuryStream.');
            }
            if (!is_array($out) || count($out) < 2) {
                return array('ok' => false, 'error' => 'Could not reach FuryStream.');
            }
            $status = (int) $out[0];
            $json = json_decode((string) $out[1], true);
            if ($status < 200 || $status > 299) {
                $msg = 'FuryStream returned HTTP ' . $status . '.';
                if (is_array($json)) {
                    $detail = isset($json['detail']) ? $json['detail'] : (isset($json['title']) ? $json['title'] : '');
                    if (is_string($detail) && $detail !== '') {
                        $msg .= ' ' . $detail;
                    }
                }
                return array('ok' => false, 'error' => $msg);
            }
            if (!is_array($json)) {
                return array('ok' => false, 'error' => 'FuryStream sent an unreadable answer.');
            }
            return array('ok' => true, 'json' => $json, 'error' => '');
        }

        /** Default transport: curl, falling back to streams. */
        public static function curlTransport($url, array $headers, $timeout)
        {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, array(
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ));
                $body = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $failed = ($body === false);
                curl_close($ch);
                if ($failed) {
                    throw new Exception('transport failed');
                }
                return array($status, (string) $body);
            }
            $ctx = stream_context_create(array('http' => array(
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => $timeout,
                'ignore_errors' => true,
            )));
            $body = @file_get_contents($url, false, $ctx);
            if ($body === false) {
                throw new Exception('transport failed');
            }
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('~\s(\d{3})\s~', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }
            return array($status, $body);
        }
    }
}
