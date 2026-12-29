<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\Asks;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

class PullTransactions
{
    use Asks;
    use CallbackUrl;
    use ShortCode;

    private const string NOTHING_FOUND = '1001';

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
            'NominatedNumber' => sanitise_phone_number($phoneNumber),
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
            'StartDate' => $this->kenyan($start),
            'EndDate' => $this->kenyan($end),
            'OffSetValue' => (string) $offset,
        ]);
    }

    /**
     * Every payment in the period, from all pages. It throws when a page fails, so that a part is never taken for the whole.
     *
     * @return Collection<string, array<string, mixed>>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function all(DateTimeInterface $start, DateTimeInterface $end): Collection
    {
        /** @var Collection<string, array<string, mixed>> $payments */
        $payments = collect();
        $countsRows = false;
        $offset = 0;

        while (true) {
            $page = $this->page($start, $end, $offset);
            $new = $page->diffKeys($payments);

            if ($new->isEmpty()) {
                return $payments;
            }

            // The offset counts pages in the sandbox, but rows in the documentation. An overlap tells which it is.
            $countsRows = $countsRows || $new->count() < $page->count();
            $payments = $payments->union($new);
            $offset = $countsRows ? $payments->count() : $offset + 1;
        }
    }

    /**
     * @return Collection<string, array<string, mixed>>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    private function page(DateTimeInterface $start, DateTimeInterface $end, int $offset): Collection
    {
        $response = $this->between($start, $end, $offset);
        $code = force_string($response->get('responseCode'));

        /** @var Collection<string, array<string, mixed>> $payments */
        $payments = collect();

        if ($code === self::NOTHING_FOUND) {
            return $payments;
        }

        throw_unless(
            $response->get('successfulResponse') === true,
            RuntimeException::class,
            'Safaricom did not give the payments: ' . force_string($response->get('responseMessage') ?? $response->get('errorMessage'), 'no reason given'),
        );

        /** @var array<array-key, array<string, mixed>> $rows */
        $rows = collect((array) $response->get('response'))->flatten(1)->filter(static fn (mixed $row): bool => is_array($row))->all();

        foreach ($rows as $row) {
            $payments->put(force_string($row['transactionId'] ?? null), $row);
        }

        return $payments->except(['']);
    }

    private function kenyan(DateTimeInterface $time): string
    {
        return Carbon::instance($time)->timezone('Africa/Nairobi')->format('Y-m-d H:i:s');
    }
}
