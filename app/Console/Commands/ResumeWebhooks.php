<?php

namespace App\Console\Commands;

use App\Enums\WebhookStatus;
use App\Jobs\ProcessWebhook;
use App\Models\WebhookCall;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ResumeWebhooks extends Command
{
    protected $signature = 'webhooks:resume';

    protected $description = 'Resume processing and queue the pending webhooks';

    public function handle(): int
    {
        Cache::forget('webhooks:paused');

        $queued = 0;

        WebhookCall::where('status', WebhookStatus::Pending)
            ->select('id')
            ->chunkById(500, function ($webhookCalls) use (&$queued) {
                foreach ($webhookCalls as $webhookCall) {
                    ProcessWebhook::dispatch($webhookCall->id);
                    $queued++;
                }
            });

        $this->info("Webhook processing is resumed. Queued {$queued} pending webhooks.");

        return self::SUCCESS;
    }
}
