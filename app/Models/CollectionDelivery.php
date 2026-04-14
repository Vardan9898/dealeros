<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionDelivery extends Model
{
    protected $table = 'collections_deliveries';

    protected $fillable = [
        'stock_id',
        'plate',
        'model',
        'type',
        'source',
        'date_won',
        'scheduled_date',
        'collection_date',
        'driver',
        'linked_plates',
        'address',
        'distance_note',
        'cost',
        'status',
        'days_pending',
        'notes',
    ];

    protected $casts = [
        'date_won' => 'date',
        'scheduled_date' => 'date',
        'collection_date' => 'date',
        'cost' => 'decimal:2',
        'days_pending' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
