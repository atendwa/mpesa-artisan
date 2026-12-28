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

Two are different. A standing order answers when the customer **agrees** to it: nothing is paid yet. A payment for an invoice, or straight to your pay bill, holds no
result at all, because it is only sent when somebody paid. There `successful()` is false.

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

`Route::callback()` adds that check, and switches off the check of forms (CSRF), because Safaricom has no token to send.

The class of that check has a new name in Laravel 13, so both names are listed. Version 1.0.1 and older only know the old one: there, a callback in `routes/web.php` is refused with 419 on Laravel 13.

```quiz
ask: You write the route with `Route::post()` in `routes/web.php`, not with `Route::callback()`. Customers pay, but the application never hears of it. Why?
right: The check of forms is still on, so Safaricom gets 419
wrong: Safaricom only calls addresses that start with `/api`
wrong: The route accepts only GET requests
why: The group `web` asks for a form token. Only `Route::callback()` leaves that out, and it adds the check of addresses too.
```
