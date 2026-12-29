<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Facades\Daraja;
use Atendwa\MpesaArtisan\Services\STK;
use Atendwa\MpesaArtisan\Tests\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

it('sends what Daraja asks for', function (Closure $send, string $endpoint, array $fields): void {
    $send();

    expect(TestCase::lastRequest()->url())->toBe('https://sandbox.safaricom.co.ke/' . $endpoint)
        ->and(TestCase::lastRequest()->hasHeader('Authorization', 'Bearer token'))->toBeTrue()
        ->and(TestCase::sent())->toMatchArray($fields);
})->with([
    'STK push to a pay bill' => [
        fn (): Collection => stk()->payBill()->partyB('600000')->phoneNumber('254700000000')->amount(1)->reference('INV-1')->description('Shoes')->post(),
        'mpesa/stkpush/v1/processrequest',
        ['TransactionType' => 'CustomerPayBillOnline', 'BusinessShortCode' => '600000', 'PartyA' => '254700000000', 'PartyB' => '600000',
            'PhoneNumber' => '254700000000', 'Amount' => 1, 'AccountReference' => 'INV-1', 'TransactionDesc' => 'Shoes', 'CallBackURL' => 'https://example.test/callback'],
    ],
    'STK push to a till' => [
        fn (): Collection => stk()->buyGoods()->shortCode('9')->callbackUrl('https://a.test')->partyB('5')->phoneNumber('254700000000')->amount(1)->reference('r')->description('d')->post(),
        'mpesa/stkpush/v1/processrequest',
        ['TransactionType' => 'CustomerBuyGoodsOnline', 'BusinessShortCode' => '9', 'PartyB' => '5', 'CallBackURL' => 'https://a.test'],
    ],
    'STK query' => [
        fn (): Collection => stk_query()->checkoutRequestID('ws_1')->post(),
        'mpesa/stkpushquery/v1/query',
        ['CheckoutRequestID' => 'ws_1', 'BusinessShortCode' => '600000'],
    ],
    'C2B addresses' => [
        fn (): Collection => register_c2b_urls()->cancelled()->confirmationUrl('https://a.test')->validationUrl('https://b.test')->post(),
        'mpesa/c2b/v2/registerurl',
        ['ShortCode' => '600000', 'ResponseType' => 'Cancelled', 'ConfirmationURL' => 'https://a.test', 'ValidationURL' => 'https://b.test'],
    ],
    'B2C from the payment short code' => [
        fn (): Collection => b2c()->partyB('254700000000')->amount(50)->remarks('Pay')->occasion('June')->post(),
        'mpesa/b2c/v1/paymentrequest',
        ['CommandID' => 'BusinessPayment', 'PartyA' => '600001', 'PartyB' => '254700000000', 'InitiatorName' => 'default-initiator', 'Occassion' => 'June'],
    ],
    'B2C from another short code' => [
        fn (): Collection => b2c()->partyA('8')->partyB('254700000000')->amount(50)->remarks('Pay')->occasion('June')->post(),
        'mpesa/b2c/v1/paymentrequest',
        ['PartyA' => '8'],
    ],
    'account balance' => [
        fn (): Collection => account_balance()->partyA('600000')->initiator('someone')->post(),
        'mpesa/accountbalance/v1/query',
        ['CommandID' => 'AccountBalance', 'PartyA' => '600000', 'IdentifierType' => '4', 'Initiator' => 'someone', 'Remarks' => 'Get account balance.'],
    ],
    'reversal' => [
        fn (): Collection => reversal()->receiverParty('600000')->transactionID('ABC')->amount(5)->remarks('Wrong')->post(),
        'mpesa/reversal/v1/request',
        ['CommandID' => 'TransactionReversal', 'TransactionID' => 'ABC', 'ReceiverParty' => '600000', 'RecieverIdentifierType' => '11', 'Remarks' => 'Wrong'],
    ],
    'transaction status' => [
        fn (): Collection => transaction_status()->partyA('600000')->transactionID('OEI2AK4Q16')->originatorConversationID('AG_1')->timeoutUrl('https://t.test')->post(),
        'mpesa/transactionstatus/v1/query',
        ['CommandID' => 'TransactionStatusQuery', 'IdentifierType' => '4', 'TransactionID' => 'OEI2AK4Q16', 'OriginatorConversationID' => 'AG_1', 'QueueTimeOutURL' => 'https://t.test'],
    ],
    'tax' => [
        fn (): Collection => tax_remittance()->partyA('600000')->partyB('572572')->amount(5)->reference('PRN')->post(),
        'mpesa/b2b/v1/remittax',
        ['CommandID' => 'PayTaxToKRA', 'AccountReference' => 'PRN', 'SenderIdentifierType' => '4'],
    ],
    'pay bill between businesses' => [
        fn (): Collection => business_pay_bill()->partyA('1')->partyB('2')->amount(5)->reference('r')->requester('254700000000')->post(),
        'mpesa/b2b/v1/paymentrequest',
        ['CommandID' => 'BusinessPayBill', 'Requester' => '254700000000'],
    ],
    'buy goods between businesses' => [
        fn (): Collection => business_buy_goods()->partyA('1')->partyB('2')->amount(5)->reference('r')->requester('254700000000')->post(),
        'mpesa/b2b/v1/paymentrequest',
        ['CommandID' => 'BusinessBuyGoods', 'PartyA' => '1', 'PartyB' => '2'],
    ],
    'B2B express checkout' => [
        fn (): Collection => b2b_express_checkout()->primaryShortCode('1')->receiverShortCode('2')->requestRefID('ref')->partnerName('Shop')->reference('INV-1')->amount(5)->post(),
        'v1/ussdpush/get-msisdn',
        ['RequestRefID' => 'ref', 'primaryShortCode' => '1', 'receiverShortCode' => '2', 'paymentRef' => 'INV-1', 'partnerName' => 'Shop'],
    ],
    'QR code' => [
        fn (): Collection => dynamic_qr()->merchantName('Shop')->reference('INV-1')->amount(5)->creditPartyIdentifier('600000')->size(400)->post(),
        'mpesa/qrcode/v1/generate',
        ['MerchantName' => 'Shop', 'RefNo' => 'INV-1', 'CPI' => '600000', 'Size' => 400, 'TrxCode' => 'BG'],
    ],
]);

