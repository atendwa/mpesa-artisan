<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\API;
use Atendwa\MpesaArtisan\Concerns\Core\Asks;
use Atendwa\MpesaArtisan\Concerns\Utilities\Amount;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\PhoneNumber;
use Atendwa\MpesaArtisan\Concerns\Utilities\Reference;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Throwable;

class Bonga
{
    use Amount;
    use API;
    use Asks;
    use CallbackUrl;
    use PhoneNumber;
    use Reference;
    use ShortCode;

    /** @var list<string> */
    protected array $required = ['MerchantCode', 'AccountNumber', 'Msisdn', 'Amount', 'CallBackURL'];

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function points(int $amount): Collection
    {
        $this->loadDriver();
        $this->defaultShortCode();

        return $this->ask('bonga_points', ['amount' => (string) $amount, 'shortcode' => $this->shortCode]);
    }

    protected function endpoint(): string
    {
        return force_string(config('mpesa.endpoints.bonga'));
    }

    /**
     * @throws Throwable
     */
    protected function preload(): void
    {
        $this->defaultCallbackUrl();
        $this->defaultShortCode();
    }

    protected function fillPayload(): void
    {
        $this->payload->push([
            'MerchantCode' => $this->shortCode,
            'AccountNumber' => $this->reference,
            'Msisdn' => $this->phoneNumber,
            'Amount' => (string) ($this->amount ?: ''),
            'CallBackURL' => $this->callbackUrl,
        ]);
    }
}
