<?php

namespace App\Console\Commands;

use App\Enums\WebhookStatus;
use App\Jobs\FinishWebhook;
use App\Jobs\ProcessWebhook;
use App\Models\WebhookCall;
use Illuminate\Bus\Batch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;

class SweepWebhooks extends Command
{
    protected $signature = 'webhooks:sweep {--minutes=10 : How long before a webhook counts as stuck}';

    protected $description = 'Recover stuck webhooks and fix their status';

    public function handle(): int
    {
        if (Cache::has('webhooks:paused')) {
            $this->info('Webhook processing is paused. Nothing to do.');

            return self::SUCCESS;
        }

        $stuckBefore = now()->subMinutes((int) $this->option('minutes'));

        WebhookCall::whereNot('status', WebhookStatus::Processed)
            ->select('id', 'status', 'batch_id', 'updated_at')
            ->chunkById(500, function ($webhookCalls) use ($stuckBefore) {
                foreach ($webhookCalls as $webhookCall) {
                    $this->sweep($webhookCall, $stuckBefore->greaterThan($webhookCall->updated_at));
                }
            });

        return self::SUCCESS;
    }

    private function sweep(WebhookCall $webhookCall, bool $isStuck): void
    {
        if ($webhookCall->status === WebhookStatus::Pending) {
            if ($isStuck) {
                ProcessWebhook::dispatch($webhookCall->id);
                $this->info("Webhook {$webhookCall->id}: queued again.");
            }

            return;
        }

        $batch = $webhookCall->batch_id ? Bus::findBatch($webhookCall->batch_id) : null;

        if ($batch !== null && $this->hasFinished($batch)) {
            FinishWebhook::dispatchSync($webhookCall->id);

            return;
        }

        $neverStarted = $batch === null || $batch->totalJobs === 0;

        if ($webhookCall->status === WebhookStatus::Processing && $neverStarted && $isStuck) {
            $webhookCall->update(['status' => WebhookStatus::Pending, 'batch_id' => null]);
            ProcessWebhook::dispatch($webhookCall->id);
            $this->info("Webhook {$webhookCall->id}: restarted.");
        }
    }

    private function hasFinished(Batch $batch): bool
    {
        return $batch->totalJobs > 0 && $batch->pendingJobs === count($batch->failedJobIds);
    }
}