it('sends the time of an STK push, the same as in its password', function (): void {
    $this->travelTo('2026-03-04 05:47:09');

    stk_query()->checkoutRequestID('ws_1')->post();

    expect(TestCase::sent())->toMatchArray([
        'Timestamp' => '20260304054709',
        'Password' => base64_encode('600000default-passkey20260304054709'),
    ]);
});

it('sends the kind that was chosen', function (string $field, string $value, Closure $send): void {
    $send();

    expect(TestCase::sent()[$field])->toBe($value);
})->with([
    'QR code for a till' => ['TrxCode', 'BG', fn (): Collection => dynamic_qr()->buyGoods()->merchantName('S')->reference('r')->amount(1)->creditPartyIdentifier('1')->post()],
    'QR code for an agent' => ['TrxCode', 'WA', fn (): Collection => dynamic_qr()->withdrawFromAgent()->merchantName('S')->reference('r')->amount(1)->creditPartyIdentifier('1')->post()],
    'QR code for a pay bill' => ['TrxCode', 'PB', fn (): Collection => dynamic_qr()->paybill()->merchantName('S')->reference('r')->amount(1)->creditPartyIdentifier('1')->post()],
    'QR code to send money' => ['TrxCode', 'SM', fn (): Collection => dynamic_qr()->sendMoney()->merchantName('S')->reference('r')->amount(1)->creditPartyIdentifier('1')->post()],
    'QR code for a business' => ['TrxCode', 'SB', fn (): Collection => dynamic_qr()->sendToBusiness()->merchantName('S')->reference('r')->amount(1)->creditPartyIdentifier('1')->post()],
    'B2C payment' => ['CommandID', 'BusinessPayment', fn (): Collection => b2c()->businessPayment()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post()],
    'B2C promotion' => ['CommandID', 'PromotionPayment', fn (): Collection => b2c()->promotionPayment()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post()],
    'B2C salary' => ['CommandID', 'SalaryPayment', fn (): Collection => b2c()->salaryPayment()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post()],
    'C2B completed' => ['ResponseType', 'Completed', fn (): Collection => register_c2b_urls()->completed()->confirmationUrl('a')->validationUrl('b')->post()],
    'status of a phone number' => ['IdentifierType', '1', fn (): Collection => transaction_status()->msisdn()->partyA('1')->post()],
    'status of a till' => ['IdentifierType', '2', fn (): Collection => transaction_status()->tillNumber()->partyA('1')->post()],
    'status of a short code' => ['IdentifierType', '4', fn (): Collection => transaction_status()->organisationShortCode()->partyA('1')->post()],
    'balance of a till' => ['IdentifierType', '2', fn (): Collection => account_balance()->tillNumber()->partyA('1')->post()],
]);

