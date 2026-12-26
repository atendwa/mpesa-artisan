# Release Notes

## v1.0.2 - 2026-12-26

- The access token is kept for most of its hour (`MPESA_CACHE_TTL`, 3300 seconds), one per driver and key pair. It was fetched again for almost every request.
- Requests carry the right time. The minutes held the month, and the password could be a second later than the timestamp.
- `Route::callback()` works without a CSRF token on Laravel 13 too.
- `b2b_express_checkout()` sends its request; it always stopped at "Request Ref I D field is required".
- `business_buy_goods()` sends `BusinessBuyGoods`, not `BusinessPayBill`.
- The address 196.201.213.44 in the whitelist had a space in it. Correct it in a published `config/mpesa.php` as well.

## v1.0.1 - 2026-12-09

- Static analysis of the tests, and `@throws` declared. No change in behaviour.

## v1.0.0 - 2024-06-04
Initial release of Mpesa Artisan.
