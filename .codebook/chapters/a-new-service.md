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

A question that is answered at once needs no `post()`. Use the trait [Asks](src/Concerns/Core/Asks.php#Asks), as [Lookup](src/Services/Lookup.php#Lookup) does.

Each family of requests has its own code for "accepted": `0`, `200`, `1000` or `4000`. [ParseResponse](src/Support/ParseResponse.php#ParseResponse) knows them. A new one goes there.

## Releasing

1. Work goes to `develop` with a pull request. Write what changed at the top of `CHANGELOG.md`, under the new version and its date.
2. A pull request from `develop` to `main`, merged with a merge commit. `release.yml` makes the tag and the release, and Packagist reads the tag by itself.

An application keeps its own copy of `config/mpesa.php`. [The provider](src/MpesaArtisanServiceProvider.php#MpesaArtisanServiceProvider.addMissingEndpoints) adds endpoints that are missing there. A corrected address does not reach it, so say that in the release notes.

## Where to start

A safe first task: let [SanitisePhoneNumber](src/Support/SanitisePhoneNumber.php#SanitisePhoneNumber) take a number with spaces, with a test for `0712 345 678`.
