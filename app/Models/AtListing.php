<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtListing extends Model
{
    protected $table = 'at_listings';

    protected $fillable = [
        'stock_id',
        'status',
        'price',
        'mileage',
        'description',
        'spec_items',
        'step',
    ];

    protected $casts = [
        'spec_items' => 'array',
        'price' => 'decimal:2',
        'mileage' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
