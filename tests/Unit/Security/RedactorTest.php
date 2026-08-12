<?php

declare(strict_types=1);

namespace PhpReplay\Tests\Unit\Security;

use PhpReplay\Http\RecordedRequest;
use PhpReplay\Http\RecordedResponse;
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

    public function testRedactsQueryRawPayloadAndResponseSecrets(): void
    {
        $redactor = new Redactor();
        $request = $redactor->redactRequest(new RecordedRequest(
            'POST',
            '/login',
            ['token' => 'query-secret', 'page' => '1'],
            ['content-type' => 'application/x-www-form-urlencoded'],
            'email=dev%40example.test&password=form-secret',
        ));
        $response = $redactor->redactResponse(new RecordedResponse(
            200,
            ['content-type' => 'application/json', 'set-cookie' => 'session=secret'],
            '{"access_token":"response-secret","user":{"name":"Ada"}}',
        ));

        self::assertSame('[REDACTED]', $request->query['token']);
        self::assertSame('1', $request->query['page']);
        self::assertSame('[REDACTED]', $request->body['password']);
        self::assertSame('dev@example.test', $request->body['email']);
        self::assertSame('[REDACTED]', $response->headers['set-cookie']);
        self::assertSame('[REDACTED]', $response->body['access_token']);
        self::assertSame('Ada', $response->body['user']['name']);
    }
}
