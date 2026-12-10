<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Application port: produces opaque tokens (access tokens, auth keys).
 *
 * The use case decides *when* a token is needed; the infrastructure adapter
 * decides *how* it is generated.
 */
interface TokenIssuer
{
    public function issue(): string;
}
