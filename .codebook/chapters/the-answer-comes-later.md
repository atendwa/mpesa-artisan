---
title: The answer comes later
summary: How Safaricom calls back, and who may do so.
kind: feature
needs: [one-payment]
---

```codebook
show: src/Http/Requests/MpesaCallbackRequest.php#MpesaCallbackRequest.parse
focus: stkCallback
focus: Result
```

Safaricom sends the result to the address in the request. The STK push and the other services wrap it differently. This class removes the wrapping, so
that `successful()` and `fetchResponse()` work for both.

It checks nothing else: no field is required, and nobody compares the amount with what was asked. The application must do that, and must expect the
same callback twice.

## Who may call

```codebook
show: src/Http/Middleware/AllowWhitelistedMpesaIps.php#AllowWhitelistedMpesaIps.handle
focus: request->ip()
```

Callbacks carry no signature. The address they come from is the only proof.

> [!security]
> Behind a proxy, `ip()` believes a header if the application trusts every proxy. Then anybody can pretend to be Safaricom. Trust only your own proxy.

## The route

```codebook
show: src/MpesaArtisanServiceProvider.php#MpesaArtisanServiceProvider.boot
focus: withoutMiddleware
```

`Route::callback()` adds that check and should switch off the check of forms (CSRF).

> [!careful]
> On Laravel 13 it does **not** switch it off, because the class that Laravel uses has a new name. In a file with the middleware `web`, such as `routes/web.php`, every
> callback is refused with 419. Until it is corrected, put the route in `routes/api.php`.

```quiz
ask: On Laravel 13, `Route::callback()` is in `routes/web.php`. Customers pay, but the application never hears of it. Why?
right: The CSRF check is still on, so Safaricom gets 419
wrong: Safaricom only calls addresses that start with `/api`
wrong: The route accepts only GET requests
why: The macro excludes `VerifyCsrfToken`, but the group `web` holds `PreventRequestForgery`.
```
