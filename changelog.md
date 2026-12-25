# Release Notes

## Unreleased

- Requests carry the right time. The minutes held the month, and the password could be a second later than the timestamp.
- `Route::callback()` works without a CSRF token on Laravel 13 too.
- `b2b_express_checkout()` sends its request; it always stopped at "Request Ref I D field is required".
- `business_buy_goods()` sends `BusinessBuyGoods`, not `BusinessPayBill`.
- The address 196.201.213.44 in the whitelist had a space in it. Correct it in a published `config/mpesa.php` as well.

## v1.0.0 - 2024-06-04
Initial release of Mpesa Artisan.
