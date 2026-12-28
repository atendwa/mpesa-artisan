<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Core;

use Atendwa\MpesaArtisan\Core\DarajaClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Throwable;

trait Asks
{
    use Driver;

    /**
     * @param  array<string, mixed>|list<array<string, mixed>>  $payload
     *
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    protected function ask(string $endpoint, array $payload, string $path = ''): Collection
    {
        $this->loadDriver();

        return (new DarajaClient)->driver($this->driverKey)
            ->useConsumerKeyPair($this->useConsumerKeyPair)
            ->endpoint(force_string(config("mpesa.endpoints.{$endpoint}")) . $path)
            ->payload($payload)
            ->initiate();
    }
}
