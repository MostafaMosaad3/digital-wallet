# 0004. Process webhooks in independent parallel chunks

## Context

A webhook can contain many transactions (the challenge mentions 1,000). We want
large webhooks processed quickly, and one failure must not block the rest.

## Decision

Each webhook is processed as one Laravel **job batch** of independent chunk jobs,
tracked only by Laravel's `job_batches` table. We do not add our own chunks table.

1. A **coordinator job** claims the webhook by changing it from `pending` to
   `processing` in one atomic update, so only one coordinator can win.
2. It splits the lines into ranges and dispatches one **chunk job** per range in a
   batch with `allowFailures()`. Each job receives `webhook_id`, `start_line` and
   `end_line`.
3. It saves the batch's `batch_id` on `webhook_calls` in the batch's `before()`
   callback. Laravel runs it after creating the batch and before adding any jobs,
   and deletes the batch if it fails, so no job runs without a saved `batch_id`.
4. Each chunk job:
   - reads only its own lines from the saved raw body,
   - runs in its own database transaction,
   - has its own retries, and is safe to run again,
   - does not depend on any other chunk.
5. The batch's `finally` step queues a `FinishWebhook` job, which has its own
   retries. It sets the final status (ADR 0007) from `total_jobs` and the number of
   `failed_job_ids`. It does not use `failed_jobs`, because Laravel does not lower
   that count when a retried job succeeds.

Chunks run **in parallel** when several queue workers are running.

## Alternatives considered

- **One job per webhook:** simple, but one failure stops the whole webhook and large webhooks are slow.
- **One transaction for the whole webhook:** a single bad line or deadlock rolls back everything.
- **Our own `webhook_chunks` table:** keeps permanent per-chunk history, but duplicates
  what `job_batches` already tracks and must be kept in sync with it.

## Consequences

- A successful chunk stays saved even when another chunk fails.
- Failed chunks are retried with `php artisan queue:retry-batch {batch_id}`, while
  they are still in `failed_jobs`.
- To process a whole webhook again, for example after a parser fix, use the replay
  command from ADR 0001. It creates a new batch, and the new `batch_id` replaces the old one.
- `job_batches` is updated after the chunk's database transaction commits. If a worker
  crashes in between, the job runs again; this is safe because inserting the same
  transaction twice has no effect (ADR 0006).
- Old batches are removed by `queue:prune-batches`, so long-term history comes from
  `webhook_calls` and `transactions`, not from `job_batches`.
- Parallelism needs several workers; with one worker, chunks run one at a time.
- Parallel chunks can deadlock; chunk jobs retry with backoff.
- Parallel safety is tested with real workers on MySQL, not with the sync queue.
- `finally` does not run again after a retried chunk succeeds, so the sweeper
  updates the status (ADR 0008).
