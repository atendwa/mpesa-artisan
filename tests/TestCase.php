<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Tests;

use Atendwa\MpesaArtisan\MpesaArtisanServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'mpesa.drivers.default' => self::shop('default', '600000', '600001'),
            'mpesa.drivers.shop' => self::shop('shop', '700000', '700001'),
        ]);

        Http::preventStrayRequests();
        Http::fake([
            '*oauth*' => Http::response(['access_token' => 'token']),
            '*' => Http::response(['ResponseCode' => '0']),
        ]);
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function sent(): array
    {
        return self::lastRequest()->data();
    }

    public static function lastRequest(): Request
    {
        /** @var Request $request */
        $request = Http::recorded()->flatten(1)->whereInstanceOf(Request::class)->last();

        return $request;
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MpesaArtisanServiceProvider::class];
    }

    /**
     * @return array<string, mixed>
     */
    private static function shop(string $name, string $business, string $payment): array
    {
        return [
            'initiator_name' => "{$name}-initiator",
            'security_credential' => "{$name}-credential",
            'passkey' => "{$name}-passkey",
            'shortcodes' => ['business' => $business, 'payment' => $payment],
            'key_pairs' => [
                'consumer' => ['key' => "{$name}-consumer", 'secret' => 'secret'],
                'payment' => ['key' => "{$name}-payment", 'secret' => 'secret'],
            ],
            'callbacks' => ['default' => 'https://example.test/callback', 'default_timeout_url' => 'https://example.test/timeout'],
        ];
    }
}
