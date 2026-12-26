---
title: One payment
summary: What happens between stk()->post() and the phone of the customer.
kind: feature
needs: [what-it-is]
---

```codebook
show: src/Concerns/Core/API.php#API.post
focus: preload
focus: fillPayload
focus: validatePayload
```

Every service does these steps. It only fills in the parts that differ: `preload` puts defaults where the caller gave nothing, `fillPayload` names the fields as
Daraja wants them, and `$required` says which may not be empty.

An empty required field throws an exception **before** anything is sent.

## The request

```codebook
step: src/Services/STK.php#STK.preload | Callback address, short code, time and password
step: src/Services/STK.php#STK.fillPayload | The fields of an STK push
step: src/Core/DarajaClient.php#DarajaClient.fetchToken | Asks Safaricom for a token first
step: src/Core/DarajaClient.php#DarajaClient.initiate | Sends it
step: src/Support/ParseResponse.php#ParseResponse.index | Turns the answer into a collection
```

There is no time limit and no second try of its own: Laravel's defaults apply. If the connection breaks, you do not know whether the customer got the
request. Ask with `stk_query()` before you send another.

## What a good answer means

```codebook
show: src/Support/ParseResponse.php#ParseResponse.assertSuccess
focus: successfulResult
```

`successfulResponse` means that Safaricom **accepted the request**. It does not mean that somebody paid.

`absoluteSuccess` is true only when the answer also holds a result, as that of `stk_query()` does. After an STK push it is always false.

```quiz
ask: `stk()->post()` returns `successfulResponse` as true. What do you know?
right: The request was accepted. Whether the customer pays comes later
wrong: The customer has paid
wrong: The customer has seen the request, but not paid yet
why: The payment is reported to the callback address, or by `stk_query()`.
```
