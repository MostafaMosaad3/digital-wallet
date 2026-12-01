<?php

namespace Tests\Feature;

use App\Enums\WebhookStatus;
use App\Jobs\ProcessWebhook;
use App\Models\WebhookCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProcessWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_1000_transactions_in_chunks(): void
    {
        $webhookCall = $this->webhook($this->lines(1, 1000));
        DB::enableQueryLog();

        $seconds = Benchmark::measure(fn () => ProcessWebhook::dispatchSync($webhookCall->id)) / 1000;
        $inserts = collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'into "transactions"'));

        $this->assertLessThan(5, $seconds);
        $this->assertCount(2, $inserts);
        $this->assertDatabaseCount('transactions', 1000);
        $this->assertSame(WebhookStatus::Processed, $webhookCall->fresh()->status);
        $this->assertDatabaseHas('job_batches', ['id' => $webhookCall->fresh()->batch_id, 'total_jobs' => 2]);
    }

    public function test_duplicate_transactions_have_no_effect(): void
    {
        $first = $this->webhook([...$this->lines(1, 600), ...$this->lines(1, 10)]);
        $second = $this->webhook($this->lines(1, 10));

        ProcessWebhook::dispatchSync($first->id);
        ProcessWebhook::dispatchSync($first->id);
        ProcessWebhook::dispatchSync($second->id);

        $this->assertDatabaseCount('transactions', 600);
        $this->assertDatabaseCount('job_batches', 2);
        $this->assertSame(WebhookStatus::Processed, $second->fresh()->status);
    }

    public function test_an_invalid_line_fails_only_its_chunk(): void
    {
        $lines = $this->lines(1, 1000);
        $lines[700] = 'not a transaction';
        $webhookCall = $this->webhook($lines);

        ProcessWebhook::dispatchSync($webhookCall->id);

        $this->assertDatabaseCount('transactions', 500);
        $this->assertSame(WebhookStatus::PartiallyFailed, $webhookCall->fresh()->status);
    }

    private function webhook(array $lines): WebhookCall
    {
        return WebhookCall::factory()->create(['raw_body' => implode("\n", $lines)]);
    }

    private function lines(int $from, int $to): array
    {
        return array_map(fn (int $number) => "156,50//REF{$number}//20250615", range($from, $to));
    }
}
