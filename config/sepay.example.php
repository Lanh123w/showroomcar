<?php
// Copy to sepay.local.php for local use. Vercel can use the matching SEPAY_* environment variables.
return [
    'merchant_id' => '',
    'merchant_secret_key' => '',
    'environment' => 'sandbox', // sandbox or production
    'ipn_secret_key' => '',
    'bank_webhook_key' => '', // Or set SEPAY_BANK_WEBHOOK_KEY in the environment.
    'app_url' => 'http://localhost/Showroomcar', // Set to the public HTTPS tunnel URL while testing locally.
];
