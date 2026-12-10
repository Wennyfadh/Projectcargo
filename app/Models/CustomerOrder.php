<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerOrder extends Model
{
    use HasFactory;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const PAYMENT_QRIS = 'QRIS';
    public const PAYMENT_VA = 'VIRTUAL_ACCOUNT';
    public const PAYMENT_STATUS_UNPAID = 'unpaid';
    public const PAYMENT_STATUS_PAID = 'paid';
    public const PAYMENT_STATUS_REFUNDED = 'refunded';
    public const PAYMENT_STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_number',
        'customer_id',
        'destination_location_id',
        'product_sku',
        'product_name',
        'quantity',
        'gross_weight_kg',
        'preferred_transport_mode',
        'unit_price_idr',
        'items_subtotal_idr',
        'shipping_cost_idr',
        'shipping_distance_km',
        'total_amount_idr',
        'payment_method',
        'payment_channel',
        'payment_code',
        'payment_status',
        'paid_at',
        'refunded_at',
        'refund_reference',
        'customer_notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'shipment_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'gross_weight_kg' => 'float',
            'unit_price_idr' => 'float',
            'items_subtotal_idr' => 'float',
            'shipping_cost_idr' => 'float',
            'shipping_distance_km' => 'float',
            'total_amount_idr' => 'float',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return $query;
        }

        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        return $query->whereRaw('0 = 1');
    }

    public function isPendingReview(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW;
    }
}
