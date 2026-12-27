<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Support\ParseResponse;
use Atendwa\MpesaArtisan\Support\SanitisePhoneNumber;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

if (! function_exists('default_mpesa_driver')) {
    function default_mpesa_driver(): string
    {
        $value = config('mpesa.configuration.default_driver');

        return is_string($value) && $value !== '' ? $value : 'default';
    }
}

if (! function_exists('default_short_code')) {
    /**
     * @param  array<array-key, mixed>  $driver
     *
     * @throws Throwable
     */
    function default_short_code(
        bool $useConsumerKeyPair,
        array $driver
    ): string {
        validate_driver($driver);

        $shortCode = data_get($driver, 'shortcodes.' . ($useConsumerKeyPair ? 'business' : 'payment'));

        return is_scalar($shortCode) ? (string) $shortCode : '';
    }
}

if (! function_exists('access_token_key')) {
    function access_token_key(string $driver = 'default', bool $useConsumerKeyPair = true): string
    {
        return force_string(config('mpesa.cache.prefix')) . '_access_token_' . $driver . '_' . ($useConsumerKeyPair ? 'consumer' : 'payment');
    }
}

if (! function_exists('fetch_base_url')) {
    function fetch_base_url(): string
    {
        $url = match (config('mpesa.environment')) {
            'sandbox' => config('mpesa.urls.sandbox'),
            default => config('mpesa.urls.live'),
        };

        return force_string($url);
    }
}

if (! function_exists('mpesa_seconds')) {
    function mpesa_seconds(string $key, int $default): int
    {
        $seconds = config("mpesa.http.{$key}");

        return is_numeric($seconds) && $seconds >= 1 ? (int) $seconds : $default;
    }
}

if (! function_exists('daraja_request')) {
    function daraja_request(): PendingRequest
    {
        return Http::baseUrl(fetch_base_url())
            ->connectTimeout(mpesa_seconds('connect_timeout', 10))
            ->timeout(mpesa_seconds('timeout', 30));
    }
}

if (! function_exists('parse_account_balance')) {
    /**
     * @return Collection<array-key, mixed>
     */
    function parse_account_balance(string $result): Collection
    {
        /** @var array<string, mixed> $balances */
        $balances = [];

        foreach (explode('&', $result) as $account) {
            $fields = explode('|', $account);

            if (count($fields) < 2) {
                continue;
            }

            $amounts = array_slice($fields, $fields[1] === 'KES' ? 2 : 1);
            $highest = collect($amounts)->max();
            $balances[Str::camel($fields[0])] = $highest > 0 ? $highest : collect($amounts)->min();
        }

        return new Collection($balances);
    }
}

if (! function_exists('parse_response')) {
    /**
     * @param  Collection<covariant array-key, covariant mixed>  $value
     *
     * @return Collection<array-key, mixed>
     */
    function parse_response(Collection $value): Collection
    {
        return app(ParseResponse::class)->index($value);
    }
}

if (! function_exists('sanitise_phone_number')) {
    /**
     * @throws Throwable
     */
    function sanitise_phone_number(string $phoneNumber): string
    {
        return app(SanitisePhoneNumber::class)->index($phoneNumber);
    }
}
