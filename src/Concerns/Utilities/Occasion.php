<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Utilities;

trait Occasion
{
    private string $occasion = '';

    public function occasion(string $value): self
    {
        $this->occasion = $value;

        return $this;
    }

    protected function defaultOccasion(string $default): void
    {
        $this->occasion = filled($this->occasion) ? $this->occasion : $default;
    }
}
