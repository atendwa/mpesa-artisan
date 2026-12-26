<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait CallbackUrl
{
    protected string $callbackUrl = '';

    public function callbackUrl(string $value): self
    {
        $this->callbackUrl = $value;

        return $this;
    }

    protected function defaultCallbackUrl(): void
    {
        $this->callbackUrl = filled($this->callbackUrl) ? $this->callbackUrl : $this->setting('callbacks.default');
    }
}
