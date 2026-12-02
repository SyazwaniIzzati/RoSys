<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Orders extends Model
{
    protected $table = 'orders';

    protected $primaryKey = 'order_id';

    protected $fillable = [
        'user_id',
        'order_date',
        'order_status',
        'total_amount',
        'remarks',
        'payment_method',
        'payment_status',
        'delivery_address',
        'delivery_phone',
        'delivery_postcode',
        'delivery_fee',
        'deposit_amount',
        'paid_amount',
        'balance_amount',
        'cancellation_status',
        'cancellation_reason',
        'cancellation_admin_comment',
        'cancellation_requested_at',
        'cancellation_decided_at',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'total_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'cancellation_requested_at' => 'datetime',
        'cancellation_decided_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(
            OrderItem::class,
            'order_id',
            'order_id'
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            Payment::class,
            'order_id',
            'order_id'
        );
    }
}
