<?php

namespace Tests\Feature;

use App\Enums\WebhookStatus;
use App\Jobs\ProcessWebhook;
use App\Models\User;
use App\Models\WebhookCall;
use App\Webhooks\WebhookSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StoreWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret';

    private const BODY = "156,50//202506159000001//20250615\n10,00//202506159000002//20250615";

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.webhooks.secrets.acme' => self::SECRET]);
    }

    public function test_it_saves_the_raw_webhook_and_queues_it(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->sendWebhook("/webhooks/acme/{$user->id}")->assertStatus(202);

        $webhookCall = WebhookCall::sole();
        $this->assertSame($user->id, $webhookCall->user_id);
        $this->assertSame(self::BODY, $webhookCall->raw_body);
        $this->assertSame(WebhookStatus::Pending, $webhookCall->status);
        Queue::assertPushed(ProcessWebhook::class, fn ($job) => $job->webhookCallId === $webhookCall->id);
    }

    public function test_while_paused_it_saves_the_webhook_without_queueing_it(): void
    {
        Queue::fake();
        Cache::forever('webhooks:paused', true);
        $user = User::factory()->create();

        $this->sendWebhook("/webhooks/acme/{$user->id}")->assertStatus(202);

        $this->assertDatabaseCount('webhook_calls', 1);
        Queue::assertNothingPushed();
    }

    public function test_it_rejects_a_wrong_or_old_signature(): void
    {
        $user = User::factory()->create();
        $url = "/webhooks/acme/{$user->id}";

        $this->sendWebhook($url, WebhookSignature::sign(self::BODY, now()->getTimestamp(), 'wrong-secret'))
            ->assertUnauthorized();
        $this->sendWebhook($url, WebhookSignature::sign(self::BODY, now()->subMinutes(6)->getTimestamp(), self::SECRET))
            ->assertUnauthorized();

        $this->assertDatabaseCount('webhook_calls', 0);
    }

    private function sendWebhook(string $url, ?string $signature = null): TestResponse
    {
        $signature ??= WebhookSignature::sign(self::BODY, now()->getTimestamp(), self::SECRET);

        return $this->call('POST', $url, server: [
            'CONTENT_TYPE' => 'text/plain',
            'HTTP_X_SIGNATURE' => $signature,
        ], content: self::BODY);
    }
}
