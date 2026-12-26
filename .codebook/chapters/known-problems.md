---
title: Known problems
summary: Looks right, and does something else.
kind: reference
needs: [one-payment, shops-and-keys]
---

Each of these was tried, with requests that were not really sent.

| What | What really happens |
|---|---|
| `transaction_status()->tillNumber()` | Has no effect. The type sent is always 4, a short code |
| `MPESA_DRIVER` in the settings | Has no effect. Without `driver()`, the driver is always `default` |

## Phone numbers

```codebook
show: src/Pipes/RemoveCountryCode.php#RemoveCountryCode.handle
focus: str_replace
```

This removes **every** `254`, so `254712254678` becomes too short and is refused. `0712254678` works. And `phoneNumber()` does not clean a number by itself: call
`sanitise_phone_number()` first. It accepts no spaces.

The setting `sanitise_phone_number` is not read anywhere.
