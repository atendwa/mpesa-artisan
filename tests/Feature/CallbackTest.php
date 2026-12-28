<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Http\Middleware\AllowWhitelistedMpesaIps;
use Atendwa\MpesaArtisan\Http\Requests\MpesaCallbackRequest;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::__callStatic('callback', ['mpesa/callback', fn (MpesaCallbackRequest $request): array => [
        'successful' => $request->successful(),
        'answer' => $request->fetchResponse()->all(),
    ]]);
    $this->withServerVariables(['REMOTE_ADDR' => '196.201.214.200']);
});

it('reads a callback without its wrapping', function (array $body, bool $isSuccessful, array $answer): void {
    $this->postJson('mpesa/callback', $body)->assertOk()->assertExactJson(['successful' => $isSuccessful, 'answer' => $answer]);
})->with([
    'STK push' => [['Body' => ['stkCallback' => ['ResultCode' => 0, 'CheckoutRequestID' => 'ws_1']]], true, ['resultCode' => 0, 'checkoutRequestID' => 'ws_1']],
    'cancelled' => [['Body' => ['stkCallback' => ['ResultCode' => 1032]]], false, ['resultCode' => 1032]],
    'B2C' => [['Result' => ['ResultCode' => '0', 'TransactionID' => 'ABC']], true, ['resultCode' => '0', 'transactionID' => 'ABC']],
    'C2B' => [['TransID' => 'ABC'], false, ['transID' => 'ABC']],
    'standing order' => [
        ['responseHeader' => ['responseCode' => '0'], 'responseBody' => ['responseData' => [['name' => 'TransactionID', 'value' => 'SC1'], ['name' => 'Msisdn', 'value' => '*********149']]]],
        true, ['responseCode' => '0', 'transactionID' => 'SC1', 'msisdn' => '*********149', 'resultCode' => '0'],
    ],
    'standing order, refused' => [
        ['ResponseHeader' => ['responseCode' => '1037'], 'ResponseBody' => ['ResponseData' => [['Name' => 'Status', 'Value' => 'ERROR']]]],
        false, ['responseCode' => '1037', 'status' => 'ERROR', 'resultCode' => '1037'],
    ],
    'something else' => [['Body' => ['nothing']], false, ['body' => ['nothing']]],
]);

it('writes a callback to the log', function (): void {
    $log = Log::spy();

    MpesaCallbackRequest::create('/', 'POST', content: '{"TransID":"ABC"}')->log();

    $log->shouldHaveReceived('info')->once()->withArgs(fn (Collection $line): bool => $line->all() === ['transID' => 'ABC']);
});

it('lets only Safaricom call, unless that check is off', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9']);
    $this->postJson('mpesa/callback')->assertForbidden()->assertJson(['message' => 'Unauthorized IP Address']);

    config(['mpesa.configuration.use_whitelist' => false]);
    $this->postJson('mpesa/callback')->assertOk();

    config(['mpesa.configuration.use_whitelist' => true, 'mpesa.whitelisted_ips' => null]);
    $this->postJson('mpesa/callback')->assertForbidden();
});

it('lets a callback through the web group without a CSRF token, and other routes not', function (): void {
    $check = class_exists(PreventRequestForgery::class) ? PreventRequestForgery::class : VerifyCsrfToken::class;
    $router = app(Router::class);
    $router->middlewareGroup('web', [$check]);
    $router->middleware('web')->group(function () use ($router): void {
        Route::__callStatic('callback', ['mpesa/web', fn (): string => 'ok']);
        $router->post('form', fn (): string => 'ok');
    });

    $middleware = fn (string $uri): array => $router->gatherRouteMiddleware($router->getRoutes()->match(Request::create($uri, 'POST')));

    expect($middleware('mpesa/web'))->not->toContain($check)->toContain(AllowWhitelistedMpesaIps::class)
        ->and($middleware('form'))->toContain($check);
});

it('only lists whole addresses of Safaricom', function (): void {
    foreach ((array) config('mpesa.whitelisted_ips') as $ip) {
        expect(filter_var($ip, FILTER_VALIDATE_IP))->toBe($ip);
    }
});
