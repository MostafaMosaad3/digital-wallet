<?php

namespace Database\Factories;

use App\Enums\Bank;
use App\Enums\WebhookStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookCallFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bank' => Bank::Acme,
            'raw_body' => '156,50//202506159000001//20250615',
            'status' => WebhookStatus::Pending,
        ];
    }
}
