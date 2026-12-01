<?php

namespace App\Models;

use App\Enums\Bank;
use App\Enums\WebhookStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookCall extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bank',
        'raw_body',
        'status',
        'batch_id',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'bank' => Bank::class,
            'status' => WebhookStatus::class,
        ];
    }

    public function lines(): array
    {
        return preg_split('/\R/', trim($this->raw_body));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
