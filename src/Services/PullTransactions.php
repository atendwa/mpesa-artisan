<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\Asks;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Throwable;

class PullTransactions
{
    use Asks;
    use CallbackUrl;
    use ShortCode;

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function register(string $phoneNumber): Collection
    {
        $this->loadDriver();
        $this->defaultShortCode();
        $this->defaultCallbackUrl();

        return $this->ask('pull_register', [
            'ShortCode' => $this->shortCode,
            'RequestType' => 'Pull',
            'NominatedNumber' => $phoneNumber,
            'CallBackURL' => $this->callbackUrl,
        ]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function between(DateTimeInterface $start, DateTimeInterface $end, int $offset = 0): Collection
    {
        $this->loadDriver();
        $this->defaultShortCode();

        return $this->ask('pull_query', [
            'ShortCode' => $this->shortCode,
            'StartDate' => $start->format('Y-m-d H:i:s'),
            'EndDate' => $end->format('Y-m-d H:i:s'),
            'OffSetValue' => (string) $offset,
        ]);
    }
}
