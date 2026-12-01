<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Models\WebhookCall;
use App\Parsers\BankParserFactory;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProcessWebhookChunk implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [5, 30];

    public function __construct(
        public int $webhookCallId,
        public int $startLine,
        public int $endLine,
    ) {}

    public function handle(BankParserFactory $factory): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $webhookCall = WebhookCall::findOrFail($this->webhookCallId);

        try {
            $rows = $this->rows($webhookCall, $factory);
        } catch (InvalidArgumentException $e) {
            $this->fail($e);

            return;
        }

        DB::transaction(fn () => Transaction::insertOrIgnore($rows));
    }

    private function rows(WebhookCall $webhookCall, BankParserFactory $factory): array
    {
        $parser = $factory->make($webhookCall->bank);
        $lines = array_slice($webhookCall->lines(), $this->startLine - 1, $this->endLine - $this->startLine + 1);
        $now = now();
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $transaction = $parser->parse($line);

            $rows[] = [
                'webhook_call_id' => $webhookCall->id,
                'reference' => $transaction->reference,
                'signature' => Transaction::signatureFor($webhookCall->bank, $transaction->reference),
                'amount' => $transaction->amount,
                'transaction_date' => $transaction->date->format('Y-m-d'),
                'metadata' => $transaction->metadata === [] ? null : json_encode($transaction->metadata, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }
}
