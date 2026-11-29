# 0002. Parse each bank with Strategy and Factory

## Context

Each bank controls its own webhook format:

- **PayTech:** `{date}{amount}#{reference}#{key/value/...}`. Nothing separates the
  date from the amount; the date is the first 8 digits.
- **Acme:** `{amount}//{reference}//{date}`.

More banks may be added later.

## Decision

- **Strategy:** one `BankWebhookParser` interface, with one class per bank
  (`PayTechParser`, `AcmeParser`). Each turns one line into a `ParsedTransaction` DTO.
- **Factory:** a `BankParserFactory` returns the correct parser for a bank.
- The list of supported banks is a `Bank` enum, so an unknown bank is rejected at the endpoint.

## Alternatives considered

- **One parser with `if`/`switch` per bank:** grows with every bank and mixes formats together.

## Consequences

- Adding a bank means adding one parser class and registering it in the factory.
- Each parser is unit-tested on its own.
- Amounts are parsed from strings, never through floats.
