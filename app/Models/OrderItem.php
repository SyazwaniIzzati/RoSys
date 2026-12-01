<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'order_items';

    protected $primaryKey = 'order_item_id';

    protected $fillable = [
        'order_id',
        'flower_id',
        'customisation_id',
        'item_type',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Orders::class,
            'order_id',
            'order_id'
        );
    }

    public function flower(): BelongsTo
    {
        return $this->belongsTo(
            Flowers::class,
            'flower_id',
            'flower_id'
        );
    }

    public function bouquetCustomisation(): BelongsTo
    {
        return $this->belongsTo(
            BouquetCustomisation::class,
            'customisation_id',
            'customisation_id'
        );
    }
}
