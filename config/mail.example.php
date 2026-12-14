<?php
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls', // tls (STARTTLS) or ssl (implicit TLS)
    'username' => '',
    'password' => '', // Gmail App Password, not your Google account password
    'from_email' => '', // Usually the same Gmail address as username
    'from_name' => 'Showroom XE',
    'timeout' => 15,
];
