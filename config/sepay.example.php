<?php
// Copy to sepay.local.php. Merchant credentials and IPN Secret Key are separate values.
return [
    'merchant_id' => '',
    'merchant_secret_key' => '',
    'environment' => 'sandbox', // sandbox or production
    'ipn_secret_key' => '',
    'app_url' => 'http://localhost/Showroomcar', // Set to the public HTTPS tunnel URL while testing locally.
];
