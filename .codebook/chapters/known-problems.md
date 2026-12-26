---
title: Known problems
summary: Looks right, and does something else.
kind: reference
needs: [one-payment, shops-and-keys]
---

| What | What really happens |
|---|---|
| `b2c()->useConsumerKeyPair(true)` | Has no effect. [B2C](src/Services/B2C.php#B2C.preload) always uses the payment pair |
| `stk()->phoneNumber('0712345678')` | Is sent as it is, and Safaricom refuses it. Call `sanitise_phone_number()` first |
| `MPESA_ENVIRONMENT=Sandbox` | Is live. Only `sandbox`, in small letters, is not |
| `transaction_status()` without an id | Is sent. Safaricom refuses it |

## Phone numbers

```codebook
show: src/Support/SanitisePhoneNumber.php#SanitisePhoneNumber.index
focus: ValidatePhoneNumber
```

Each pipe takes away one thing at the **start**. What is left must be nine digits. Spaces are refused.

## A balance is one number per account

```codebook
show: src/Helpers/mpesa.php#parse_account_balance
focus: $highest
```

Safaricom gives four amounts for each account. This keeps the highest, or the lowest when none is above zero. So of an account with money on hold you see the total, not what can be spent.
