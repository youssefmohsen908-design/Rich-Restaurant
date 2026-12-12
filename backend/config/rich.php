<?php

return [
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
    'trust_forwarded_for' => env('TRUST_FORWARDED_FOR', false),
    'currency' => 'AED',

    // Countries a customer can choose on the profile page. Prices are stored in AED (the restaurant's settlement
    // currency); the storefront shows them converted to the chosen country's currency. Rates are APPROXIMATE
    // (units of that currency per 1 AED) and must be updated by the restaurant. Payments are always charged in AED.
    'countries' => [
        'AE' => ['name_ar' => 'الإمارات', 'name_en' => 'United Arab Emirates', 'currency' => 'AED', 'label_ar' => 'د.إ', 'decimals' => 2, 'rate' => 1],
        'EG' => ['name_ar' => 'مصر', 'name_en' => 'Egypt', 'currency' => 'EGP', 'label_ar' => 'ج.م', 'decimals' => 2, 'rate' => 13.6],
        'SA' => ['name_ar' => 'السعودية', 'name_en' => 'Saudi Arabia', 'currency' => 'SAR', 'label_ar' => 'ر.س', 'decimals' => 2, 'rate' => 1.02],
        'QA' => ['name_ar' => 'قطر', 'name_en' => 'Qatar', 'currency' => 'QAR', 'label_ar' => 'ر.ق', 'decimals' => 2, 'rate' => 0.99],
        'OM' => ['name_ar' => 'عُمان', 'name_en' => 'Oman', 'currency' => 'OMR', 'label_ar' => 'ر.ع', 'decimals' => 3, 'rate' => 0.105],
        'BH' => ['name_ar' => 'البحرين', 'name_en' => 'Bahrain', 'currency' => 'BHD', 'label_ar' => 'د.ب', 'decimals' => 3, 'rate' => 0.102],
        'GB' => ['name_ar' => 'بريطانيا', 'name_en' => 'United Kingdom', 'currency' => 'GBP', 'label_ar' => '£', 'decimals' => 2, 'rate' => 0.20],
        'US' => ['name_ar' => 'أمريكا', 'name_en' => 'United States', 'currency' => 'USD', 'label_ar' => '$', 'decimals' => 2, 'rate' => 0.272],
        'CA' => ['name_ar' => 'كندا', 'name_en' => 'Canada', 'currency' => 'CAD', 'label_ar' => 'CA$', 'decimals' => 2, 'rate' => 0.37],
        'AU' => ['name_ar' => 'أستراليا', 'name_en' => 'Australia', 'currency' => 'AUD', 'label_ar' => 'A$', 'decimals' => 2, 'rate' => 0.41],
        'EU' => ['name_ar' => 'دول أوروبا', 'name_en' => 'Europe (euro countries)', 'currency' => 'EUR', 'label_ar' => '€', 'decimals' => 2, 'rate' => 0.235],
    ],
    'default_country' => 'AE',

    // The admin panel shows every amount in USD. Stored prices and payments stay in AED; this is the conversion rate
    // (AED per 1 USD, the official peg). Admin price input is entered in USD and converted back to AED when saved.
    'admin_currency' => ['code' => 'USD', 'aed_per_usd' => 3.6725],
    'payment_methods' => ['cod', 'iban', 'instapay', 'wallet', 'paypal', 'card'],

    // PayPal has no integration, so it can never be enabled from the admin panel.
    // ("card" is Paymob: it is blocked automatically by PaymentMethod::blockedCodes() until the PAYMOB_* keys are set.)
    'disabled_payment_methods' => ['paypal'],

    // `db:seed` never hides sections it does not know (the restaurant adds its own in the admin panel). Set RICH_SEED_RETIRE_UNLISTED=true
    // for ONE seeding run to hide the old shop sections that are not on the new menu (hidden, never deleted).
    'seed_retire_unlisted' => (bool) env('RICH_SEED_RETIRE_UNLISTED', false),

    // Methods that need a transfer receipt before the order can be placed.
    'receipt_required_methods' => ['iban', 'instapay', 'wallet'],

    // Shown on /contact and by the assistant only when set (never invented).
    'contact' => [
        'phone' => env('RICH_PHONE'),
        'whatsapp' => env('RICH_WHATSAPP'),
        'email' => env('RICH_EMAIL'),
        'address' => env('RICH_ADDRESS'),
    ],

    // Delivery: fee in AED (0 = free), optional free-delivery threshold, areas/hours shown to customers.
    'delivery' => [
        'fee' => (float) env('RICH_DELIVERY_FEE', 0),
        'free_over' => env('RICH_FREE_DELIVERY_OVER') !== null && env('RICH_FREE_DELIVERY_OVER') !== '' ? (float) env('RICH_FREE_DELIVERY_OVER') : null,
        'areas' => env('RICH_DELIVERY_AREAS'),
    ],
    'opening_hours' => env('RICH_OPENING_HOURS'),

    // Anti-bot check on public forms (honeypot + timing). Disabled in phpunit.xml.
    'human_check' => (bool) env('RICH_HUMAN_CHECK', true),

    // Optional allow-list for /admin (comma separated IPs or CIDR ranges, e.g. "203.0.113.5,10.0.0.0/24"). Empty = any IP.
    'admin_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('RICH_ADMIN_IPS', ''))))),

    // ---- Request limits (full explanation: docs/RATE-LIMITING.md) ------------------------------------------------
    // Several real people often share one public IP (mobile-carrier NAT, offices, cafes, a CDN/proxy that was not set up),
    // so the site never counts "one IP = one person". Instead:
    //   * a signed-in customer is counted per ACCOUNT,
    //   * a guest is counted per VISITOR (IP + browser + language),
    //   * all guests behind one IP share only a very high ceiling (real flood control belongs at the CDN / nginx).
    'global_rate_limit' => (int) env('RICH_RATE_LIMIT', 600),        // requests/min for one guest browser
    'user_rate_limit' => (int) env('RICH_RATE_LIMIT_USER', 1200),    // requests/min for one signed-in account
    'ip_rate_limit' => (int) env('RICH_RATE_LIMIT_IP', 6000),        // requests/min for ALL guests behind one IP (0 = off)
    'login_ip_rate_limit' => (int) env('RICH_LOGIN_IP_LIMIT', 60),   // login attempts/min per IP (the per-account limit stays 5/min)
    'register_ip_rate_limit' => (int) env('RICH_REGISTER_IP_LIMIT', 20),
    'assistant_rate_limit' => (int) env('RICH_ASSISTANT_LIMIT', 30), // chat messages/min per signed-in user or guest browser
    // IPs / CIDR ranges that are never limited by the app (monitoring, your office, the load-test machine). Also add them to
    // docker/rate-limit-allowlist.conf for nginx.
    'rate_limit_allow_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('RICH_RATE_LIMIT_ALLOW_IPS', ''))))),

    // Where uploads live. Single server: public / private (Docker volumes).
    // Several servers: s3-public / s3-private (object storage) + MEDIA_CDN_URL. See docs/STORAGE.md.
    'media_disk' => env('MEDIA_DISK', 'public'),
    'receipts_disk' => env('RECEIPTS_DISK', 'private'),

    // Home-page banners: time each slide stays on screen (milliseconds). The three banners change every 2 seconds by default.
    'banner_interval_ms' => max(1000, (int) env('RICH_BANNER_INTERVAL_MS', 2000)),

    'assistant_prompt' => resource_path('ai-prompts/rich-assistant.txt'),

    // Order state machine: current status => statuses it may move to.
    'order_transitions' => [
        'pending' => ['accepted', 'rejected', 'cancelled'],
        'accepted' => ['preparing', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['completed', 'cancelled'],
        'completed' => [],
        'rejected' => [],
        'cancelled' => [],
    ],

    // Roles that may enter the admin area. Each route still checks a permission.
    'staff_roles' => ['staff', 'manager', 'admin'],

    'roles' => [
        'admin' => ['*'],
        'manager' => ['orders.view', 'orders.update', 'receipts.view', 'payments.verify', 'products.manage', 'categories.manage', 'banners.manage', 'complaints.manage', 'activity.view'],
        'staff' => ['orders.view', 'orders.update', 'receipts.view', 'products.manage', 'complaints.manage'],
        'customer' => [],
        // Admin-only (via '*'): payments.settings
    ],
];
