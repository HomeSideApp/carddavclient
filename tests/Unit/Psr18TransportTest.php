<?php

/*
 * CardDAV client library for PHP ("PHP-CardDavClient").
 * Licensed under the MIT license. See COPYING file in the project root for details.
 */

declare(strict_types=1);

namespace MStilkerich\Tests\CardDavClient\Unit;

use GuzzleHttp\Psr7\Response;
use MStilkerich\CardDavClient\Account;
use MStilkerich\Tests\CardDavClient\TestInfrastructure;
use MStilkerich\Tests\CardDavClient\TestMessageFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class Psr18TransportTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestInfrastructure::init();
    }

    public function testInjectedClientReceivesRequestHeadersAndQuery(): void
    {
        $client = new RecordingHttpClient([new Response(200, [], 'BEGIN:VCARD')]);
        $account = (new Account('example.com', [
            'headers' => ['X-Account' => 'yes'],
            'query' => ['token' => 'a b'],
        ], '', 'https://example.com'))->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());

        $account->getClient()->getResource('/book/card.vcf');

        $this->assertCount(1, $client->requests);
        $this->assertSame('https://example.com/book/card.vcf?token=a%20b', (string) $client->requests[0]->getUri());
        $this->assertSame('yes', $client->requests[0]->getHeaderLine('X-Account'));
    }

    public function testBasicAuthenticationRespondsToChallenge(): void
    {
        $client = new RecordingHttpClient([
            new Response(401, ['WWW-Authenticate' => 'Basic realm="contacts"']),
            new Response(200, [], 'BEGIN:VCARD'),
        ]);
        $account = (new Account('example.com', ['username' => 'user', 'password' => 'secret'], '', 'https://example.com'))
            ->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());

        $account->getClient()->getResource('/book/card.vcf');

        $this->assertCount(2, $client->requests);
        $this->assertFalse($client->requests[0]->hasHeader('Authorization'));
        $this->assertSame('Basic ' . base64_encode('user:secret'), $client->requests[1]->getHeaderLine('Authorization'));
    }

    public function testRedirectDoesNotForwardBearerCredentialToAnotherOrigin(): void
    {
        $client = new RecordingHttpClient([
            new Response(302, ['Location' => 'https://other.example/card.vcf']),
            new Response(200, [], 'BEGIN:VCARD'),
        ]);
        $account = (new Account('example.com', ['bearertoken' => 'secret'], '', 'https://example.com'))
            ->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());

        $account->getClient()->getResource('/book/card.vcf');

        $this->assertSame('Bearer secret', $client->requests[0]->getHeaderLine('Authorization'));
        $this->assertFalse($client->requests[1]->hasHeader('Authorization'));
        $this->assertSame('https://other.example/card.vcf', (string) $client->requests[1]->getUri());
    }

    public function testTransportCanBeReattachedAfterSerialization(): void
    {
        $client = new RecordingHttpClient([new Response(200, [], 'BEGIN:VCARD')]);
        $account = (new Account('example.com', [], '', 'https://example.com'))
            ->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());

        $restored = Account::constructFromArray($account->jsonSerialize())
            ->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());
        $restored->getClient()->getResource('/card.vcf');

        $this->assertCount(1, $client->requests);
    }

    public function testHttpErrorIsReturnedToCardDavClient(): void
    {
        $client = new RecordingHttpClient([new Response(404)]);
        $account = (new Account('example.com', [], '', 'https://example.com'))
            ->withHttpClient($client, new TestMessageFactory(), new TestMessageFactory());

        $this->expectException(\Exception::class);
        $account->getClient()->getResource('/missing.vcf');
    }
}

final class RecordingHttpClient implements ClientInterface
{
    /** @var list<ResponseInterface> */
    private $responses;

    /** @var list<RequestInterface> */
    public $requests = [];

    /** @param list<ResponseInterface> $responses */
    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $response = array_shift($this->responses);
        if ($response === null) {
            throw new \RuntimeException('No response queued for test request');
        }

        return $response;
    }
}
