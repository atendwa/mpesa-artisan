<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Core\ValidateDriver;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

if (! function_exists('tannery')) {
    function tannery(bool $condition, mixed $first, mixed $second): mixed
    {
        return $condition ? $first : $second;
    }
}

if (! function_exists('andCheck')) {
    function andCheck(bool $first, bool $second): bool
    {
        return $first && $second;
    }
}

if (! function_exists('orCheck')) {
    function orCheck(bool $first, bool $second): bool
    {
        return $first || $second;
    }
}

if (! function_exists('format_response_keys')) {
    /**
     * @param  Collection<covariant array-key, covariant mixed>  $response
     *
     * @return Collection<array-key, mixed>
     */
    function format_response_keys(Collection $response): Collection
    {
        return $response->mapWithKeys(
            static fn ($value, $key): array => [Str::camel($key) => $value]
        );
    }
}

if (! function_exists('flatten_response')) {
    /**
     * @param  Collection<covariant array-key, covariant mixed>  $response
     *
     * @return Collection<array-key, mixed>
     */
    function flatten_response(Collection $response): Collection
    {
        $fields = format_response_keys($response);
        $header = $fields->get('responseHeader') ?? $fields->get('header');

        if (! is_array($header)) {
            return $fields;
        }

        $body = format_response_keys(collect((array) ($fields->get('responseBody') ?? $fields->get('body'))));
        $items = collect((array) $body->pull('responseData'))->mapWithKeys(static function (mixed $item): array {
            $item = array_change_key_case((array) $item);

            return [force_string($item['name'] ?? null) => $item['value'] ?? null];
        });

        return $fields->except(['responseHeader', 'header', 'responseBody', 'body'])
            ->merge(format_response_keys(collect($header)))
            ->merge($body)
            ->merge(format_response_keys($items));
    }
}

if (! function_exists('force_string')) {
    function force_string(mixed $value, string $default = ''): string
    {
        return match (is_string($value)) {
            default => $default,
            true => $value,
        };
    }
}

if (! function_exists('validate_driver')) {
    /**
     * @param  array<array-key, mixed>  $driver
     *
     * @throws Throwable
     */
    function validate_driver(array $driver): void
    {
        app(ValidateDriver::class)->index($driver);
    }
}

if (! function_exists('query_directory')) {
    /**
     * @return array<array-key, mixed>
     */
    function query_directory(string $code): array
    {
        $error = Arr::wrap(config('directory'))[$code] ?? null;

        return is_array($error) ? $error : [
            'cause' => 'no record found',
            'solution' => 'Please refer to the documentation',
        ];
    }
}

if (! function_exists('reduce_character')) {
    function reduce_character(
        string $original,
        string $character = '0'
    ): string {
        $value = str_replace($character, '', $original);

        return match (blank($value)) {
            default => $original,
            true => $character,
        };
    }
}

if (! function_exists('fetch_timestamp')) {
    /**
     * @throws InvalidFormatException
     */
    function fetch_timestamp(): string
    {
        return Carbon::rawParse('now')->format('YmdHis');
    }
}
