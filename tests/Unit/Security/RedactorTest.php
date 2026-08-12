<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Security;

use PhpReplay\Http\RecordedRequest;
use PhpReplay\Security\Redactor;
use PHPUnit\Framework\TestCase;

final class RedactorTest extends TestCase
{
    public function testRedactsDefaultHeadersCaseInsensitivelyAndNestedFields(): void
    {
        $request = new RecordedRequest(
            'POST',
            '/login',
            [],
            ['AUTHORIZATION' => 'Bearer secret', 'Accept' => 'application/json', 'Cookie' => ['a=b']],
            ['user' => ['Password' => 'secret'], 'items' => [['token' => 'abc']], 'safe' => 'yes'],
        );

        $redacted = (new Redactor())->redactRequest($request);

        self::assertSame('[REDACTED]', $redacted->headers['AUTHORIZATION']);
        self::assertSame('[REDACTED]', $redacted->headers['Cookie']);
        self::assertSame('application/json', $redacted->headers['Accept']);
        self::assertSame('[REDACTED]', $redacted->body['user']['Password']);
        self::assertSame('[REDACTED]', $redacted->body['items'][0]['token']);
        self::assertSame('yes', $redacted->body['safe']);
    }
}
