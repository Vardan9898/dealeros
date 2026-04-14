<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRecord extends Model
{
    protected $table = 'service_records';

    protected $fillable = [
        'stock_id',
        'plate',
        'model',
        'service_type',
        'service_date',
        'mileage',
        'stamps',
        'ref',
        'notes',
        'photo_path',
    ];

    protected $casts = [
        'service_date' => 'date',
        'mileage' => 'integer',
        'stamps' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
