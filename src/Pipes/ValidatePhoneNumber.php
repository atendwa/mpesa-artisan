<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Pipes;

use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ValidatePhoneNumber
{
    /**
     * @param  Closure(string): string  $next
     *
     * @throws Throwable
     */
    public function handle(string $phoneNumber, Closure $next): string
    {
        throw_if(! Str::isMatch('/^\d{9}$/D', $phoneNumber), new InvalidArgumentException('Invalid Phone Number Provided.'));

        return $next($phoneNumber);
    }
}
