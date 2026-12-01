<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PauseWebhooks extends Command
{
    protected $signature = 'webhooks:pause';

    protected $description = 'Stop processing webhooks without dropping new ones';

    public function handle(): int
    {
        Cache::forever('webhooks:paused', true);

        $this->info('Webhook processing is paused.');

        return self::SUCCESS;
    }
}
