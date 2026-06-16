<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentRequest extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $fillable = [
        'user_id', 'approved_by', 'amount_local', 'currency_local',
        'amount_eur', 'exchange_rate', 'exchange_rate_source',
        'exchange_rate_fetched_at', 'description', 'status',
        'rejection_reason', 'approved_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_local'            => 'decimal:2',
            'amount_eur'              => 'decimal:2',
            'exchange_rate'           => 'decimal:6',
            'exchange_rate_fetched_at'=> 'datetime',
            'approved_at'             => 'datetime',
            'expires_at'              => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
