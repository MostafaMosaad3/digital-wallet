<?php

namespace App\Models;

use App\Enums\Bank;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'webhook_call_id',
        'reference',
        'signature',
        'amount',
        'transaction_date',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_date' => 'date',
            'metadata' => 'array',
        ];
    }

    public static function signatureFor(Bank $bank, string $reference): string
    {
        return hash('sha256', $bank->value.'|'.$reference);
    }

    public function webhookCall(): BelongsTo
    {
        return $this->belongsTo(WebhookCall::class);
    }
}
