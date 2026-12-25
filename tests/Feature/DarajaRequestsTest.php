<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Http\Middleware\AllowWhitelistedMpesaIps;
use Atendwa\MpesaArtisan\Services\BusinessBuyGoods;
use Atendwa\MpesaArtisan\Services\BusinessPayBill;
use Carbon\Carbon;
use Illuminate\Http\Client\Request as SentRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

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

    Http::preventStrayRequests();
    Http::fake([
        '*oauth*' => Http::response(['access_token' => 'token']),
        '*' => Http::response(['ResponseCode' => '0']),
    ]);
    // The certificate is read from vendor/, as in an application.
    @mkdir(base_path('vendor/atendwa'), recursive: true);
    @symlink(dirname(__DIR__, 2), base_path('vendor/atendwa/mpesa-artisan'));
});

afterEach(function (): void {
    Carbon::setTestNow();
    @unlink(base_path('vendor/atendwa/mpesa-artisan'));
});

/**
 * @return array<array-key, mixed>
 */
function sentToDaraja(): array
{
    $request = collect(Http::recorded())->flatten(1)->filter(fn (mixed $item): bool => $item instanceof SentRequest)->last();

    return $request instanceof SentRequest ? $request->data() : [];
}

it('sends the hour, minute and second of an STK push, the same as in its password', function (): void {
    Carbon::setTestNow('2026-03-04 05:47:09');

    stk()->partyB('600000')->phoneNumber('254700000000')->amount(1)->reference('r')->description('d')->post();

    expect(sentToDaraja())->toMatchArray([
        'Timestamp' => '20260304054709',
        'Password' => base64_encode('600000passkey20260304054709'),
        'TransactionType' => 'CustomerPayBillOnline',
    ]);
});

it('sends a B2B express checkout', function (): void {
    b2b_express_checkout()->primaryShortCode('1')->receiverShortCode('2')->requestRefID('ref')
        ->partnerName('Shop')->reference('INV-1')->amount(5)->post();

    expect(sentToDaraja())->toMatchArray(['RequestRefID' => 'ref', 'primaryShortCode' => '1', 'paymentRef' => 'INV-1']);
});

it('still refuses a B2B express checkout without its reference', function (): void {
    b2b_express_checkout()->primaryShortCode('1')->receiverShortCode('2')->partnerName('Shop')->reference('INV-1')->amount(5)->post();
})->throws(InvalidArgumentException::class);

it('tells Daraja apart a till from a pay bill', function (BusinessBuyGoods|BusinessPayBill $service, string $command): void {
    $service->amount(1)->partyA('1')->partyB('2')->reference('r')->requester('254700000000')->post();

    expect(sentToDaraja()['CommandID'])->toBe($command);
})->with([[fn (): BusinessBuyGoods => business_buy_goods(), 'BusinessBuyGoods'], [fn (): BusinessPayBill => business_pay_bill(), 'BusinessPayBill']]);

it('lets a callback through the web group without a CSRF token, and other routes not', function (): void {
    // Laravel skips the check itself while tests run, so this looks at the middleware that is left on each route.
    $check = class_exists('Illuminate\Foundation\Http\Middleware\PreventRequestForgery')
        ? 'Illuminate\Foundation\Http\Middleware\PreventRequestForgery'
        : 'Illuminate\Foundation\Http\Middleware\VerifyCsrfToken';
    $router = app(Router::class);
    $router->middlewareGroup('web', [$check]);

    $router->middleware('web')->group(function () use ($router): void {
        Route::__callStatic('callback', ['mpesa/callback', fn (): string => 'ok']);
        $router->post('form', fn (): string => 'ok');
    });

    $middleware = fn (string $uri): array => $router->gatherRouteMiddleware($router->getRoutes()->match(Request::create($uri, 'POST')));

    expect($middleware('mpesa/callback'))->not->toContain($check)->toContain(AllowWhitelistedMpesaIps::class)
        ->and($middleware('form'))->toContain($check);
});

it('only lists whole addresses of Safaricom', function (): void {
    foreach ((array) config('mpesa.whitelisted_ips') as $ip) {
        expect(filter_var($ip, FILTER_VALIDATE_IP))->toBe($ip);
    }
});