it('leaves the customer out of a payment between businesses that has none', function (): void {
    business_pay_bill()->partyA('1')->partyB('2')->amount(5)->reference('r')->post();

    expect(TestCase::sent())->not->toHaveKey('Requester');
});

it('sends nothing when a required field is empty', function (): void {
    expect(fn (): Collection => stk()->amount(1)->post())->toThrow(InvalidArgumentException::class, 'field is required');

    Http::assertNothingSent();
});

it('encrypts the password of the initiator with the certificate of the environment', function (string $environment, string $host, string $certificate): void {
    config(['mpesa.environment' => $environment]);
    $key = openssl_pkey_new(['private_key_bits' => 2048]) ?: throw new RuntimeException('No key could be made.');
    File::partialMock()->shouldReceive('get')->once()
        ->withArgs(fn (string $path): bool => basename($path) === $certificate)
        ->andReturn(Arr::string((array) openssl_pkey_get_details($key), 'key'));

    reversal()->receiverParty('1')->transactionID('ABC')->amount(5)->post();

    openssl_private_decrypt((string) base64_decode(force_string(TestCase::sent()['SecurityCredential']), true), $password, $key);

    expect(parse_url(TestCase::lastRequest()->url(), PHP_URL_HOST))->toBe($host)
        ->and($password)->toBe('default-credential');
})->with([
    'sandbox' => ['sandbox', 'sandbox.safaricom.co.ke', 'sandbox.cert'],
    'live' => ['live', 'api.safaricom.co.ke', 'live.cert'],
]);

it('accepts the certificates of Safaricom', function (string $environment): void {
    config(['mpesa.environment' => $environment]);

    reversal()->receiverParty('1')->transactionID('ABC')->amount(5)->post();

    expect(mb_strlen((string) base64_decode(force_string(TestCase::sent()['SecurityCredential']), true), '8bit'))->toBe(256);
})->with(['sandbox', 'live']);

it('sends the password of the initiator with every request that moves money or asks about it', function (Closure $send): void {
    $send();

    expect(TestCase::sent())->toHaveKey('SecurityCredential');
})->with([
    'B2C' => [fn (): Collection => b2c()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post()],
    'tax' => [fn (): Collection => tax_remittance()->partyA('1')->partyB('2')->amount(1)->reference('r')->post()],
    'pay bill between businesses' => [fn (): Collection => business_pay_bill()->partyA('1')->partyB('2')->amount(1)->reference('r')->post()],
    'buy goods between businesses' => [fn (): Collection => business_buy_goods()->partyA('1')->partyB('2')->amount(1)->reference('r')->post()],
    'transaction status' => [fn (): Collection => transaction_status()->partyA('1')->post()],
    'account balance' => [fn (): Collection => account_balance()->partyA('1')->post()],
]);

it('waits a limited time for an answer', function (mixed $setting, int $connect, int $answer): void {
    config(['mpesa.http' => ['connect_timeout' => $setting, 'timeout' => $setting]]);

    expect(daraja_request()->getOptions())->toMatchArray(['connect_timeout' => $connect, 'timeout' => $answer]);
})->with([
    'as set' => ['1', 1, 1],
    'zero, which would wait for ever' => ['0', 10, 30],
    'less than a second' => ['0.5', 10, 30],
    'not set' => [null, 10, 30],
]);

