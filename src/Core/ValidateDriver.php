<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Core;

use Exception;
use Illuminate\Support\Arr;
use Throwable;

class ValidateDriver
{
    private const array KEYS = [
        'initiator_name', 'passkey', 'security_credential',
        'shortcodes', 'key_pairs', 'callbacks',
        'shortcodes.business', 'shortcodes.payment',
        'key_pairs.consumer.key', 'key_pairs.consumer.secret',
        'key_pairs.payment.key', 'key_pairs.payment.secret',
        'callbacks.default', 'callbacks.default_timeout_url',
    ];

    /**
     * @param  array<array-key, mixed>  $original
     *
     * @throws Throwable
     */
    public function index(array $original): void
    {
        foreach (self::KEYS as $key) {
            throw_if(! Arr::has($original, $key), new Exception('The mpesa driver is missing the key: ' . $key));
        }
    }
}
