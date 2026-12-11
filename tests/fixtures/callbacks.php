<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

use GuzzleHttp\Client;
use PayNL\Sdk\Config\Config;
use PayNL\Sdk\Http\GuzzleClientFactoryInterface;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/includes/classes/PPMFWC/Gateways.php';
require dirname(__DIR__, 2) . '/includes/classes/PPMFWC/Helper/Data.php';

class ReturnResult extends Error
{
}

function wp_is_json_request(): bool
{
    return false;
}

function sanitize_text_field($value): string
{
    return is_scalar($value) ? trim(strip_tags((string)$value)) : '';
}

function get_option($name, $default): string
{
    return 'no';
}

function wc_get_checkout_url(): string
{
    return '/checkout';
}

function wp_die($message, $title, $args): never
{
    throw new ReturnResult('HTTP ' . $args['response']);
}

function WC(): object
{
    return (object)['session' => new class {
        public function get($key, $default): array
        {
            return $key === 'payparts_orders' ? [42 => true] : $default;
        }
    }];
}

function wc_get_order($orderId): never
{
    throw new ReturnResult('PayParts order ' . $orderId);
}

class PPMFWC_Helper_Transaction
{
    public static function getTransaction($orderId): never
    {
        throw new ReturnResult('Local transaction ' . $orderId);
    }
}

class PPMFWC_Helper_Config
{
    public static function getPayConfig(): Config
    {
        return (new Config())
            ->setUsername('test')
            ->setPassword('test')
            ->setCaching(false)
            ->setGuzzleClientFactory(new class implements GuzzleClientFactoryInterface {
                public function create(array $config): Client
                {
                    throw new LogicException('Invalid callback reached the API transport.');
                }
            });
    }
}
