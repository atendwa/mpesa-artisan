<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

use Atendwa\MpesaArtisan\Concerns\Core\API;
use Throwable;

trait CommonBusinessAPI
{
    use Amount;
    use API;
    use CallbackUrl;
    use Initiator;
    use PartyA;
    use PartyB;
    use PhoneNumber;
    use Reference;
    use Remarks;
    use Requester;
    use TimeoutUrl;

    /** @var list<string> */
    protected array $required = [
        'AccountReference', 'QueueTimeOutURL', 'ResultURL', 'CommandID',
        'SenderIdentifierType', 'Remarks', 'Amount', 'PartyA', 'PartyB',
        'RecieverIdentifierType', 'Initiator',
    ];

    /**
     * @throws Throwable
     */
    protected function preload(): void
    {
        $this->defaultRemark('Business Payment');
        $this->defaultCallbackUrl();
        $this->securityCredential();
        $this->defaultTimeoutUrl();
        $this->defaultInitiator();
    }

    protected function commandId(): string
    {
        return 'BusinessPayBill';
    }

    protected function fillPayload(): void
    {
        $this->payload->push(['AccountReference' => $this->reference]);
        $this->payload->push(['QueueTimeOutURL' => $this->timeoutUrl]);
        $this->payload->push(['ResultURL' => $this->callbackUrl]);
        $this->payload->push(['CommandID' => $this->commandId()]);
        $this->payload->push(['RecieverIdentifierType' => '4']);
        $this->payload->push(['Initiator' => $this->initiator]);
        $this->payload->push(['SenderIdentifierType' => '4']);
        $this->payload->push(['Remarks' => $this->remarks]);
        $this->payload->push(['Amount' => $this->amount]);
        $this->payload->push(['PartyA' => $this->partyA]);
        $this->payload->push(['PartyB' => $this->partyB]);
        $this->payload->push(array_filter(['Requester' => $this->requester]));
    }
}
