<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Pipes;

use Closure;
use Illuminate\Support\Str;

class RemoveCountryCode
{
    /**
     * @param  Closure(string): string  $next
     */
    public function handle(string $phoneNumber, Closure $next): string
    {
        return $next(Str::chopStart($phoneNumber, '254'));
    }
}
