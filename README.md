# php-replay

> Record real requests. Refactor your PHP. Replay with confidence.

`php-replay` is a lightweight golden-master testing tool for PHP applications. It records real HTTP requests and responses, replays those requests after a code change, and reports behavior that changed.

It is designed for legacy applications with little or no automated test coverage. It gives you a practical safety net before a refactor; it does not replace PHPUnit, Pest, Behat, or focused integration tests.

## Why php-replay?

You inherited an application that works in production but has almost no tests. Before changing it, you need answers to two simple questions:

1. What does the application return today?
2. Does it return the same thing after the refactor?

`php-replay` captures the current behavior as readable JSON recordings and compares it with fresh HTTP responses later.

```text
real application traffic
        ↓
readable JSON recordings
        ↓
      refactor
        ↓
HTTP replay + normalized comparison
        ↓
PASS / FAIL with structured differences
```

## Features

- GET, HEAD, POST, PUT, PATCH, and DELETE request support
- JSON and form request bodies
- JSON, HTML, and plain-text responses
- HTTP status and selected response-header comparison
- content-aware response normalization
- ignored JSON fields with simple wildcard paths
- safe secret redaction defaults
- human-readable local JSON storage
- Symfony recording subscriber
- Laravel recording middleware with package auto-discovery
- CI-compatible exit codes
- no database, Redis, Docker, SaaS, account, or telemetry

## Requirements

- PHP 8.2 or newer
- Composer
- an application reachable over HTTP during replay
- Symfony 7.2+ when using the Symfony connector
- Laravel 11 or 12 when using the Laravel connector

## Installation

Install the package as a development dependency:

```bash
composer require --dev teox40/php-replay
```

Composer exposes the CLI as:

```bash
vendor/bin/php-replay
```

## Quick start

The workflow has two distinct phases.

### 1. Record the current behavior

Start the application with recording enabled:

```bash
PHP_REPLAY_RECORD=1 php -S 127.0.0.1:8000 -t public
```

Use the application normally or call representative endpoints. Each completed request creates a recording in `.replay/`.

Framework applications should use one of the connectors documented below. A custom application can use the programmatic recorder API.

### 2. Replay after a change

Restart the application without recording, make sure it is available at the configured base URL, and run:

```bash
vendor/bin/php-replay run
```

By default, only `GET` and `HEAD` recordings are replayed. State-changing requests require explicit permission:

```bash
vendor/bin/php-replay run --allow-unsafe
```

Example output:

```text
PASS get-home
PASS get-products
FAIL get-products-15
  - status (status_changed): expected 200, got 404
  - product.price (json_value_changed): expected 299, got 349

2 passed, 1 failed.
```

## Symfony connector

The Symfony connector listens to `kernel.response`, converts the final main request and response into php-replay domain objects, redacts sensitive request and response data, and writes the recording.

Register the connector in `config/services.yaml`:

```yaml
services:
    PhpReplay\Storage\JsonFileStorage:
        arguments:
            $directory: '%kernel.project_dir%/.replay'

    PhpReplay\Recording\Recorder:
        arguments:
            $storage: '@PhpReplay\Storage\JsonFileStorage'

    PhpReplay\Integration\Symfony\ReplaySubscriber:
        tags: ['kernel.event_subscriber']
```

Start the application with recording enabled:

```bash
PHP_REPLAY_RECORD=1 symfony server:start
```

Alternatively, use the standard Symfony CLI command for your environment while setting the same variable.

The subscriber:

- records only the main request, never Symfony sub-requests;
- runs late in `kernel.response` so normal response listeners run first;
- records nothing unless `PHP_REPLAY_RECORD=1`;
- skips streamed and binary responses whose body cannot be captured safely;
- never changes the application response.

## Laravel connector

Laravel package discovery automatically registers `PhpReplayServiceProvider`. When recording is enabled, the provider adds `ReplayMiddleware` to the global HTTP middleware stack.

Start Laravel with:

```bash
PHP_REPLAY_RECORD=1 php artisan serve
```

Exercise the routes you want to preserve. Recordings appear in `<project>/.replay/`.

The default setup requires no manual middleware registration. To publish the Laravel-specific configuration:

```bash
php artisan vendor:publish --tag=php-replay-config
```

This creates `config/php-replay.php`:

```php
<?php

return [
    'enabled' => getenv('PHP_REPLAY_RECORD') === '1',
    'storage' => '.replay',
    'redact_headers' => [
        'authorization',
        'cookie',
        'proxy-authorization',
        'x-api-key',
    ],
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
```

If Laravel configuration is cached, rebuild the cache after changing the recording flag or configuration:

```bash
php artisan config:clear
```

## Custom PHP integration

The recorder API is framework-agnostic. Call it after your application has produced a response:

