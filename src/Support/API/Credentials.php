<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Support\API;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Throwable;

class Credentials
{
    use Driver;

    /**
     * @return array{string, string}
     *
     * @throws Throwable
     */
    public function generate(): array
    {
        $pair = $this->useConsumerKeyPair ? 'consumer' : 'payment';

        return [$this->setting("key_pairs.{$pair}.key"), $this->setting("key_pairs.{$pair}.secret")];
    }
}
