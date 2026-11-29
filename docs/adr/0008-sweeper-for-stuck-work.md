# 0008. Sweeper for stuck work

## Context

A webhook can get stuck: queuing fails after the inbox save, the coordinator
crashes after claiming it, or its status is not updated after a retry.

## Decision

A scheduled `webhooks:sweep` command runs every 5 minutes. It skips everything
while ingestion is paused (ADR 0009).

| Webhook state                                        | Action                         |
|------------------------------------------------------|--------------------------------|
| `pending` for more than 10 minutes                   | Queue it again                 |
| `processing` with no `batch_id` for more than 10 minutes | Set it back to `pending`   |
| Any status whose batch has finished                  | Calculate its status again     |

Both time limits are configurable.

## Alternatives considered

- **Rely on manual commands only:** stuck webhooks stay unnoticed.

## Consequences

- Every saved webhook eventually reaches a final status.
- Queuing a webhook twice is safe, because only one coordinator can claim it.
- The status is correct after `queue:retry-batch`, even if `finally()` does not run again.
- The scheduler must be running (`schedule:work` locally, or a cron entry).
