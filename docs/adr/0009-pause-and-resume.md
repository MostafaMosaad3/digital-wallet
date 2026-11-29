# 0009. Pause and resume ingestion

## Context

The app must be able to stop processing webhooks without dropping incoming ones.

## Decision

- `webhooks:pause` and `webhooks:resume` commands.
- The pause flag is stored in Laravel's cache with no expiry, under the key
  `webhooks:paused`.
- While paused, the endpoint still saves webhooks and replies `202`, but does not
  queue them.
- Only the coordinator job checks the flag. If paused, it leaves the webhook
  `pending` and stops.
- A batch that has already started finishes normally.
- Resume removes the flag and queues all `pending` webhooks.

## Alternatives considered

- **Chunk jobs also check the flag and go back to the queue:** pausing is
  immediate, but each return uses one of the job's retries.
- **Stop the queue workers:** not visible in the app and easy to forget.
- **A settings table:** survives a cache clear, but adds a table for one flag.

## Consequences

- Pausing stops new webhooks from starting, not a batch already running.
- No job wastes retries while paused.
- The sweeper also skips its work while paused (ADR 0008).
- `php artisan cache:clear` removes the flag and resumes processing.
