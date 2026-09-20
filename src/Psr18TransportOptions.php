<?php

/*
 * CardDAV client library for PHP ("PHP-CardDavClient").
 * Licensed under the MIT license. See COPYING file in the project root for details.
 */

declare(strict_types=1);

namespace MStilkerich\CardDavClient;

/** @package Public\Infrastructure */
final class Psr18TransportOptions
{
    /** @var int */
    private $maxRedirects;

    public function __construct(int $maxRedirects = 5)
    {
        if ($maxRedirects < 1 || $maxRedirects > 20) {
            throw new \InvalidArgumentException('maxRedirects must be between 1 and 20');
        }

        $this->maxRedirects = $maxRedirects;
    }

    public function maxRedirects(): int
    {
        return $this->maxRedirects;
    }
}
