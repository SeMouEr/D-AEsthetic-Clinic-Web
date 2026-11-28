<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'direction',
        'affects_tier',
        'tier_points_amount',
        'type',
        'source',
        'description',
        'created_by',
        'idempotency_key',
        'policy_snapshot',
        'reference_id',
        'created_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'affects_tier' => 'boolean',
        'tier_points_amount' => 'integer',
        'policy_snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
