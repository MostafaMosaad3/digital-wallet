# 0008. Sweeper for stuck work

## Context

A webhook can get stuck: queuing fails after the inbox save, the coordinator
crashes after claiming it, or its status is not updated after a retry.

## Decision

A scheduled `webhooks:sweep` command runs every 5 minutes. It skips everything
while ingestion is paused (ADR 0009).

| Webhook state                                                   | Action                           |
|-----------------------------------------------------------------|----------------------------------|
| `pending` for more than 10 minutes                              | Queue it again                   |
| `processing` for more than 10 minutes and its batch never started | Set it back to `pending` and queue it |
| Not `processed`, and its batch has finished                     | Calculate its status again       |

A batch never started if there is no `batch_id`, the batch does not exist or it has
no jobs. A batch has finished when its pending jobs are only the failed ones.

The time limit is set with `--minutes`.

## Alternatives considered

- **Rely on manual commands only:** stuck webhooks stay unnoticed.

## Consequences

- Every saved webhook eventually reaches a final status.
- Queuing a webhook twice is safe, because only one coordinator can claim it.
- The status is correct after `queue:retry-batch`, even if `finally()` does not run again.
- The scheduler must be running (`schedule:work` locally, or a cron entry).
