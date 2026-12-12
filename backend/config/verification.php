<?php

return [
    'provider' => env('RICH_MAIL_PROVIDER', 'resend'), // resend or brevo
    'from_address' => env('MAIL_FROM_ADDRESS'),
    'resend_key' => env('RESEND_API_KEY'),
    'brevo_key' => env('BREVO_API_KEY'),
    'demo' => env('RICH_VERIFICATION_DEMO', false), // explicit local-only mode; never used with provider credentials
    'admin_alert_email' => env('RICH_ADMIN_ALERT_EMAIL'), // good fallback for unknown usernames or unverified staff addresses
    'required' => true,
];
