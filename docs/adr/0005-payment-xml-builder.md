# 0005. Build the payment XML with a Builder

## Context

Sending money only requires generating the bank's XML. Some tags are optional:

- `Notes` must not be present when there are no notes.
- `PaymentType` must only be present when it is not `99`.
- `ChargeDetails` must only be present when it is not `SHA`.

Sending to the bank and saving the transfer are out of scope.

## Decision

Use the **Builder** pattern: `PaymentXmlBuilder` builds the XML step by step, with
one step for each part (transfer info, sender, receiver, notes, payment type,
charge details) and a final `build()`.

- Each optional step applies its own rule, so the rules live in one place each.
- `build()` checks that the required steps were called, then writes the tags in the
  order of the sample.
- A small `PaymentXmlGenerator` (the Builder's *director*) takes a `TransferData`
  DTO and calls the steps. The DTO has already been validated (ADR 0003), so the
  builder does not validate values again.
- Write the XML with PHP's `XMLWriter`, which escapes special characters.
- Format the amount with two decimals and a dot (`177.39`), from minor units.
- Format the date like the sample: `2025-02-25 06:33:00+03`. PHP's built-in offset
  formats give `+03:00` or `+0300`, so this needs a small custom formatter. A
  timezone with minutes, such as `+05:30`, keeps its minutes.

## Alternatives considered

- **One `build(TransferData)` method:** simpler, but it is a serializer, not a
  Builder, and all optional-tag rules end up in one method.
- **String templates:** easy to forget escaping, and optional tags become messy.
- **DOMDocument:** works, but heavier than needed for writing only.

## Consequences

- Each optional-tag rule and the date format have their own tests.
- Output is compared against the sample XML in a test.
