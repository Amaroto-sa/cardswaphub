<?php
/**
 * Quick test to verify Paystack keys are configured correctly
 */

require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json');

$result = [
    'secret_key_defined' => defined('PAYSTACK_SECRET_KEY'),
    'public_key_defined' => defined('PAYSTACK_PUBLIC_KEY'),
    'secret_key_value' => defined('PAYSTACK_SECRET_KEY') ? PAYSTACK_SECRET_KEY : 'NOT DEFINED',
    'public_key_value' => defined('PAYSTACK_PUBLIC_KEY') ? PAYSTACK_PUBLIC_KEY : 'NOT DEFINED',
    'secret_key_starts_with_sk' => defined('PAYSTACK_SECRET_KEY') && strpos(PAYSTACK_SECRET_KEY, 'sk_') === 0,
    'public_key_starts_with_pk' => defined('PAYSTACK_PUBLIC_KEY') && strpos(PAYSTACK_PUBLIC_KEY, 'pk_') === 0,
    'secret_key_length' => defined('PAYSTACK_SECRET_KEY') ? strlen(PAYSTACK_SECRET_KEY) : 0,
    'public_key_length' => defined('PAYSTACK_PUBLIC_KEY') ? strlen(PAYSTACK_PUBLIC_KEY) : 0,
];

echo json_encode($result, JSON_PRETTY_PRINT);

