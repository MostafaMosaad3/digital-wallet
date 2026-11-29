# 0007. Failed chunks and webhook statuses

## Context

A chunk can fail because a line is invalid or because of a temporary error such as
a deadlock. We need to know which webhooks finished, which failed, and how to
recover them.

## Decision

- If any line in a chunk is invalid, the chunk job fails and nothing from that
  chunk is saved. Its database transaction rolls back.
- An invalid line fails the job straight away, with no automatic retries, because
  retrying gives the same result. Its exception message includes the line number.
- Temporary errors, such as deadlocks, are retried automatically with backoff.
- Failed chunks stay in `failed_jobs` and are retried with
  `queue:retry-batch {batch_id}` after the cause is fixed. The job reads its lines
  from the saved raw body, so the retry runs with the fixed code.
- Webhook statuses: `pending`, `processing`, `processed`, `partially_failed`, `failed`.
- The batch's `finally()` callback sets the final status:

| Result                         | Status             |
|--------------------------------|--------------------|
| No failed chunk jobs           | `processed`        |
| Every chunk job failed         | `failed`           |
| Some chunk jobs failed         | `partially_failed` |

## Alternatives considered

- **Save the valid lines and record invalid ones separately:** users get more
  payments sooner, but it needs an extra table and its own replay.

## Consequences

- One invalid line holds back the valid lines in the same chunk until the retry.
  Other chunks are not affected.
- A retry cannot save anything twice, because of the signature (ADR 0006).
- After a successful retry, the sweeper (ADR 0008) updates the status.
