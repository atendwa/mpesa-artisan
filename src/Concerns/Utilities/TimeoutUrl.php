<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait TimeoutUrl
{
    protected string $timeoutUrl = '';

    public function timeoutUrl(string $value): self
    {
        $this->timeoutUrl = $value;

        return $this;
    }

    protected function defaultTimeoutUrl(): void
    {
        $this->timeoutUrl = filled($this->timeoutUrl) ? $this->timeoutUrl : $this->setting('callbacks.default_timeout_url');
    }
}
