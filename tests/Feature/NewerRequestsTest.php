<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\Enums\Frequency;
use Atendwa\MpesaArtisan\MpesaArtisanServiceProvider;
use Atendwa\MpesaArtisan\Tests\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

it('sends what the newer requests ask for', function (Closure $send, string $endpoint, array $fields): void {
    $this->travelTo('2027-01-02 03:04:05');

    $send();

    expect(TestCase::lastRequest()->url())->toBe('https://sandbox.safaricom.co.ke/' . $endpoint)
        ->and(TestCase::lastRequest()->hasHeader('Authorization', 'Bearer token'))->toBeTrue()
        ->and(TestCase::sent())->toMatchArray($fields);
})->with([
    'payment to Pochi la Biashara' => [
        fn (): Collection => b2c()->pochi()->originatorConversationID('own')->partyB('254700000000')->amount(50)->remarks('Pay')->occasion('June')->post(),
        'mpesa/b2pochi/v1/paymentrequest',
        ['CommandID' => 'BusinessPayToPochi', 'OriginatorConversationID' => 'own', 'PartyA' => '600001', 'PartyB' => '254700000000', 'Amount' => 50],
    ],
    'B2C with an id of its own' => [
        fn (): Collection => b2c()->originatorConversationID('own')->partyB('254700000000')->amount(50)->remarks('Pay')->occasion('June')->post(),
        'mpesa/b2c/v1/paymentrequest',
        ['CommandID' => 'BusinessPayment', 'OriginatorConversationID' => 'own'],
    ],
    'top-up of a B2C account' => [
        fn (): Collection => b2c_top_up()->partyA('1')->partyB('2')->amount(5)->reference('r')->post(),
        'mpesa/b2b/v1/paymentrequest',
        ['CommandID' => 'BusinessPayToBulk', 'PartyA' => '1', 'PartyB' => '2', 'Amount' => 5],
    ],
    'standing order to a pay bill' => [
        fn (): Collection => standing_order()->name('Rent')->phoneNumber('254700000000')->amount(10)->reference('A1')->description('Rent')
            ->between(Carbon::parse('2027-01-31'), Carbon::parse('2027-12-31'))->post(),
        'standingorder/v1/createStandingOrderExternal',
        ['StandingOrderName' => 'Rent', 'StartDate' => '20270131', 'EndDate' => '20271231', 'BusinessShortCode' => '600000', 'Amount' => '10', 'PartyA' => '254700000000',
            'TransactionType' => 'Standing Order Pay Bill External Third Party', 'ReceiverPartyIdentifierType' => '4', 'Frequency' => '4',
            'CallBackURL' => 'https://example.test/callback', 'AccountReference' => 'A1', 'TransactionDesc' => 'Rent'],
    ],
    'standing order to a till' => [
        fn (): Collection => standing_order()->payBill()->buyGoods()->every(Frequency::Weekly)->name('Milk')->phoneNumber('254700000000')->amount(10)->reference('A1')->description('Milk')
            ->between(Carbon::now(), Carbon::now()->addYear())->post(),
        'standingorder/v1/createStandingOrderExternal',
        ['TransactionType' => 'Standing Order Pay Merchant External Third Party', 'ReceiverPartyIdentifierType' => '2', 'Frequency' => '3', 'StartDate' => '20270102'],
    ],
    'payment with Bonga points' => [
        fn (): Collection => bonga()->phoneNumber('254700000000')->amount(1)->reference('A1')->post(),
        'lipa/na/bonga/v2/api/v1/merchant-redemptions/initiate',
        ['MerchantCode' => '600000', 'AccountNumber' => 'A1', 'Msisdn' => '254700000000', 'Amount' => '1', 'CallBackURL' => 'https://example.test/callback'],
    ],
    'Bonga points for an amount' => [
        fn (): Collection => bonga()->points(8),
        'lipa/na/bonga/v2/api/v2/calculator/amount',
        ['amount' => '8', 'shortcode' => '600000'],
    ],
    'registering to pull transactions' => [
        fn (): Collection => pull_transactions()->register('0722000000'),
        'pulltransactions/v1/register',
        ['ShortCode' => '600000', 'RequestType' => 'Pull', 'NominatedNumber' => '254722000000', 'CallBackURL' => 'https://example.test/callback'],
    ],
    'pulling transactions' => [
        fn (): Collection => pull_transactions()->shortCode('9')->between(Carbon::parse('2027-01-01 08:30:00'), Carbon::parse('2027-01-02 09:00:00'), 100),
        'pulltransactions/v1/query',
        ['ShortCode' => '9', 'StartDate' => '2027-01-01 11:30:00', 'EndDate' => '2027-01-02 12:00:00', 'OffSetValue' => '100'],
    ],
    'opting in to Bill Manager' => [
        fn (): Collection => bill_manager()->optIn('shop@example.test', '0710000000'),
        'v1/billmanager-invoice/optin',
        ['shortcode' => '600000', 'email' => 'shop@example.test', 'officialContact' => '0710000000', 'sendReminders' => '1', 'logo' => '', 'callbackurl' => 'https://example.test/callback'],
    ],
    'changing those details' => [
        fn (): Collection => bill_manager()->changeDetails('shop@example.test', '0710000000', sendReminders: false, logo: 'l'),
        'v1/billmanager-invoice/change-optin-details',
        ['sendReminders' => '0', 'logo' => 'l'],
    ],
    'one invoice' => [fn (): Collection => bill_manager()->invoice(['externalReference' => '1']), 'v1/billmanager-invoice/single-invoicing', ['externalReference' => '1']],
    'several invoices' => [
        fn (): Collection => bill_manager()->invoice(['externalReference' => '1'], ['externalReference' => '2']),
        'v1/billmanager-invoice/bulk-invoicing',
        [['externalReference' => '1'], ['externalReference' => '2']],
    ],
    'cancelling an invoice' => [fn (): Collection => bill_manager()->cancel('1'), 'v1/billmanager-invoice/cancel-single-invoice', ['externalReference' => '1']],
    'cancelling several' => [
        fn (): Collection => bill_manager()->cancel('1', '2'),
        'v1/billmanager-invoice/cancel-bulk-invoices',
        [['externalReference' => '1'], ['externalReference' => '2']],
    ],
    'acknowledging a payment' => [fn (): Collection => bill_manager()->reconcile(['transactionId' => 'ABC']), 'v1/billmanager-invoice/reconciliation', ['transactionId' => 'ABC']],
    'name of a business' => [fn (): Collection => mpesa_lookup()->business('600000'), 'sfcverify/v1/query/info', ['IdentifierType' => '4', 'Identifier' => '600000']],
    'name behind a till' => [fn (): Collection => mpesa_lookup()->tillNumber()->business('5'), 'sfcverify/v1/query/info', ['IdentifierType' => '2', 'Identifier' => '5']],
    'name of a customer' => [
        fn (): Collection => mpesa_lookup()->customer('254700000000'),
        'mpesa/b2c/hakikisha/v1/hakikisha',
        ['body' => ['msisdn' => '254700000000', 'shortcode' => '600000']],
    ],
    'ID number of a customer' => [
        fn (): Collection => mpesa_lookup()->idNumber('254700000000', '12345678'),
        'v1/KYC-validation/validateID',
        ['shortCode' => '600000', 'msisdn' => '254700000000', 'idType' => '01', 'idNumber' => '12345678'],
    ],
    'last SIM swap' => [fn (): Collection => mpesa_lookup()->simSwap('254700000000'), 'imsi/v2/checkATI', ['customerNumber' => '254700000000']],
    'age of a number' => [fn (): Collection => mpesa_lookup()->registrationDate('254700000000'), 'registration/lookup/v1/checkATI', ['customerNumber' => '254700000000']],
]);

