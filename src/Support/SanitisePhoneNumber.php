<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Support;

use Atendwa\MpesaArtisan\Pipes\RemoveCountryCode;
use Atendwa\MpesaArtisan\Pipes\RemoveLeadingZero;
use Atendwa\MpesaArtisan\Pipes\RemovePlus;
use Atendwa\MpesaArtisan\Pipes\ValidatePhoneNumber;
use Illuminate\Support\Facades\Pipeline;
use RuntimeException;

class SanitisePhoneNumber
{
    /**
     * @throws RuntimeException
     */
    public function index(string $phoneNumber): string
    {
        if (blank($phoneNumber)) {
            return '';
        }

        return force_string(Pipeline::send($phoneNumber)->through([
            RemovePlus::class,
            RemoveCountryCode::class,
            RemoveLeadingZero::class,
            ValidatePhoneNumber::class,
        ])->then(static fn (string $phoneNumber): string => '254' . $phoneNumber));
    }
}
