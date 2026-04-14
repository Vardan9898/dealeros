<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Viewing extends Model
{
    protected $fillable = [
        'stock_id',
        'customer_name',
        'phone',
        'date',
        'time',
        'lead_source',
        'finance',
        'delivery',
        'notes',
        'status',
        'outcome',
    ];

    protected $casts = [
        'date' => 'date',
        'finance' => 'boolean',
        'delivery' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
