<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingReschedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'original_date',
        'original_time',
        'requested_date',
        'requested_time',
        'reason',
        'status',
    ];

    protected $casts = [
        'original_date' => 'date',
        'requested_date' => 'date',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
