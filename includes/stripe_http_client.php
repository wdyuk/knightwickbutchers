<?php

/**
 * Configures Stripe to use PHP HTTPS streams on hosts where the cURL extension
 * is unavailable. The Stripe SDK defaults to cURL even when allow_url_fopen is
 * enabled, which otherwise makes checkout fail before an API request is sent.
 */
function configure_stripe_http_client()
{
    static $configured = false;

    if ($configured || function_exists('curl_init')) {
        return;
    }

    $configured = true;
    \Stripe\ApiRequestor::setHttpClient(new StripeStreamHttpClient());
}

class StripeStreamHttpClient implements \Stripe\HttpClient\ClientInterface
{
    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        if ($hasFile) {
            throw new \Stripe\Exception\UnexpectedValueException('File uploads require the PHP cURL extension.');
        }

        $method = strtolower($method);
        $params = \Stripe\Util\Util::objectsToIds($params, $method === 'post' && $apiMode === 'v2');
        $body = null;

        if ($method === 'post') {
            $body = ($apiMode === 'v2') ? json_encode($params) : \Stripe\Util\Util::encodeParameters($params);
        } elseif ($method === 'get' || $method === 'delete') {
            if (!empty($params)) {
                $separator = (strpos($absUrl, '?') === false) ? '?' : '&';
                $absUrl .= $separator . \Stripe\Util\Util::encodeParameters($params, $apiMode);
            }
        } else {
            throw new \Stripe\Exception\UnexpectedValueException('Unrecognized HTTP method ' . $method);
        }

        $httpOptions = array(
            'method' => strtoupper($method),
            'header' => implode("\r\n", $headers) . "\r\n",
            'timeout' => 80,
            'ignore_errors' => true,
        );
        if ($body !== null) {
            $httpOptions['content'] = $body;
        }

        $context = stream_context_create(array('http' => $httpOptions));
        $stream = @fopen($absUrl, 'rb', false, $context);
        if ($stream === false) {
            throw new \Stripe\Exception\ApiConnectionException('Could not connect to Stripe.');
        }

        $response = stream_get_contents($stream);
        $metadata = stream_get_meta_data($stream);
        fclose($stream);

        if ($response === false) {
            throw new \Stripe\Exception\ApiConnectionException('Could not read Stripe response.');
        }

        $status = 0;
        $responseHeaders = array();
        $headerLines = isset($metadata['wrapper_data']) ? $metadata['wrapper_data'] : array();
        foreach ((array) $headerLines as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $status = (int) $matches[1];
                continue;
            }
            if (strpos($header, ':') !== false) {
                list($name, $value) = explode(':', $header, 2);
                $responseHeaders[trim($name)] = trim($value);
            }
        }

        return array($response, $status, $responseHeaders);
    }
}
