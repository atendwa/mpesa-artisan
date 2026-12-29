<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Services\AccessToken;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::swap(new Factory);
    $this->issued = 0;

    Http::fake(['*' => fn () => Http::response(['access_token' => 'token-' . ++$this->issued])]);
});

function token(string $driver = 'default', bool $useConsumerKeyPair = true): string
{
    return (new AccessToken)->driver($driver)->useConsumerKeyPair($useConsumerKeyPair)->generate();
}

it('reuses a token until it is close to its end', function (): void {
    expect(token())->toBe('token-1');

    $this->travel(50)->minutes();
    expect(token())->toBe('token-1');

    $this->travel(6)->minutes();
    expect(token())->toBe('token-2');
});

it('keeps a token as long as the settings say, and 55 minutes when they say nothing', function (mixed $setting, int $seconds): void {
    config(['mpesa.cache.ttl' => $setting]);
    $this->freezeSecond();
    token();

    $this->travel($seconds - 1)->seconds();
    expect(token())->toBe('token-1');

    $this->travel(1)->seconds();
    expect(token())->toBe('token-2');
})->with(['as set' => ['60', 60], 'not a number' => [null, 3300]]);

it('keeps a token for each driver and pair of keys', function (): void {
    expect(token())->toBe('token-1')
        ->and(token(useConsumerKeyPair: false))->toBe('token-2')
        ->and(token('shop'))->toBe('token-3')
        ->and(token())->toBe('token-1');
});

it('asks each time when the cache is off', function (): void {
    config(['mpesa.cache.enabled' => false]);

    expect(token())->toBe('token-1')->and(token())->toBe('token-2');
});

it('does not keep an empty token', function (): void {
    Http::swap(new Factory);
    Http::fakeSequence()->pushStatus(500)->push(['access_token' => 'token-1']);

    expect(token())->toBe('')->and(token())->toBe('token-1');
});

it('asks for a new token and tries once more when Daraja refuses the kept one', function (): void {
    Http::swap(new Factory);
    Http::fakeSequence()
        ->push(['access_token' => 'old'])
        ->push(['errorCode' => '404.001.03', 'errorMessage' => 'Invalid Access Token'], 404)
        ->push(['access_token' => 'new'])
        ->push(['responseCode' => '200', 'imsi' => '1']);

    expect(mpesa_lookup()->simSwap('254700000000')->get('imsi'))->toBe('1')
        ->and(token())->toBe('new');
    Http::assertSentCount(4);
});

it('reports a refused token that Daraja answers with status 223', function (): void {
    Http::swap(new Factory);
    Http::fake([
        '*oauth*' => Http::response(['access_token' => 'old']),
        '*' => Http::response(['desc' => 'Access Token Invalid', 'status' => 'Active'], 223),
    ]);

    $answer = mpesa_lookup()->simSwap('254700000000');

    expect($answer->get('errorCode'))->toBe('223')->and($answer->get('errorMessage'))->toBe('M-Pesa answered with status 223.');
    Http::assertSentCount(4);
});
