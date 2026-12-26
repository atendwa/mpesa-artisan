<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait Initiator
{
    protected string $initiator = '';

    public function initiator(string $value): self
    {
        $this->initiator = $value;

        return $this;
    }

    protected function defaultInitiator(): void
    {
        $this->initiator = filled($this->initiator) ? $this->initiator : $this->setting('initiator_name');
    }
}
