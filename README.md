# atendwa/mpesa-artisan

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/mpesa-artisan/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/mpesa-artisan)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/mpesa-artisan/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/mpesa-artisan)
[![Release](https://img.shields.io/packagist/v/atendwa/mpesa-artisan?label=release&color=007EC6)](https://packagist.org/packages/atendwa/mpesa-artisan)
[![License](https://img.shields.io/packagist/l/atendwa/mpesa-artisan?label=license&color=97CA00)](https://github.com/atendwa/mpesa-artisan/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/mpesa-artisan/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/mpesa-artisan/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/mpesa-artisan/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/mpesa-artisan/actions/workflows/quality.yml)

M-Pesa for Laravel: STK push, C2B, B2C, B2B, standing orders, invoices, reversals, balances and callbacks through the Daraja API of Safaricom.

```php
$answer = stk()
    ->phoneNumber(sanitise_phone_number('0712345678'))
    ->partyB('600000')
    ->amount(150)
    ->reference('INV-1')
    ->description('Shoes')
    ->post();

$answer->get('successfulResponse'); // Safaricom accepted the request
$answer->get('checkoutRequestID');  // keep this, to find the payment again
```

The package sends requests and reads answers. It stores nothing: keeping payments is up to your application.

## Requirements

- PHP 8.3 with OpenSSL
- Laravel 12 or 13
- An app on the [Daraja portal](https://developer.safaricom.co.ke), for its keys

## Installation

```bash
composer require atendwa/mpesa-artisan
php artisan mpesa-artisan:install
```

The second command publishes `config/mpesa.php` and `config/directory.php`. It keeps files you already have, unless you add `--force`.

## Configuration

```bash
MPESA_ENVIRONMENT=sandbox
MPESA_CONSUMER_KEY=
MPESA_CONSUMER_SECRET=
MPESA_BUSINESS_SHORTCODE=
MPESA_PASSKEY=
MPESA_DEFAULT_CALLBACK=https://example.com/mpesa/callback

# to pay out, reverse, or ask for a balance or a status
MPESA_INITIATOR_NAME=
MPESA_SECURITY_CREDENTIAL=
MPESA_DEFAULT_TIMEOUT_URL=https://example.com/mpesa/timeout

# to pay out (B2C)
MPESA_PAYMENT_CONSUMER_KEY=
MPESA_PAYMENT_CONSUMER_SECRET=
MPESA_PAYMENT_SHORTCODE=
```

> [!WARNING]
> Every `MPESA_ENVIRONMENT` other than `sandbox` is live, and moves real money.

`MPESA_SECURITY_CREDENTIAL` is the **plain** password of the initiator. The package encrypts it with Safaricom's certificate.

| Setting | Default | Meaning |
|---|---|---|
| `MPESA_DRIVER` | `default` | the driver used when you name none |
| `USE_IP_WHITELIST` | `true` | whether callbacks are only taken from the addresses in `whitelisted_ips` |
| `MPESA_CACHE_ENABLED`, `MPESA_CACHE_TTL` | `true`, `3300` | whether, and for how many seconds, an access token is kept. Safaricom's own limit is 3600 |
| `MPESA_CONNECT_TIMEOUT`, `MPESA_TIMEOUT` | `10`, `30` | seconds to wait for a connection, and for the answer |

Addresses of the API are under `endpoints` in the config. Change one to use another version of it. One that is missing from your copy keeps its default.

### Several businesses

A driver is one business. Copy `default` under `drivers` in `config/mpesa.php`, keep all its keys, and name it:

```php
stk()->driver('web-store')->amount(5);
```

Each driver has two pairs of keys. The `consumer` pair goes with the `business` short code, the `payment` pair with the `payment` short code. Every service uses the
consumer pair unless you call `useConsumerKeyPair(false)`. B2C always uses the payment pair.

## Usage

Each service has a function, and a method on the `Daraja` facade: `stk()` is `Daraja::stk()`.

| Function | Does | Must be given |
|---|---|---|
| `stk()` | asks a customer to pay, on their phone | `phoneNumber`, `partyB`, `amount`, `reference`, `description` |
| `stk_query()` | asks what became of an STK push | `checkoutRequestID` |
| `register_c2b_urls()` | registers where payments to your short code are reported | `confirmationUrl`, `validationUrl` |
| `b2c()` | pays a customer | `partyB`, `amount`, `remarks`, `occasion` |
| `business_pay_bill()` | pays the pay bill of a business | `partyA`, `partyB`, `amount`, `reference` |
| `business_buy_goods()` | pays the till of a business | `partyA`, `partyB`, `amount`, `reference` |
| `b2b_express_checkout()` | asks a business to pay, on its phone | `primaryShortCode`, `receiverShortCode`, `amount`, `reference`, `requestRefID`, `partnerName` |
| `tax_remittance()` | pays tax to KRA | `partyA`, `partyB`, `amount`, `reference` |
| `transaction_status()` | looks up a transaction | `partyA`, and `transactionID` or `originatorConversationID` |
| `account_balance()` | asks for the balance of a short code | `partyA` |
| `reversal()` | gives a payment back | `transactionID`, `receiverParty`, `amount` |
| `dynamic_qr()` | makes a QR code to pay with | `merchantName`, `reference`, `amount`, `creditPartyIdentifier` |
| `b2c_top_up()` | moves money to the short code you pay customers from | `partyA`, `partyB`, `amount`, `reference` |
| `standing_order()` | asks a customer to pay regularly (Ratiba) | `name`, `phoneNumber`, `amount`, `reference`, `description`, `between` |
| `bonga()` | asks a customer to pay with Bonga points | `phoneNumber`, `amount`, `reference` |

End with `post()`. When something required is empty, it throws an `InvalidArgumentException` and sends nothing. The rest has a default you can replace: `callbackUrl`,
`timeoutUrl`, `initiator`, `remarks`, `occasion`, `shortCode`.

Some services come in kinds:

```php
stk()->buyGoods();                      // a till; payBill() is the default
b2c()->salaryPayment();                 // or promotionPayment(); businessPayment() is the default
dynamic_qr()->paybill();                // or withdrawFromAgent(), sendMoney(), sendToBusiness(); buyGoods() is the default
register_c2b_urls()->cancelled();       // when your validation address does not answer; completed() is the default
transaction_status()->tillNumber();     // what partyA is: msisdn() or organisationShortCode(), the default
business_pay_bill()->requester($phone); // the customer you pay for, if there is one
b2c()->pochi();                         // to a Pochi la Biashara account
standing_order()->every(Frequency::Weekly)->buyGoods(); // payBill() and Frequency::Monthly are the defaults
```

`b2c()->originatorConversationID($id)` sends an id of your own, so that Safaricom refuses the same payment twice. Version 3 of B2C asks for one: set
`MPESA_B2C_ENDPOINT=mpesa/b2c/v3/paymentrequest`. A payment to Pochi gets a new id when you give none.

### Questions, invoices and past payments

These send at once, without `post()`:

```php
bonga()->points(100);                                  // how many points an amount costs

mpesa_lookup()->business('600000');                    // its name; call tillNumber() first for a till
mpesa_lookup()->customer($phone);                      // the name, partly hidden
mpesa_lookup()->idNumber($phone, $idNumber);           // status is 'true' when they belong together
mpesa_lookup()->simSwap($phone);                       // lastSwapDate
mpesa_lookup()->registrationDate($phone);              // msisdnRegistrationDate

pull_transactions()->register('0722000000');           // once for each short code
pull_transactions()->all(now()->subDay(), now());      // every payment, by receipt; throws when a page fails
pull_transactions()->between(now()->subDay(), now(), offset: 0); // one page of 10, in response.0

bill_manager()->optIn('shop@example.com', '0722000000'); // once for each short code
bill_manager()->invoice($invoice);                     // or several: invoice($first, $second)
bill_manager()->cancel('INV-1');                       // or several
bill_manager()->reconcile($payment);
```

An invoice is an array with the names Safaricom uses: `externalReference`, `billedFullName`, `billedPhoneNumber`, `billedPeriod`, `invoiceName`, `dueDate`,
`accountReference`, `amount`, and `invoiceItems` if you want. Safaricom must turn most of these services on for your short code first.

### The answer

`post()` returns a collection with the fields of Safaricom in camel case, and:

| Key | Meaning |
|---|---|
| `successfulResponse` | the request was accepted. **Nobody has paid yet**. False too when nothing was found, or an ID does not match |
| `successfulResult` | the payment itself succeeded. Only in answers that hold a result, such as that of `stk_query()` |
| `absoluteSuccess` | both |
| `hasErrors`, `errorDefinition` | whether it was refused, with the `cause` and a `solution` from `config/directory.php` |

When Safaricom sends an error page instead of an answer, `hasErrors` is true and `errorCode` is the HTTP status. When it does not answer in time, a
`ConnectionException` is thrown. In both cases the payment may still have gone through: ask with `transaction_status()` before you send it again.

`query_directory('1032')` explains a code by itself.

### Callbacks

Safaricom reports the result to your callback address. `Route::callback()` makes a POST route without the CSRF check, which only Safaricom's addresses may call:

```php
use Atendwa\MpesaArtisan\Http\Requests\MpesaCallbackRequest;

Route::callback('/mpesa/callback', [PaymentController::class, 'store']);

public function store(MpesaCallbackRequest $request)
{
    $result = $request->fetchResponse(); // without its wrapping, for STK, B2C and the others
    $isPaid = $request->successful();

    $result->get('checkoutRequestID');
}
```

Two callbacks are different. One about a standing order says that the customer agreed, not that anything was paid. One about an invoice, or a payment straight to your
pay bill, is only sent when somebody paid: it holds no result, so `successful()` is false.

Compare the amount with what you asked for, and expect the same callback twice. The address is the only proof of who calls, so behind a proxy, trust only your own.

### Phone numbers and balances

```php
sanitise_phone_number('0712345678');    // 254712345678, also from 712345678 and +254712345678
parse_account_balance($accountBalance); // ['workingAccount' => '700000.00', ...]
```

`phoneNumber()` sends what you give it, so clean a number first. It throws an exception unless nine digits are left after the country code.

## Extending

For an endpoint the package does not have, write a class with the `API` trait. It brings the token, the driver, the check of required fields and `post()`:

```php
use Atendwa\MpesaArtisan\Concerns\Core\API;
use Atendwa\MpesaArtisan\Concerns\Utilities\Reference;

class Refund
{
    use API;
    use Reference;

    protected array $required = ['refundReference'];

    protected function endpoint(): string
    {
        return 'v1/refunds/request';
    }

    protected function preload(): void {}

    protected function fillPayload(): void
    {
        $this->payload->push(['refundReference' => $this->reference]);
    }
}
```

In your tests, use `Http::fake()`: every request goes through Laravel's HTTP client.

## Testing

```bash
composer test
composer quality   # Pint, Rector, Sloppy, PHPStan and Pest
```

How it works inside is in the [Codebook](https://github.com/atendwa/codebook) under `.codebook`.

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/mpesa-artisan/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/mpesa-artisan/blob/develop/LICENSE.md).
