<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait IdentifierType
{
    protected string $identifierType = '4';

    public function msisdn(): self
    {
        $this->identifierType = '1';

        return $this;
    }

    public function tillNumber(): self
    {
        $this->identifierType = '2';

        return $this;
    }

    public function organisationShortCode(): self
    {
        $this->identifierType = '4';

        return $this;
    }
}
