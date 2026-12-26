<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait ShortCode
{
    protected string $shortCode = '';

    public function shortCode(string $value): self
    {
        $this->shortCode = $value;

        return $this;
    }

    protected function defaultShortCode(): void
    {
        $this->shortCode = filled($this->shortCode) ? $this->shortCode : default_short_code($this->useConsumerKeyPair, $this->driver);
    }
}
