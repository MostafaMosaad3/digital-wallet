# 0001. Receive webhooks through an inbox

## Context

Banks send webhooks that we must not lose. Processing can be slow, can fail, and
must be possible to pause without dropping new webhooks. Banks may also resend a
webhook if they do not get our reply in time.

## Decision

Use the **Inbox** pattern:

1. The endpoint validates the request and saves the raw body in `webhook_calls`
   with status `pending`.
2. Only after the save succeeds does it queue processing and reply `202 Accepted`.
   While ingestion is paused, it saves and replies but does not queue (ADR 0009).
3. If the save fails, it replies with a `5xx` error, so the bank retries.
4. Processing always reads from the saved row, never from the request.
5. A `webhooks:replay {id}` command processes a saved webhook again from its raw
   body, for example after a parser fix. It sets the webhook back to `pending` and
   queues it like a new one.

## Alternatives considered

- **Process inside the request:** slow replies, and a crash loses the webhook.
- **Queue the payload without saving it:** if the queue fails or is cleared, the webhook is lost, and it cannot be replayed later.

## Consequences

- No webhook is lost once we reply `202`.
- Raw bodies are kept, so a webhook can be replayed after a parser fix.
- Replay is safe because transactions that were already saved are ignored the
  second time (ADR 0006).
- If queuing fails after the save, the sweeper queues the webhook later (ADR 0008).
- Pausing stops processing, not receiving.
- We assume the bank retries on a `5xx` reply.
