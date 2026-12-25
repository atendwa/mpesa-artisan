---
title: What it is
summary: One class for each service of Daraja, all built in the same way.
kind: introduction
---

Daraja is the interface of Safaricom to M-Pesa. This package sends requests to it from Laravel, and reads what comes back. It keeps **nothing**: no
payment is stored, no request is repeated. That is the work of the application.

| Word | Meaning |
|---|---|
| STK push | A payment request that appears on the customer's phone |
| C2B, B2C, B2B | Who pays whom: customer to business, business to customer, business to business |
| Short code | The number of a till or paybill |
| Initiator | The user at Safaricom in whose name money is sent, reversed or looked up |
| Driver | One set of keys and short codes in `config/mpesa.php` |

## Where to go

| You want to change | Go to |
|---|---|
| One service, such as the STK push | Its class in `src/Services` |
| What all services do | [API](src/Concerns/Core/API.php#API) |
| How answers are read | [ParseResponse](src/Support/ParseResponse.php#ParseResponse) |
| What is allowed to call back | [IPWhitelist](src/Core/IPWhitelist.php#IPWhitelist) |
| Short functions such as `stk()` | `src/Helpers/services.php` |

## Run it here

```bash
composer install
vendor/bin/pest
vendor/bin/phpstan analyse
```

`composer.json` asks only for PHP and OpenSSL, but the code needs Laravel. There is almost nothing tested yet. So try a change with Laravel's `Http::fake()`, or in Safaricom's sandbox with sandbox keys.

```list
of: commands
mpesa-artisan:install: Replaces config/mpesa.php and config/directory.php without asking. Never run it a second time in an application that changed them.
```

```list
of: models
MpesaTransaction: Not used. The models and migrations are the start of a log that was never finished, and the migrations are not loaded.
```

```list
of: providers
```

```list
of: middleware
```
