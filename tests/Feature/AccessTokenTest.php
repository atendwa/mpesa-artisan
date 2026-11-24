<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Services\AccessToken;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'cache.default' => 'array',
        'mpesa.drivers.default.initiator_name' => 'initiator',
        'mpesa.drivers.default.passkey' => 'passkey',
        'mpesa.drivers.default.security_credential' => 'credential',
        'mpesa.drivers.default.shortcodes' => ['business' => '600000', 'payment' => '600001'],
        'mpesa.drivers.default.key_pairs' => [
            'consumer' => ['key' => 'consumer-key', 'secret' => 'consumer-secret'],
            'payment' => ['key' => 'payment-key', 'secret' => 'payment-secret'],
        ],
        'mpesa.drivers.default.callbacks.default' => 'https://example.test/callback',
        'mpesa.drivers.default.callbacks.default_timeout_url' => 'https://example.test/timeout',
    ]);

    $this->issued = 0;
    $this->failing = false;
    Http::fake(['*' => function () {
        if ($this->failing) {
            return Http::response([], 500);
        }

        $this->issued++;

        return Http::response(['access_token' => 'token-' . $this->issued, 'expires_in' => '3599']);
    }]);
});

function token(bool $useConsumerKeyPair = true): string
{
    return (new AccessToken)->driver('default')->useConsumerKeyPair($useConsumerKeyPair)->generate();
}

it('reuses the cached token across requests', function (): void {
    expect(token())->toBe('token-1')
        ->and(token())->toBe('token-1');

    $this->travel(50)->minutes();

    expect(token())->toBe('token-1')
        ->and($this->issued)->toBe(1);
});

it('asks for a new token once the cached one is close to expiry', function (): void {
    token();
    $this->travel(56)->minutes();

    expect(token())->toBe('token-2');
});

it('keeps a separate token for each key pair', function (): void {
    expect(token())->toBe('token-1')
        ->and(token(useConsumerKeyPair: false))->toBe('token-2')
        ->and(token())->toBe('token-1')
        ->and(token(useConsumerKeyPair: false))->toBe('token-2')
        ->and($this->issued)->toBe(2);
});

it('does not cache an empty token', function (): void {
    $this->failing = true;

    expect(token())->toBe('');

    $this->failing = false;

    expect(token())->toBe('token-1');
});
