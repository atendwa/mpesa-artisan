---
title: Adding a service, and releasing
summary: The pattern to follow, and what an application notices.
kind: reference
needs: [one-payment]
---

```codebook
show: src/Services/STKQuery.php#STKQuery
focus: use API
focus: $required
```

This is the smallest complete one. Copy it.

1. The address goes in `config/mpesa.php` under `endpoints`.
2. The class goes in `src/Services`, with the traits for the fields it shares with others.
3. A function in `src/Helpers/services.php` and a method in [Daraja](src/Core/Daraja.php#Daraja).
4. `$required` must hold **exactly** the names used in `fillPayload`, capitals too.
5. A test with `Http::fake()` that sends it once and compares the fields.

Safaricom spells some names wrong, such as `Occassion` and `RecieverIdentifierType`. Keep them so.

`BillManager` in `src/Services/Todo` is empty and is not offered to anyone.

## Releasing

Work goes to `main` with a pull request. CI runs only the tests. Push a tag such as `v1.0.2`, and Packagist reads it by itself.

An application keeps its own copy of `config/mpesa.php`. A corrected address or a new endpoint in the package does not reach it, so say it in the release notes.

## Where to start

A safe first task: let [RemoveCountryCode](src/Pipes/RemoveCountryCode.php#RemoveCountryCode) remove `254` only at the start of a number, with a test for `254712254678`.