```php
<?php

use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
use PhpReplay\Recording\Recorder;
use PhpReplay\Storage\JsonFileStorage;

$recorder = new Recorder(new JsonFileStorage(__DIR__.'/.replay'));

if (getenv('PHP_REPLAY_RECORD') === '1') {
    $recorder->record(
        new RecordedRequest(
            method: 'POST',
            uri: '/api/orders',
            query: [],
            headers: ['content-type' => 'application/json'],
            body: ['product_id' => 15, 'quantity' => 2],
        ),
        new RecordedResponse(
            status: 201,
            headers: ['content-type' => 'application/json'],
            body: ['success' => true, 'order_id' => 482],
        ),
    );
}
```

Request URIs must be relative application paths such as `/products/15`. Absolute, protocol-relative, malformed, and fragment-containing URIs are rejected.

## Recording format

Recordings are versioned, readable JSON files:

```json
{
    "version": 1,
    "name": "post-api-orders",
    "recorded_at": "2026-08-12T19:30:00+02:00",
    "request": {
        "method": "POST",
        "uri": "/api/orders",
        "query": {},
        "headers": {
            "content-type": "application/json",
            "authorization": "[REDACTED]"
        },
        "body": {
            "product_id": 15,
            "quantity": 2
        }
    },
    "response": {
        "status": 201,
        "headers": {
            "content-type": "application/json"
        },
        "body": {
            "success": true,
            "order_id": 482
        }
    }
}
```

Files are named sequentially and are never silently overwritten:

```text
.replay/
├── 001-get-home.json
├── 002-get-products.json
└── 003-post-api-orders.json
```

Recordings may be committed to Git when they contain suitable deterministic test data. Review them before committing, just as you would review fixtures or snapshots.

## CLI configuration

Create an optional `php-replay.php` in the project root, next to `composer.json`:

```php
<?php

return [
    'base_url' => 'http://127.0.0.1:8000',
    'storage' => '.replay',
    'methods' => ['GET', 'HEAD'],
    'ignore_headers' => [
        'date',
        'set-cookie',
        'server-timing',
        'x-request-id',
    ],
    'redact_headers' => [
        'authorization',
        'cookie',
        'proxy-authorization',
        'x-api-key',
    ],
    'redact_fields' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'api_key',
    ],
    'ignore_json' => [
        '*.created_at',
        '*.updated_at',
    ],
];
```

Use another configuration file with:

```bash
vendor/bin/php-replay run --config=path/to/php-replay.php
```

Important: the root `php-replay.php` configures the replay CLI. Laravel's published `config/php-replay.php` configures recording inside Laravel. They are separate files with separate responsibilities.

## Dynamic JSON values

Responses often contain timestamps, generated IDs, tokens, or request identifiers that legitimately change. Configure them under `ignore_json`.

Supported path syntax is deliberately small:

```text
id
user.id
data.*.id
*.created_at
meta.request_id
```

Examples:

```php
'ignore_json' => [
    'data.*.id',
    'data.*.created_at',
    'meta.request_id',
],
```

Wildcard `*` matches one path segment. It is not a recursive wildcard or a general JSONPath query language.

## Comparison behavior

Responses are normalized before comparison. Raw HTTP payloads are never compared blindly.

### JSON

- JSON strings are decoded before comparison.
- Ignored paths are removed.
- Object keys are recursively sorted.
- List order is preserved.
- Added, missing, and changed values produce separate differences.

These objects are equal:

```json
{"name":"John","id":15}
```

```json
{"id":15,"name":"John"}
```

These lists are not equal because order is significant:

```json
[1, 2, 3]
```

```json
[3, 2, 1]
```

### HTML

HTML normalization standardizes line endings, trims the document, and removes whitespace between tags. It does not render a browser, execute JavaScript, or perform visual comparison.

### Plain text

Text normalization standardizes line endings, removes trailing whitespace, and tolerates an optional final newline.

### HTTP headers

Header names are case-insensitive. By default:

- a missing expected header fails;
- a changed expected header fails;
- an additional response header passes;
- an ignored header passes.

Dynamic headers such as `date`, `set-cookie`, `server-timing`, and `x-request-id` are ignored by default.

## Security model

php-replay treats recording files as data, never executable code.

Default redacted request headers:

```text
Authorization
Cookie
Proxy-Authorization
X-Api-Key
```

Default redacted request query, request-body, and response-body fields:

```text
password
password_confirmation
token
access_token
refresh_token
secret
api_key
```

Redaction is case-insensitive and recursively applies to nested array fields. JSON and URL-encoded payloads are decoded before redaction. Response `Set-Cookie` headers are always redacted. Redacted response values act as comparison wildcards, so fresh secret values do not cause false failures.

Additional protections include:

