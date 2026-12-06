<?php

return [
    'rate_limits' => [
        'login' => ['max_attempts' => (int) env('RATE_LIMIT_LOGIN', 5), 'decay_seconds' => 60],
        'registration' => ['max_attempts' => (int) env('RATE_LIMIT_REGISTRATION', 3), 'decay_seconds' => 3600],
        'checkout' => ['max_attempts' => (int) env('RATE_LIMIT_CHECKOUT', 5), 'decay_seconds' => 60],
        'checkout_quote' => ['max_attempts' => (int) env('RATE_LIMIT_CHECKOUT_QUOTE', 20), 'decay_seconds' => 60],
        'payment_proof' => ['max_attempts' => (int) env('RATE_LIMIT_PAYMENT_PROOF', 5), 'decay_seconds' => 900],
        'reports' => ['max_attempts' => (int) env('RATE_LIMIT_REPORTS', 10), 'decay_seconds' => 60],
        'admin_mutation' => ['max_attempts' => (int) env('RATE_LIMIT_ADMIN_MUTATION', 20), 'decay_seconds' => 60],
        'business_mutation' => ['max_attempts' => (int) env('RATE_LIMIT_BUSINESS_MUTATION', 30), 'decay_seconds' => 60],
        'password_reset' => ['max_attempts' => (int) env('RATE_LIMIT_PASSWORD_RESET', 3), 'decay_seconds' => 900],
    ],
];