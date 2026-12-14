<?php
// Copy to sepay.local.php. Merchant credentials and IPN Secret Key are separate values.
return [
    'merchant_id' => '',
    'merchant_secret_key' => '',
    'environment' => 'sandbox', // sandbox or production
    'ipn_secret_key' => '',
    'bank_webhook_key' => '', // Or set SEPAY_BANK_WEBHOOK_KEY in the environment.
    'app_url' => 'http://localhost/Showroomcar', // Set to the public HTTPS tunnel URL while testing locally.
];
