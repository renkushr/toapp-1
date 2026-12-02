<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal base URLs (same server, different hosts)
    |--------------------------------------------------------------------------
    |
    | Used for absolute links in admin notifications and emails when the
    | request Host is not the admin/agent domain.
    |
    */

    'admin_url' => rtrim(env('ADMIN_PORTAL_URL', 'https://tonkow.com'), '/'),

    'agent_url' => rtrim(env('AGENT_PORTAL_URL', 'https://agto-app.com'), '/'),

    // Agent-flow mail only (apply / interview / credentials). Separate from gs('email_from').
    'agent_email_from' => env('AGENT_EMAIL_FROM', 'agents@to-app.com'),
    'agent_email_from_name' => env('AGENT_EMAIL_FROM_NAME', 'To-App Agent'),

    'investor_url' => rtrim(env('INVESTOR_PORTAL_URL', 'https://investor.to-app.com'), '/'),

    // path = serve at /investor on current host (good for testing without DNS)
    // domain = serve only on investor subdomain host
    'investor_route_mode' => env('INVESTOR_ROUTE_MODE', 'path'),

    // When true, investors can complete checkout with the built-in "Test pay" provider (no Stripe/PayPal).
    'investor_allow_test_payments' => filter_var(env('INVESTOR_ALLOW_TEST_PAYMENTS', false), FILTER_VALIDATE_BOOL),

    // Optional shared secret for /cron?key=... (recommended in production)
    'cron_key' => env('CRON_KEY', ''),

    'investor_checkout_minutes' => (int) env('INVESTOR_CHECKOUT_MINUTES', 60),

    /*
    | Investor invitation mail driver.
    | - legacy : current PHPMailer + Admin mail_config (default for now)
    | - log    : write to log only (local / dry-run)
    | Future: ses, postmark, resend, etc. — add a class and map it below in AppServiceProvider.
    */
    'investor_mail_driver' => env('INVESTOR_MAIL_DRIVER', 'legacy'),


    'investor_stripe_key' => env('INVESTOR_STRIPE_KEY'),
    'investor_stripe_secret' => env('INVESTOR_STRIPE_SECRET'),
    'investor_stripe_webhook_secret' => env('INVESTOR_STRIPE_WEBHOOK_SECRET'),

    'investor_paypal_client_id' => env('INVESTOR_PAYPAL_CLIENT_ID'),
    'investor_paypal_secret' => env('INVESTOR_PAYPAL_SECRET'),
    'investor_paypal_mode' => env('INVESTOR_PAYPAL_MODE', 'sandbox'),

    'admin_path' => trim(env('ADMIN_PORTAL_PATH', 'adto-app'), '/'),

    'support_email' => env('TOAPP_SUPPORT_EMAIL', 'tonkowtek@to-app.com'),

    'social' => [
        'facebook' => 'https://www.facebook.com/profile.php?id=61573036076867',
        'instagram' => 'https://www.instagram.com/toapp_official',
        'tiktok' => 'https://www.tiktok.com/@toapp_official',
        'threads' => 'https://www.threads.com/@toapp_official',
        'x' => 'https://x.com/toapp_official',
    ],

];
