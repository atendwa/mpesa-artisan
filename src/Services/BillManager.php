<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\Asks;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;

class BillManager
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
    public function optIn(string $email, string $contact, bool $sendReminders = true, string $logo = ''): Collection
    {
        return $this->ask('bill_manager', $this->details($email, $contact, $sendReminders, $logo), '/optin');
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function changeDetails(string $email, string $contact, bool $sendReminders = true, string $logo = ''): Collection
    {
        return $this->ask('bill_manager', $this->details($email, $contact, $sendReminders, $logo), '/change-optin-details');
    }

    /**
     * @param  array<string, mixed>  ...$invoices
     *
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function invoice(array ...$invoices): Collection
    {
        return $this->oneOrMany(array_values($invoices), '/single-invoicing', '/bulk-invoicing');
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function cancel(string ...$references): Collection
    {
        $invoices = array_map(static fn (string $reference): array => ['externalReference' => $reference], array_values($references));

        return $this->oneOrMany($invoices, '/cancel-single-invoice', '/cancel-bulk-invoices');
    }

    /**
     * @param  array<string, mixed>  $payment
     *
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function reconcile(array $payment): Collection
    {
        return $this->ask('bill_manager', $payment, '/reconciliation');
    }

    /**
     * @param  list<array<string, mixed>>  $invoices
     *
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    private function oneOrMany(array $invoices, string $one, string $many): Collection
    {
        throw_if($invoices === [], new InvalidArgumentException('Give at least one invoice.'));

        return count($invoices) === 1
            ? $this->ask('bill_manager', $invoices[0], $one)
            : $this->ask('bill_manager', $invoices, $many);
    }

    /**
     * @return array<string, string>
     *
     * @throws Throwable
     */
    private function details(string $email, string $contact, bool $sendReminders, string $logo): array
    {
        $this->loadDriver();
        $this->defaultShortCode();
        $this->defaultCallbackUrl();

        return [
            'shortcode' => $this->shortCode,
            'email' => $email,
            'officialContact' => $contact,
            'sendReminders' => $sendReminders ? '1' : '0',
            'logo' => $logo,
            'callbackurl' => $this->callbackUrl,
        ];
    }
}
