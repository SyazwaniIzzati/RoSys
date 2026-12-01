<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryZone extends Model
{
    protected $table = 'delivery_zones';

    protected $primaryKey = 'delivery_zone_id';

    protected $fillable = [
        'zone_name',
        'delivery_fee',
        'is_active',
    ];

    protected $casts = [
        'delivery_fee' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function postcodes(): HasMany
    {
        return $this->hasMany(
            DeliveryPostcode::class,
            'delivery_zone_id',
            'delivery_zone_id'
        );
    }
}