it('makes up an id for a payment to Pochi, a new one each time', function (): void {
    $send = fn (): Collection => b2c()->pochi()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post();

    $send();
    $first = TestCase::sent()['OriginatorConversationID'];
    $send();

    expect($first)->toBeString()->not->toBeEmpty()->not->toBe(TestCase::sent()['OriginatorConversationID']);
});

it('sends no id with a B2C payment that has none', function (): void {
    b2c()->partyB('2')->amount(1)->remarks('r')->occasion('o')->post();

    expect(TestCase::sent())->not->toHaveKey('OriginatorConversationID');
});

it('sends nothing when an amount or an invoice is missing', function (Closure $send): void {
    expect($send)->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
})->with([
    'standing order' => [fn (): Collection => standing_order()->name('n')->phoneNumber('1')->reference('r')->description('d')->between(Carbon::now(), Carbon::now())->post()],
    'Bonga' => [fn (): Collection => bonga()->phoneNumber('1')->reference('r')->post()],
    'invoice' => [fn (): Collection => bill_manager()->invoice()],
    'cancelling' => [fn (): Collection => bill_manager()->cancel()],
]);

it('reads the answers of the newer requests', function (array $answer, array $expected): void {
    $parsed = parse_response(collect($answer));

    expect($parsed->all())->toMatchArray($expected)
        ->and(parse_response($parsed)->all())->toBe($parsed->all());
})->with([
    'standing order' => [
        ['ResponseHeader' => ['responseRefID' => 'x', 'responseCode' => '200'], 'ResponseBody' => ['responseCode' => '200']],
        ['responseRefID' => 'x', 'responseCode' => '200', 'successfulResponse' => true],
    ],
    'Bonga points' => [['header' => ['responseCode' => 200], 'body' => ['points' => '40']], ['points' => '40', 'successfulResponse' => true]],
    'Bonga payment' => [['header' => ['responseCode' => 200], 'body' => null], ['successfulResponse' => true]],
    'name of a customer' => [['header' => ['status' => '200'], 'body' => ['firstName' => 'Ann']], ['firstName' => 'Ann', 'successfulResponse' => true]],
    'no such customer' => [['header' => ['status' => '400', 'message' => 'Error'], 'body' => ['message' => 'Unknown']], ['message' => 'Unknown', 'successfulResponse' => false]],
    'name of a business' => [['ResponseCode' => '4000', 'OrganizationName' => 'Shop'], ['organizationName' => 'Shop', 'successfulResponse' => true]],
    'ID that does not match' => [['responseCode' => '4001', 'status' => 'false'], ['status' => 'false', 'successfulResponse' => false]],
    'pull, registered' => [['ResponseStatus' => '1000'], ['responseCode' => '1000', 'successfulResponse' => true]],
    'pull, as the sandbox spells it' => [['Response Status' => '1001', 'Response Description' => 'x'], ['responseCode' => '1001', 'responseDescription' => 'x']],
    'QR code of the sandbox' => [['ResponseCode' => '00', 'QRCode' => 'x'], ['successfulResponse' => true]],
    'pull, nothing found' => [['ResponseCode' => '1001', 'Response' => [[]]], ['successfulResponse' => false]],
    'Bill Manager' => [['resmsg' => 'Success', 'rescode' => '200'], ['successfulResponse' => true]],
    'Bill Manager, refused' => [['resmsg' => 'Conflict', 'rescode' => '409'], ['successfulResponse' => false]],
    'B2B express checkout' => [['code' => '0', 'status' => 'USSD Initiated Successfully'], ['status' => 'USSD Initiated Successfully', 'successfulResponse' => true]],
    'QR code' => [['ResponseCode' => 'AG_1', 'QRCode' => 'x'], ['successfulResponse' => true]],
    'not a result' => [['ResultCode' => '200'], ['successfulResult' => false]],
]);

it('keeps the reason Bill Manager gives for a refusal', function (): void {
    Http::swap(new Factory);
    Http::fake(['*oauth*' => Http::response(['access_token' => 'token']), '*' => Http::response(['Status_Message' => 'already paid', 'rescode' => '409'], 409)]);

    expect(bill_manager()->cancel('1')->all())->toMatchArray(['statusMessage' => 'already paid', 'hasErrors' => true, 'errorCode' => '409', 'absoluteSuccess' => false]);
});

it('adds new endpoints to a config that was published before them, and keeps what is in it', function (): void {
    config(['mpesa.endpoints' => ['b2c' => 'mpesa/b2c/v3/paymentrequest']]);

    (new MpesaArtisanServiceProvider(app()))->register();

    expect(config('mpesa.endpoints.b2c'))->toBe('mpesa/b2c/v3/paymentrequest')
        ->and(config('mpesa.endpoints.standing_order'))->toBe('standingorder/v1/createStandingOrderExternal');
});
