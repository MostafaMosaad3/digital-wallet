<?php

namespace App\Jobs;

use App\Enums\WebhookStatus;
use App\Models\WebhookCall;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;

class ProcessWebhook implements ShouldQueue
{
    use Queueable;

    public const CHUNK_SIZE = 500;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $webhookCallId) {}

    public function handle(): void
    {
        if (Cache::has('webhooks:paused')) {
            return;
        }

        $claimed = WebhookCall::whereKey($this->webhookCallId)
            ->where('status', WebhookStatus::Pending)
            ->update(['status' => WebhookStatus::Processing]);

        if ($claimed === 0) {
            return;
        }

        $webhookCall = WebhookCall::findOrFail($this->webhookCallId);
        $totalLines = count($webhookCall->lines());
        $jobs = [];

        for ($start = 1; $start <= $totalLines; $start += self::CHUNK_SIZE) {
            $end = min($start + self::CHUNK_SIZE - 1, $totalLines);

            $jobs[] = new ProcessWebhookChunk($webhookCall->id, $start, $end);
        }

        $id = $webhookCall->id;

        Bus::batch($jobs)
            ->name("webhook-{$id}")
            ->allowFailures()
            ->before(static fn (Batch $batch) => WebhookCall::whereKey($id)->update(['batch_id' => $batch->id]))
            ->finally(static fn () => FinishWebhook::dispatch($id))
            ->dispatch();
    }
}
