<?php

/*
 * CardDAV client library for PHP ("PHP-CardDavClient").
 * Licensed under the MIT license. See COPYING file in the project root for details.
 */

declare(strict_types=1);

namespace MStilkerich\Tests\CardDavClient\Unit;

use GuzzleHttp\Psr7\Response;
use MStilkerich\CardDavClient\Account;
use MStilkerich\CardDavClient\Services\Discovery;
use MStilkerich\CardDavClient\Services\DiscoveryOptions;
use MStilkerich\Tests\CardDavClient\RecordingHttpClient;
use MStilkerich\Tests\CardDavClient\TestInfrastructure;
use MStilkerich\Tests\CardDavClient\TestMessageFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class DiscoveryOptionsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestInfrastructure::init();
    }

    public function testFallbackDiscoveryCanSkipDnsWellKnownAndKnownServers(): void
    {
        $client = new RecordingHttpClient(array_fill(0, 10, new Response(404)));
        $factory = new TestMessageFactory();
        $account = (new Account('http://gmail.com', []))->withHttpClient($client, $factory, $factory);

        try {
            (new Discovery())->discoverAddressbooks($account, new DiscoveryOptions(false, false, false, false));
            $this->fail('Discovery should fail when the fake server has no addressbooks');
        } catch (\Exception $exception) {
            $this->assertSame('Could not determine the addressbook home', $exception->getMessage());
        }

        $this->assertCount(3, $client->requests);
        foreach ($client->requests as $request) {
            $this->assertSame('gmail.com', $request->getUri()->getHost());
            $this->assertNotSame('/.well-known/carddav', $request->getUri()->getPath());
        }
    }

    public function testWellKnownCanBeEnabledWithoutOtherFallbacks(): void
    {
        $client = new RecordingHttpClient(array_fill(0, 10, new Response(404)));
        $factory = new TestMessageFactory();
        $account = (new Account('http://example.test', []))->withHttpClient($client, $factory, $factory);

        try {
            (new Discovery())->discoverAddressbooks($account, new DiscoveryOptions(false, false, true, false));
            $this->fail('Discovery should fail when the fake server has no addressbooks');
        } catch (\Exception $exception) {
            $this->assertSame('Could not determine the addressbook home', $exception->getMessage());
        }

        $this->assertCount(4, $client->requests);
        $this->assertSame('/.well-known/carddav', $client->requests[1]->getUri()->getPath());
    }

    public function testKnownServerCanBeEnabledWithoutOtherFallbacks(): void
    {
        $client = new RecordingHttpClient(array_fill(0, 10, new Response(404)));
        $factory = new TestMessageFactory();
        $account = (new Account('http://gmail.com', []))->withHttpClient($client, $factory, $factory);

        try {
            (new Discovery())->discoverAddressbooks($account, new DiscoveryOptions(false, false, false, true));
            $this->fail('Discovery should fail when the fake server has no addressbooks');
        } catch (\Exception $exception) {
            $this->assertSame('Could not determine the addressbook home', $exception->getMessage());
        }

        $hosts = array_map(static function (RequestInterface $request): string {
            return $request->getUri()->getHost();
        }, $client->requests);
        $this->assertContains('www.googleapis.com', $hosts);
        $this->assertNotContains('/.well-known/carddav', array_map(static function (RequestInterface $request): string {
            return $request->getUri()->getPath();
        }, $client->requests));
    }
}
