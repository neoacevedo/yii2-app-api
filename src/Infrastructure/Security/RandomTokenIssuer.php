<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Port\TokenIssuer;

/**
 * Infrastructure implementation of the TokenIssuer port.
 *
 * Opaque random tokens. In production this could be a signed JWT or a token
 * persisted in its own store, without touching the use cases.
 */
final class RandomTokenIssuer implements TokenIssuer
{
    public function issue(): string
    {
        return bin2hex(random_bytes(32));
    }
}
