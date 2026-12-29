# Changelog

All notable changes to `atendwa/mpesa-artisan` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.3.0] - 2026-12-29

### Added

- `b2c()->pochi()` pays a Pochi la Biashara account, and `b2c()->originatorConversationID()` sends an id of your own.
- `b2c_top_up()`, `standing_order()` for Ratiba and `bonga()` for Lipa na Bonga.
- `pull_transactions()` for payments you may have missed, with `all()` for every page of a period, and `bill_manager()` for invoices.
- `mpesa_lookup()`: the name of a business or customer, whether an ID number belongs to a phone number, its last SIM swap and its registration date.
- A callback about a standing order is read like the others.

### Fixed

- `successfulResponse` is now there after `b2b_express_checkout()`, and true for a QR code whose response code starts with `AG_`.
- An endpoint that is missing from your published `config/mpesa.php` keeps its default.
- When Daraja refuses the kept access token, a new one is fetched and the request is sent once more.
- A refused token is no longer taken for a success in the lookups of a SIM swap and a registration date, which Daraja answers with status 223.

## [1.2.0] - 2026-12-27

### Added

- `MPESA_CONNECT_TIMEOUT` and `MPESA_TIMEOUT` set how long to wait for Safaricom: 10 and 30 seconds, as before.

### Fixed

- An error page from Safaricom gives `hasErrors`, with the HTTP status as `errorCode`. It came back without any error before.

## [1.1.0] - 2026-12-26

### Added

- `mpesa-artisan:install --force`, to replace the config files you have.
- `b2c()` pays from the payment short code of the driver when you give no `partyA()`.

### Changed

- PHP 8.3 and Laravel 12 or 13 are required, and `composer.json` says so.
- `mpesa-artisan:install` keeps config files that are there already. It replaced them without asking.
- A phone number with anything but digits is refused. Only its length was checked.

### Fixed

- `MPESA_DRIVER` is used. Without `driver()`, the driver was always `default`. **If you have it set, check that it names the right driver.**
- `transaction_status()` sends the type you choose with `msisdn()` or `tillNumber()`. It always sent a short code.
- `sanitise_phone_number()` takes numbers with `254` further on, such as 0712254678 written as 254712254678.
- A response code of `00000000`, or the number 0, counts as successful.
- `query_directory()` finds codes with a dot, such as `400.003.01`. So `errorDefinition` explains them.
- `business_pay_bill()` and `business_buy_goods()` no longer ask for `requester()`, which Safaricom does not require.
- The certificates are read from the package itself, so your vendor folder may be anywhere.
- An initiator password that is too long to encrypt throws an exception that says so.
- A callback in an unknown form no longer ends in an error.

### Removed

- The setting `sanitise_phone_number`, which nothing read. Call `sanitise_phone_number()` yourself, as before.
- The models `MpesaTransaction`, `MpesaPayload` and `MpesaResponse`, with their migrations, and the empty `BillManager`. The migrations were never loaded or published, so
  there were no tables behind them.

## [1.0.2] - 2026-12-26

- The access token is kept for most of its hour (`MPESA_CACHE_TTL`, 3300 seconds), one per driver and key pair. It was fetched again for almost every request.
- Requests carry the right time. The minutes held the month, and the password could be a second later than the timestamp.
- `Route::callback()` works without a CSRF token on Laravel 13 too.
- `b2b_express_checkout()` sends its request; it always stopped at "Request Ref I D field is required".
- `business_buy_goods()` sends `BusinessBuyGoods`, not `BusinessPayBill`.
- The address 196.201.213.44 in the whitelist had a space in it. Correct it in a published `config/mpesa.php` as well.

## [1.0.1] - 2026-12-09

- Static analysis of the tests, and `@throws` declared. No change in behaviour.

## [1.0.0] - 2024-06-04
Initial release of Mpesa Artisan.
