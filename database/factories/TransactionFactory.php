<?php

namespace Database\Factories;

use App\Enums\Bank;
use App\Models\Transaction;
use App\Models\WebhookCall;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        $reference = fake()->unique()->numerify('2025##########');

        return [
            'webhook_call_id' => WebhookCall::factory(),
            'reference' => $reference,
            'signature' => Transaction::signatureFor(Bank::Acme, $reference),
            'amount' => fake()->numberBetween(1, 1_000_000),
            'transaction_date' => fake()->date(),
            'metadata' => null,
        ];
    }
}