- strict recording JSON validation;
- version validation before deserialization;
- safe filename slugging;
- exclusive file creation without automatic overwrite;
- `0700` recording-directory and `0600` recording-file permissions;
- rejection of absolute request URLs;
- replay destinations derived only from trusted local configuration;
- redirects disabled during replay to prevent destination-host escape;
- removal of `Host`, hop-by-hop, stale content-length, and redacted credential headers before replay;
- symbolic-link recording files skipped during loading.

Safe defaults reduce accidental disclosure but cannot recognize every application-specific secret. Add your own header and field names, and inspect recordings before sharing or committing them.

## Stateful and authenticated requests

Replaying a request can execute real application behavior.

GET and HEAD are the only replay methods enabled by default. To replay POST, PUT, PATCH, or DELETE, use `--allow-unsafe` only against an isolated and deterministic environment:

```bash
vendor/bin/php-replay run --allow-unsafe
```

You are responsible for database fixtures, transaction rollback, idempotency, and external side effects. Do not point unsafe replays at production.

Authentication material is redacted by default, so authenticated replays may require a dedicated test environment or manually supplied test authentication. Automatic session recreation and token refresh are not included.

## Exit codes

The CLI is suitable for scripts and CI:

| Code | Meaning |
| ---: | --- |
| `0` | All executed recordings passed, no recordings were found, or only unsafe recordings were explicitly skipped |
| `1` | One or more responses changed |
| `2` | Configuration, storage, HTTP, or runtime error |

Example:

```bash
vendor/bin/php-replay run
exit_code=$?

if [ "$exit_code" -ne 0 ]; then
    exit "$exit_code"
fi
```

## CI example

The application must be running before replay starts. A minimal GitHub Actions job can look like this:

```yaml
name: Replay tests

on:
    pull_request:

jobs:
    replay:
        runs-on: ubuntu-latest

        steps:
            - uses: actions/checkout@v4

            - uses: shivammathur/setup-php@v2
              with:
                  php-version: '8.3'

            - run: composer install --no-interaction --prefer-dist

            - run: php -S 127.0.0.1:8000 -t public > /tmp/php-replay-server.log 2>&1 &

            - run: vendor/bin/php-replay run
```

Use your application's normal database and fixture setup before starting the server.

## CLI reference

Show the recording instructions:

```bash
vendor/bin/php-replay record
```

Replay safe methods:

```bash
vendor/bin/php-replay run
```

Replay all configured recordings, including state-changing methods:

```bash
vendor/bin/php-replay run --allow-unsafe
```

Use a custom CLI configuration:

```bash
vendor/bin/php-replay run --config=tests/php-replay.php
```

## Troubleshooting

### No recordings are created

- Confirm the application process received `PHP_REPLAY_RECORD=1`.
- Confirm the Symfony subscriber is registered or Laravel package discovery is enabled.
- Clear Laravel's configuration cache after changing environment configuration.
- Confirm the PHP process can create and write to `.replay/`.
- Streamed and binary responses are intentionally skipped.

### `No recordings found`

- Run the CLI from the project directory containing `.replay/`.
- Check the `storage` path in the root `php-replay.php`.
- If using `--config`, relative storage paths are resolved from the current project working directory.

### Every request fails to connect

- Start the application before running replay.
- Verify `base_url` in the root `php-replay.php`.
- Do not include endpoint paths in individual recording hosts; recordings contain relative paths only.

### JSON responses fail because IDs or timestamps changed

Add precise paths to `ignore_json`. Prefer ignoring the smallest dynamic field rather than an entire response object.

### POST recordings are not replayed

This is expected. The summary reports these recordings as skipped. Use `--allow-unsafe` deliberately, or add only safe methods to the normal workflow.

## Limitations

- No database snapshots or automatic rollback
- No browser automation, JavaScript execution, or screenshot comparison
- No automatic authentication or session recreation
- No external-service mocking
- No WebSocket support
- No DOM-aware HTML comparison yet
- No guarantee that state-changing requests are repeatable
- No replacement for focused automated tests

## Development

Install dependencies and run the complete test suite:

```bash
composer install
vendor/bin/phpunit
```

Validate the package metadata:

```bash
composer validate --strict
```

The core targets PHP 8.2+. Framework packages are development-only dependencies used to test the optional connectors; consumers do not receive Laravel or Symfony merely by installing php-replay.

## Roadmap

Possible future improvements include:

- named recording suites
- baseline update commands
- DOM-aware HTML comparison
- richer value matchers such as UUID, datetime, integer, and regex
- authentication hooks
- deterministic variable substitution
- framework-specific installation recipes

The project intentionally avoids cloud synchronization, accounts, telemetry, and mandatory infrastructure.

## License

php-replay is open-source software released under the [MIT License](LICENSE).

Copyright © 2026 [TeoX40](https://github.com/TeoX40).
