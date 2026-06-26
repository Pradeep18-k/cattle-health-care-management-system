<?php
/**
 * Razorpay Route helper.
 *
 * Configure credentials with environment variables:
 *   RAZORPAY_KEY_ID
 *   RAZORPAY_KEY_SECRET
 *
 * For Route, each vet stores their Razorpay Linked Account id on the merged
 * users profile row. Orders are created with a transfer to that account.
 */

$local_config = __DIR__ . '/razorpay_local.php';
if (is_file($local_config)) {
    require_once $local_config;
}

if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: '');
}

if (!defined('RAZORPAY_KEY_SECRET')) {
    define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: '');
}

if (!defined('RAZORPAY_CA_BUNDLE')) {
    define('RAZORPAY_CA_BUNDLE', getenv('RAZORPAY_CA_BUNDLE') ?: '');
}

function razorpay_key_id(): string
{
    return (string) RAZORPAY_KEY_ID;
}

function razorpay_key_secret(): string
{
    return (string) RAZORPAY_KEY_SECRET;
}

function razorpay_is_configured(): bool
{
    return razorpay_key_id() !== '' && razorpay_key_secret() !== '';
}

function razorpay_ca_bundle_path(): string
{
    $candidates = [];

    if ((string) RAZORPAY_CA_BUNDLE !== '') {
        $candidates[] = (string) RAZORPAY_CA_BUNDLE;
    }

    $curl_cainfo = (string) ini_get('curl.cainfo');
    $openssl_cafile = (string) ini_get('openssl.cafile');

    if ($curl_cainfo !== '') {
        $candidates[] = $curl_cainfo;
    }

    if ($openssl_cafile !== '') {
        $candidates[] = $openssl_cafile;
    }

    $project_root = dirname(__DIR__);
    $wamp_root = dirname($project_root, 2);

    $candidates[] = $project_root . '/cacert.pem';
    $candidates[] = $project_root . '/certs/cacert.pem';
    $candidates[] = $wamp_root . '/bin/php/php*/extras/ssl/cacert.pem';
    $candidates[] = $wamp_root . '/apps/phpmyadmin*/vendor/composer/ca-bundle/res/cacert.pem';

    foreach ($candidates as $candidate) {
        if ($candidate === '') {
            continue;
        }

        if (strpbrk($candidate, '*?') !== false) {
            $matches = glob($candidate);
            if (!empty($matches)) {
                foreach ($matches as $match) {
                    if (is_file($match)) {
                        return $match;
                    }
                }
            }
            continue;
        }

        if (is_file($candidate)) {
            return $candidate;
        }
    }

    return '';
}

function razorpay_amount_to_paise(float $amount): int
{
    return (int) round($amount * 100);
}

function razorpay_api_request(string $method, string $path, array $payload = []): array
{
    if (!razorpay_is_configured()) {
        throw new RuntimeException('Razorpay API keys are not configured.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is required for Razorpay API calls.');
    }

    $url = 'https://api.razorpay.com/v1/' . ltrim($path, '/');
    $ch = curl_init($url);
    $headers = ['Content-Type: application/json'];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERPWD => razorpay_key_id() . ':' . razorpay_key_secret(),
        CURLOPT_TIMEOUT => 30,
    ]);

    $ca_bundle = razorpay_ca_bundle_path();
    if ($ca_bundle !== '') {
        curl_setopt($ch, CURLOPT_CAINFO, $ca_bundle);
    }

    if (!empty($payload)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw = curl_exec($ch);
    $curl_error = curl_error($ch);
    $status_code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($raw === false) {
        throw new RuntimeException('Razorpay request failed: ' . $curl_error);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Razorpay returned an invalid response.');
    }

    if ($status_code >= 400) {
        $message = $data['error']['description'] ?? $data['error']['reason'] ?? 'Razorpay API error.';
        throw new RuntimeException($message);
    }

    return $data;
}

function razorpay_create_route_order(array $payment): array
{
    $amount_paise = razorpay_amount_to_paise((float) $payment['amount']);
    if ($amount_paise < 100) {
        throw new RuntimeException('Minimum Razorpay Route amount is INR 1.00.');
    }

    $receipt = 'diag_' . (int) $payment['diagnosis_id'] . '_' . time();
    $receipt = substr($receipt, 0, 40);

    return razorpay_api_request('POST', 'orders', [
        'amount' => $amount_paise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'partial_payment' => false,
        'notes' => [
            'payment_id' => (string) $payment['payment_id'],
            'diagnosis_id' => (string) $payment['diagnosis_id'],
            'vet_id' => (string) $payment['vet_id'],
            'owner_id' => (string) $payment['owner_id'],
        ],
        'transfers' => [
            [
                'account' => $payment['razorpay_account_id'],
                'amount' => $amount_paise,
                'currency' => 'INR',
                'notes' => [
                    'diagnosis_id' => (string) $payment['diagnosis_id'],
                    'vet_id' => (string) $payment['vet_id'],
                ],
                'linked_account_notes' => ['diagnosis_id', 'vet_id'],
            ],
        ],
    ]);
}

function razorpay_create_standard_order(array $payment): array
{
    $amount_paise = razorpay_amount_to_paise((float) $payment['amount']);
    if ($amount_paise < 100) {
        throw new RuntimeException('Minimum Razorpay amount is INR 1.00.');
    }

    $receipt = 'diag_' . (int) $payment['diagnosis_id'] . '_' . time();
    $receipt = substr($receipt, 0, 40);

    return razorpay_api_request('POST', 'orders', [
        'amount' => $amount_paise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'partial_payment' => false,
        'notes' => [
            'payment_id' => (string) $payment['payment_id'],
            'diagnosis_id' => (string) $payment['diagnosis_id'],
            'vet_id' => (string) $payment['vet_id'],
            'owner_id' => (string) $payment['owner_id'],
        ],
    ]);
}

function razorpay_should_fallback_to_standard_order(Throwable $error): bool
{
    $message = strtolower(trim($error->getMessage()));
    if ($message === '') {
        return false;
    }

    $fallback_markers = [
        'this transfer is not supported',
        'transfer is not supported',
        'route is not enabled',
        'linked account',
    ];

    foreach ($fallback_markers as $marker) {
        if (str_contains($message, $marker)) {
            return true;
        }
    }

    return false;
}

function razorpay_create_checkout_order(array $payment): array
{
    try {
        return [
            'order' => razorpay_create_route_order($payment),
            'uses_route_transfer' => true,
            'warning' => '',
        ];
    } catch (Throwable $error) {
        if (!razorpay_should_fallback_to_standard_order($error)) {
            throw $error;
        }

        return [
            'order' => razorpay_create_standard_order($payment),
            'uses_route_transfer' => false,
            'warning' => 'Automatic transfer to the doctor is not available on this Razorpay account yet. Payment will be collected successfully, but settlement to the doctor must be completed manually.',
        ];
    }
}

function razorpay_verify_signature(string $order_id, string $payment_id, string $signature): bool
{
    if (!razorpay_is_configured()) {
        return false;
    }

    $generated = hash_hmac('sha256', $order_id . '|' . $payment_id, razorpay_key_secret());

    return hash_equals($generated, $signature);
}
