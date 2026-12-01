<?php

namespace Tests\Feature;

use App\Enums\WebhookStatus;
use App\Jobs\ProcessWebhook;
use App\Models\WebhookCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pause_and_resume_queue_the_pending_webhooks(): void
    {
        Queue::fake();
        $pending = WebhookCall::factory()->create();
        WebhookCall::factory()->create(['status' => WebhookStatus::Processed]);

        $this->artisan('webhooks:pause')->assertSuccessful();
        $this->assertTrue(Cache::has('webhooks:paused'));

        $this->artisan('webhooks:resume')->assertSuccessful();
        $this->assertFalse(Cache::has('webhooks:paused'));

        Queue::assertPushed(ProcessWebhook::class, 1);
        Queue::assertPushed(ProcessWebhook::class, fn ($job) => $job->webhookCallId === $pending->id);
    }

    public function test_sweep_restarts_stuck_webhooks(): void
    {
        Queue::fake();
        $this->travel(-15)->minutes();
        $notQueued = WebhookCall::factory()->create();
        $crashed = WebhookCall::factory()->create(['status' => WebhookStatus::Processing]);
        $this->travelBack();
        WebhookCall::factory()->create();

        $this->artisan('webhooks:sweep')->assertSuccessful();

        Queue::assertPushed(ProcessWebhook::class, 2);
        $this->assertSame(WebhookStatus::Pending, $crashed->fresh()->status);
        $this->assertSame(WebhookStatus::Pending, $notQueued->fresh()->status);
    }

    public function test_sweep_fixes_the_status_after_a_successful_retry(): void
    {
        $webhookCall = WebhookCall::factory()->create(['raw_body' => 'not a transaction']);
        ProcessWebhook::dispatchSync($webhookCall->id);
        $this->assertSame(WebhookStatus::Failed, $webhookCall->fresh()->status);

        DB::table('job_batches')->update(['pending_jobs' => 0, 'failed_job_ids' => '[]']);
        $this->artisan('webhooks:sweep')->assertSuccessful();

        $this->assertSame(WebhookStatus::Processed, $webhookCall->fresh()->status);
    }
}
