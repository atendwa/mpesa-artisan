<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Support\API;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Throwable;

class Password
{
    use Driver;

    /**
     * @throws Throwable
     */
    public function generate(?string $timestamp = null): string
    {
        $shortCode = default_short_code($this->useConsumerKeyPair, $this->driver);

        return base64_encode($shortCode . $this->setting('passkey') . ($timestamp ?? fetch_timestamp()));
    }
}
