# 0003. Pass data between layers with DTOs

## Context

Parsers, jobs and the XML builder exchange data. Plain arrays hide typos and
missing fields until runtime.

## Decision

Use immutable (`readonly`) DTOs:

- `ParsedTransaction`: reference, amount in minor units, bank date, metadata.
- `TransferData`: the details needed to build the payment XML.

Each value is validated in one place:

- The bank parsers validate incoming lines. `ParsedTransaction` only carries the
  result.
- `TransferData` validates the payment details when created: required fields, a
  positive amount and a valid date.

Code that receives a DTO can trust it and does not check again.

## Alternatives considered

- **Arrays:** no type checks, and the expected shape is not documented.
- **Eloquent models:** tie parsing to the database.

## Consequences

- Parsers and the XML builder can be tested without a database.
- Invalid data fails early, at a clear point.
