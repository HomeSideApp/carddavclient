<?php

/*
 * CardDAV client library for PHP ("PHP-CardDavClient").
 * Licensed under the MIT license. See COPYING file in the project root for details.
 */

declare(strict_types=1);

namespace MStilkerich\CardDavClient\Services;

/**
 * Selects which fallback discovery mechanisms may be attempted.
 * The initially supplied discovery URI is always tried first.
 *
 * @package Public\Services
 */
final class DiscoveryOptions
{
    /** @var bool */
    public $useDnsSrv;

    /** @var bool */
    public $useDnsTxt;

    /** @var bool */
    public $useWellKnown;

    /** @var bool */
    public $useKnownServers;

    public function __construct(
        bool $useDnsSrv = true,
        bool $useDnsTxt = true,
        bool $useWellKnown = true,
        bool $useKnownServers = true
    ) {
        $this->useDnsSrv = $useDnsSrv;
        $this->useDnsTxt = $useDnsTxt;
        $this->useWellKnown = $useWellKnown;
        $this->useKnownServers = $useKnownServers;
    }
}
