<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'item_id',
        'item_type',
        'item_name_snapshot',
        'item_sku_snapshot',
        'quantity',
        'unit_price',
        'discount_amount',
        'subtotal',
        'assigned_staff_id',
        'points_earned',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'points_earned' => 'integer',
    ];

    /**
     * Parent order relationship.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Original Item master reference (treatment/product).
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    /**
     * Specific doctor/beautician staff assigned to this treatment.
     */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'assigned_staff_id');
    }

    /**
     * Check if this item is a medical or beauty treatment.
     */
    public function isTreatment(): bool
    {
        return $this->item_type === 'treatment';
    }

    /**
     * Check if this item is a physical skincare product.
     */
    public function isProduct(): bool
    {
        return $this->item_type === 'product';
    }
}
