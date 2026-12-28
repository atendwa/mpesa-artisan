<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\API;
use Atendwa\MpesaArtisan\Concerns\Utilities\Amount;
use Atendwa\MpesaArtisan\Concerns\Utilities\CallbackUrl;
use Atendwa\MpesaArtisan\Concerns\Utilities\Initiator;
use Atendwa\MpesaArtisan\Concerns\Utilities\Occasion;
use Atendwa\MpesaArtisan\Concerns\Utilities\PartyA;
use Atendwa\MpesaArtisan\Concerns\Utilities\PartyB;
use Atendwa\MpesaArtisan\Concerns\Utilities\Remarks;
use Atendwa\MpesaArtisan\Concerns\Utilities\ShortCode;
use Atendwa\MpesaArtisan\Concerns\Utilities\TimeoutUrl;
use Illuminate\Support\Str;
use Throwable;

class B2C
{
    use Amount;
    use API;
    use CallbackUrl;
    use Initiator;
    use Occasion;
    use PartyA;
    use PartyB;
    use Remarks;
    use ShortCode;
    use TimeoutUrl;

    /** @var list<string> */
    protected array $required = [
        'QueueTimeOutURL', 'InitiatorName', 'ResultURL', 'Occassion',
        'Remarks', 'CommandID', 'Amount', 'PartyA', 'PartyB',
    ];

    private string $type = 'BusinessPayment';

    private string $originatorConversationID = '';

    public function businessPayment(): self
    {
        $this->type = 'BusinessPayment';

        return $this;
    }

    public function promotionPayment(): self
    {
        $this->type = 'PromotionPayment';

        return $this;
    }

    public function salaryPayment(): self
    {
        $this->type = 'SalaryPayment';

        return $this;
    }

    public function pochi(): self
    {
        $this->type = 'BusinessPayToPochi';

        return $this;
    }

    public function originatorConversationID(string $value): self
    {
        $this->originatorConversationID = $value;

        return $this;
    }

    protected function endpoint(): string
    {
        return force_string(config('mpesa.endpoints.' . ($this->isPochi() ? 'b2c_pochi' : 'b2c')));
    }

    /**
     * @throws Throwable
     */
    protected function preload(): void
    {
        $this->useConsumerKeyPair = false;
        $this->securityCredential();
        $this->defaultCallbackUrl();
        $this->defaultTimeoutUrl();
        $this->defaultInitiator();
        $this->defaultShortCode();
    }

    protected function fillPayload(): void
    {
        $this->payload->push(['QueueTimeOutURL' => $this->timeoutUrl]);
        $this->payload->push(['InitiatorName' => $this->initiator]);
        $this->payload->push(['ResultURL' => $this->callbackUrl]);
        $this->payload->push(['Occassion' => $this->occasion]);
        $this->payload->push(['Remarks' => $this->remarks]);
        $this->payload->push(['CommandID' => $this->type]);
        $this->payload->push(['Amount' => $this->amount]);
        $this->payload->push(['PartyA' => filled($this->partyA) ? $this->partyA : $this->shortCode]);
        $this->payload->push(['PartyB' => $this->partyB]);

        if ($this->isPochi() || filled($this->originatorConversationID)) {
            $this->payload->push(['OriginatorConversationID' => $this->originatorConversationID ?: Str::uuid()->toString()]);
        }
    }

    private function isPochi(): bool
    {
        return $this->type === 'BusinessPayToPochi';
    }
}
