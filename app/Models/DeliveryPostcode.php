<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPostcode extends Model
{
    protected $table = 'delivery_postcodes';

    protected $primaryKey = 'delivery_postcode_id';

    protected $fillable = [
        'postcode',
        'delivery_zone_id',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(
            DeliveryZone::class,
            'delivery_zone_id',
            'delivery_zone_id'
        );
    }
}