it('says so when M-Pesa answers with an error page', function (): void {
    Http::swap(new Factory);
    Http::fake(['*oauth*' => Http::response(['access_token' => 'token']), '*' => Http::response('<html>Bad Gateway</html>', 502)]);

    expect(stk_query()->checkoutRequestID('ws_1')->post()->all())->toMatchArray([
        'hasErrors' => true,
        'errorCode' => '502',
        'errorMessage' => 'M-Pesa answered with status 502.',
        'absoluteSuccess' => false,
    ]);
});

it('keeps the reason M-Pesa gives for a refusal', function (): void {
    Http::swap(new Factory);
    Http::fake([
        '*oauth*' => Http::response(['access_token' => 'token']),
        '*' => Http::response(['errorCode' => '404.001.03', 'errorMessage' => 'Invalid Access Token'], 404),
    ]);

    expect(stk_query()->checkoutRequestID('ws_1')->post()->all())
        ->toMatchArray(['hasErrors' => true, 'errorCode' => '404.001.03', 'errorMessage' => 'Invalid Access Token']);
});

it('says so when the password of the initiator is missing', function (): void {
    config(['mpesa.drivers.default.security_credential' => '']);

    account_balance()->partyA('1')->post();
})->throws(Exception::class, 'Security Credential is not set!');

it('says so when the password of the initiator is too long to encrypt', function (): void {
    config(['mpesa.drivers.default.security_credential' => str_repeat('x', 300)]);

    account_balance()->partyA('1')->post();
})->throws(Exception::class, 'could not be encrypted');

it('uses the driver that is asked for, and otherwise the one of the settings', function (): void {
    stk_query()->driver('shop')->checkoutRequestID('ws_1')->post();
    expect(TestCase::sent()['BusinessShortCode'])->toBe('700000');

    stk_query()->checkoutRequestID('ws_1')->post();
    expect(TestCase::sent()['BusinessShortCode'])->toBe('600000');

    config(['mpesa.configuration.default_driver' => 'shop']);
    stk_query()->checkoutRequestID('ws_1')->post();
    expect(TestCase::sent()['BusinessShortCode'])->toBe('700000');

    config(['mpesa.configuration.default_driver' => '']);
    stk_query()->checkoutRequestID('ws_1')->post();
    expect(TestCase::sent()['BusinessShortCode'])->toBe('600000');
});

it('takes the keys and short code of the payment pair', function (): void {
    stk_query()->useConsumerKeyPair(false)->checkoutRequestID('ws_1')->post();

    $asked = Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'oauth'))->flatten(1)->first();

    expect(TestCase::sent()['BusinessShortCode'])->toBe('600001')
        ->and($asked instanceof Request && $asked->hasHeader('Authorization', 'Basic ' . base64_encode('default-payment:secret')))->toBeTrue();
});

it('refuses a driver that is missing or not complete', function (): void {
    config(['mpesa.drivers.half' => ['initiator_name' => 'x']]);

    expect(fn (): STK => stk()->driver('nothing'))->toThrow(Exception::class, 'Driver not found!')
        ->and(fn (): Collection => stk_query()->driver('half')->checkoutRequestID('1')->post())->toThrow(Exception::class, 'The mpesa driver is missing the key: passkey');
});

it('offers every service on the facade too', function (string $method, callable $helper): void {
    expect(Daraja::{$method}())->toEqual($helper())
        ->and(daraja()->{$method}())->toEqual($helper());
})->with([
    ['dynamicQr', 'dynamic_qr'], ['stk', 'stk'], ['stkQuery', 'stk_query'], ['registerC2BUrls', 'register_c2b_urls'], ['b2c', 'b2c'],
    ['accountBalance', 'account_balance'], ['reversal', 'reversal'], ['transactionStatus', 'transaction_status'],
    ['b2BExpressCheckout', 'b2b_express_checkout'], ['businessPayBill', 'business_pay_bill'], ['businessBuyGoods', 'business_buy_goods'],
    ['taxRemittance', 'tax_remittance'], ['b2cTopUp', 'b2c_top_up'], ['standingOrder', 'standing_order'], ['bonga', 'bonga'],
    ['pullTransactions', 'pull_transactions'], ['billManager', 'bill_manager'], ['lookup', 'mpesa_lookup'],
]);
