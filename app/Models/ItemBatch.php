<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemBatch extends Model
{
    use HasFactory;

    protected $table = 'item_batches';

    protected $fillable = [
        'item_id',
        'batch_code',
        'stock',
        'initial_stock',
        'expired_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'expired_date' => 'date',
        'stock' => 'integer',
        'initial_stock' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_batch_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('stock', '>', 0)->where('status', 'active');
    }

    public function scopeExpiringSoon(Builder $query, int $days = 90): Builder
    {
        return $query->active()
            ->whereNotNull('expired_date')
            ->whereBetween('expired_date', [Carbon::today(), Carbon::today()->addDays($days)]);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->active()
            ->whereNotNull('expired_date')
            ->where('expired_date', '<', Carbon::today());
    }

    public function isExpired(): bool
    {
        if (! $this->expired_date) {
            return false;
        }

        return $this->expired_date->copy()->startOfDay()->lt(Carbon::today());
    }

    public function isExpiringSoon(int $days = 90): bool
    {
        if (! $this->expired_date || $this->isExpired()) {
            return false;
        }

        $daysUntil = Carbon::today()->diffInDays($this->expired_date->copy()->startOfDay(), false);

        return $daysUntil >= 0 && $daysUntil <= $days;
    }

    public function getDaysUntilExpirationAttribute(): ?int
    {
        if (! $this->expired_date) {
            return null;
        }

        return (int) Carbon::today()->diffInDays($this->expired_date, false);
    }

    public function getFormattedExpiredDateAttribute(): string
    {
        if (! $this->expired_date) {
            return 'Tidak ada ED';
        }

        return $this->expired_date->translatedFormat('d/m/Y');
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }

        if ($this->isExpired()) {
            return 'Expired';
        }

        if ($this->isExpiringSoon(90)) {
            return 'Mendekati ED ('.abs($this->days_until_expiration).' hari)';
        }

        return 'Aktif';
    }
}
