<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\API;
use Atendwa\MpesaArtisan\Concerns\Utilities\Amount;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\PhoneNumber;
use Atendwa\MpesaArtisan\Concerns\Utilities\Reference;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use Atendwa\MpesaArtisan\Enums\Frequency;
use DateTimeInterface;
use Throwable;

class StandingOrder
{
    use Amount;
    use API;
    use CallbackUrl;
    use PhoneNumber;
    use Reference;
    use ShortCode;

    /** @var list<string> */
    protected array $required = [
        'StandingOrderName', 'StartDate', 'EndDate', 'BusinessShortCode', 'TransactionType', 'Amount', 'PartyA',
        'ReceiverPartyIdentifierType', 'CallBackURL', 'AccountReference', 'TransactionDesc', 'Frequency',
    ];

    private string $name = '';

    private string $description = '';

    private string $startDate = '';

    private string $endDate = '';

    private Frequency $frequency = Frequency::Monthly;

    private bool $isTill = false;

    public function name(string $value): self
    {
        $this->name = $value;

        return $this;
    }

    public function description(string $value): self
    {
        $this->description = $value;

        return $this;
    }

    public function between(DateTimeInterface $start, DateTimeInterface $end): self
    {
        $this->startDate = $start->format('Ymd');
        $this->endDate = $end->format('Ymd');

        return $this;
    }

    public function every(Frequency $frequency): self
    {
        $this->frequency = $frequency;

        return $this;
    }

    public function payBill(): self
    {
        $this->isTill = false;

        return $this;
    }

    public function buyGoods(): self
    {
        $this->isTill = true;

        return $this;
    }

    protected function endpoint(): string
    {
        return force_string(config('mpesa.endpoints.standing_order'));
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
            'StandingOrderName' => $this->name,
            'StartDate' => $this->startDate,
            'EndDate' => $this->endDate,
            'BusinessShortCode' => $this->shortCode,
            'TransactionType' => 'Standing Order Pay ' . ($this->isTill ? 'Merchant' : 'Bill') . ' External Third Party',
            'ReceiverPartyIdentifierType' => $this->isTill ? '2' : '4',
            'Amount' => (string) ($this->amount ?: ''),
            'PartyA' => $this->phoneNumber,
            'CallBackURL' => $this->callbackUrl,
            'AccountReference' => $this->reference,
            'TransactionDesc' => $this->description,
            'Frequency' => $this->frequency->value,
        ]);
    }
}
