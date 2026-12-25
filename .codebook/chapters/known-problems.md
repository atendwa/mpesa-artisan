---
title: Known problems
summary: Looks right, and does something else.
kind: reference
needs: [one-payment, shops-and-keys]
---

Each of these was tried, with requests that were not really sent.

| What | What really happens |
|---|---|
| `b2b_express_checkout()` | Always throws "Request Ref I D field is required". The field is filled as `RequestRefID` and looked for as `requestRefID` |
| `business_buy_goods()` | Sends the command `BusinessPayBill`, the same as `business_pay_bill()` |
| `transaction_status()->tillNumber()` | Has no effect. The type sent is always 4, a short code |
| `MPESA_DRIVER` in the settings | Has no effect. Without `driver()`, the driver is always `default` |
| `Route::callback()` on Laravel 13 | See [the answer comes later](the-answer-comes-later.md) |
| One allowed address, `196. 201.213.44` | Holds a space, so callbacks from there are refused |
| The README: `partyB()` is optional, `buyGoods` is the default | `partyB()` is required, and the default is paybill |

## The time has no minutes

```codebook
show: src/Helpers/core.php#fetch_timestamp
focus: YmdHms
```

`m` is the month. At 05:47 in March the request says 05:03. It works all the same, because the password is made with the same wrong time.

But it is read twice, once for the field and once for [the password](src/Support/API/Password.php#Password.generate). If a second passes in between, the two differ
and Safaricom refuses the request. One value, used for both, solves both problems.

## The token is asked for every time

```codebook
show: src/Concerns/Core/Driver.php#Driver.useConsumerKeyPair
focus: Cache::forget
```

The token is kept for 50 seconds, but every request calls this method first, which throws it away. So each payment makes two calls. All drivers also
share one key in the cache, so whoever removes `Cache::forget` alone sends the token of one shop with the request of another.

## Phone numbers

```codebook
show: src/Pipes/RemoveCountryCode.php#RemoveCountryCode.handle
focus: str_replace
```

This removes **every** `254`, so `254712254678` becomes too short and is refused. `0712254678` works. And `phoneNumber()` does not clean a number by itself: call
`sanitise_phone_number()` first. It accepts no spaces.

The setting `sanitise_phone_number` is not read anywhere.
