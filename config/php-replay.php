<?php

declare(strict_types=1);

return [
    'enabled' => getenv('PHP_REPLAY_RECORD') === '1',
    'storage' => '.replay',
    'redact_headers' => ['authorization', 'cookie', 'proxy-authorization', 'x-api-key'],
    'redact_fields' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'api_key',
    ],
];
