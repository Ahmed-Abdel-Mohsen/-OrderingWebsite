<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'address_id',
        'coupon_id',
        'delivery_user_id',
        'status',
        'subtotal',
        'delivery_fee',
        'discount',
        'total',
        'payment_method',
        'payment_status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function deliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function latestPaymentTransaction(): HasOne
    {
        return $this->hasOne(PaymentTransaction::class)->latestOfMany();
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeStatus(Builder $query, ?string $status): void
    {
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeDateRange(Builder $query, ?string $from, ?string $to): void
    {
        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeKitchenQueue(Builder $query): void
    {
        $query->whereIn('status', [
            OrderStatus::Confirmed->value,
            OrderStatus::Preparing->value,
        ])->orderBy('created_at');
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeDeliveryActive(Builder $query, int $userId): void
    {
        $query->where('delivery_user_id', $userId)
            ->whereIn('status', [
                OrderStatus::ReadyForDelivery->value,
                OrderStatus::OutForDelivery->value,
            ])
            ->orderBy('created_at');
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeDeliveredBy(Builder $query, int $userId): void
    {
        $query->where('delivery_user_id', $userId)
            ->where('status', OrderStatus::Delivered->value)
            ->latest();
    }

    public function isCancellable(): bool
    {
        return ! in_array($this->status, [
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
        ], true);
    }
}
