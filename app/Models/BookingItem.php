<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    use HasFactory;

    protected $table = 'booking_items';

    protected $fillable = [
        'booking_id',
        'item_id',
        'item_type',
        'item_name_snapshot',
        'quantity',
        'price',
        'duration_minutes',
        'points_earned',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'duration_minutes' => 'integer',
        'points_earned' => 'integer',
    ];

    public function isTreatment(): bool
    {
        return ($this->item_type ?? 'treatment') === 'treatment';
    }

    public function isProduct(): bool
    {
        return ($this->item_type ?? '') === 'product';
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class, 'item_id');
    }
}
