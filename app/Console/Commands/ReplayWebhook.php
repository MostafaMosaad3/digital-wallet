<?php

namespace App\Console\Commands;

use App\Enums\WebhookStatus;
use App\Jobs\ProcessWebhook;
use App\Models\WebhookCall;
use Illuminate\Console\Command;

class ReplayWebhook extends Command
{
    protected $signature = 'webhooks:replay {id}';

    protected $description = 'Process a saved webhook again from its raw body';

    public function handle(): int
    {
        $webhookCall = WebhookCall::find($this->argument('id'));

        if ($webhookCall === null) {
            $this->error('Webhook not found.');

            return self::FAILURE;
        }

        if ($webhookCall->status === WebhookStatus::Processing) {
            $this->error('This webhook is still processing.');

            return self::FAILURE;
        }

        $webhookCall->update(['status' => WebhookStatus::Pending, 'batch_id' => null]);

        ProcessWebhook::dispatch($webhookCall->id);

        $this->info("Webhook {$webhookCall->id} is queued again.");

        return self::SUCCESS;
    }
}
