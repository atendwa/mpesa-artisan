---
title: Several shops, two pairs of keys
summary: Which keys and which short code a request really uses.
kind: concept
needs: [one-payment]
---

```codebook
show: config/mpesa.php
focus: 'consumer' =>
focus: 'payment' =>
focus: default_driver
```

A **driver** is one business. `stk()->driver('shop')` takes that set, and without `driver()` it is the one of `MPESA_DRIVER`. Each must have every key of the example, or
[ValidateDriver](src/Core/ValidateDriver.php#ValidateDriver) throws.

In a driver are two pairs of keys, because Safaricom gives other keys for paying out than for taking money.

| | Consumer pair | Payment pair |
|---|---|---|
| Used for | Everything else | B2C, always |
| Short code | `business` | `payment` |

The pair decides the short code too. `useConsumerKeyPair(false)` changes both.

> [!careful]
> [B2C](src/Services/B2C.php#B2C.preload) sets the pair itself, after you. `b2c()->useConsumerKeyPair(true)` has no effect.

## The token

```codebook
show: src/Services/AccessToken.php#AccessToken
```

Each driver and pair of keys has its own token in the cache, for `MPESA_CACHE_TTL` seconds. Safaricom's own limit is 3600, so stay under it.

> [!careful]
> After changing the keys of a driver, run `php artisan cache:clear`. Otherwise the token of the old keys is used for up to an hour.

## The initiator's password

Paying out, reversing and looking up need the initiator. [SecurityCredential](src/Support/API/SecurityCredential.php#SecurityCredential.generate) encrypts its password with
Safaricom's certificate, one for the sandbox and one for live. Put the **plain** password in the setting: a value that is already encrypted is encrypted again, and Safaricom refuses it.

The certificates are in `src/Storage/Certificates`. When Safaricom changes one, this package needs a release.

`environment` counts as live for every value except `sandbox`. A typing mistake there sends real requests.
