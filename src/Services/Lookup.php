<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\Asks;
use Atendwa\MpesaArtisan\Concerns\Utilities\IdentifierType;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

class Lookup
{
    use Asks;
    use IdentifierType;
    use ShortCode;

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function business(string $identifier): Collection
    {
        return $this->ask('lookup_business', ['IdentifierType' => $this->identifierType, 'Identifier' => $identifier]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function customer(string $phoneNumber): Collection
    {
        $this->loadDriver();
        $this->defaultShortCode();

        return $this->ask('lookup_customer', [
            'header' => ['requestID' => Str::uuid()->toString(), 'timestamp' => (string) now()->getTimestamp()],
            'body' => ['msisdn' => $phoneNumber, 'shortcode' => $this->shortCode],
        ]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function idNumber(string $phoneNumber, string $idNumber, string $idType = '01'): Collection
    {
        $this->loadDriver();
        $this->defaultShortCode();

        return $this->ask('lookup_id', [
            'requestRefID' => Str::uuid()->toString(),
            'shortCode' => $this->shortCode,
            'msisdn' => $phoneNumber,
            'idType' => $idType,
            'idNumber' => $idNumber,
        ]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function simSwap(string $phoneNumber): Collection
    {
        return $this->ask('lookup_sim_swap', ['customerNumber' => $phoneNumber]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function registrationDate(string $phoneNumber): Collection
    {
        return $this->ask('lookup_registration', ['customerNumber' => $phoneNumber]);
    }
}
