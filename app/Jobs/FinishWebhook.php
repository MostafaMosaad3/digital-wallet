<?php

namespace App\Jobs;

use App\Enums\WebhookStatus;
use App\Models\WebhookCall;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;

class FinishWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 60];

    public function __construct(public int $webhookCallId) {}

    public function handle(): void
    {
        $webhookCall = WebhookCall::findOrFail($this->webhookCallId);
        $batch = Bus::findBatch((string) $webhookCall->batch_id);

        if ($batch === null) {
            return;
        }

        $failed = count($batch->failedJobIds);

        $status = match (true) {
            $failed === 0 => WebhookStatus::Processed,
            $failed === $batch->totalJobs => WebhookStatus::Failed,
            default => WebhookStatus::PartiallyFailed,
        };

        $webhookCall->update(['status' => $status]);
    }
}
