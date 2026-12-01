# 0010. Verify webhook signatures

## Context

The webhook address is public, and it contains a user ID that is easy to guess.
Without a check, anyone could post fake payments. The challenge does not describe
how a bank proves who it is, so the format below is our assumption.

## Decision

- The bank sends `X-Signature: t={unix time},v1={hash}`.
- The hash is HMAC-SHA256 of `{time}.{raw body}` with a secret for each bank.
- The endpoint checks it on the raw body, before saving anything, and compares
  with `hash_equals`.
- A request is rejected with `401` if the hash is wrong, the time differs by more
  than 5 minutes, or the bank has no secret configured.

## Alternatives considered

- **No check:** anyone who knows or guesses a user ID can add money.
- **A static token:** it does not protect the body, and a captured token works forever.
- **IP allow-list:** bank addresses can change, and it does not protect the body.

## Consequences

- Each bank needs a secret in the environment.
- A bank that retries later must sign the request again.
- The user ID in the address is not signed. A captured request could be sent to
  another user within 5 minutes. Transactions already saved would be ignored
  (ADR 0006).
