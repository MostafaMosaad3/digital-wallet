# 0006. Detect duplicate transactions with a signature

## Context

Banks sometimes report the same transaction twice or more, which must have no
effect on the user's transactions. Parallel chunks, retries and replays can also
try to save the same transaction at the same moment.

## Decision

- Each transaction gets a `signature`: a SHA-256 hash of `bank` and `reference`.
  The reference is the bank's own ID, so the user is not part of it.
- `transactions.signature` has a unique index.
- Chunk jobs insert with `insertOrIgnore`, so a duplicate has no effect.
- The first saved transaction is kept. A later one with the same signature is
  ignored, even if its amount, date or user differs.

## Alternatives considered

- **Check in PHP before inserting:** two parallel jobs can both pass the check.
- **Replace the saved transaction:** a wrong resend could change a real payment.

## Consequences

- Retries, replays and resent webhooks are safe.
- The saved transaction is whichever committed first, not necessarily the earlier line.
