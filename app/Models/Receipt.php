<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    protected $fillable = [
        'stock_id',
        'plate',
        'category',
        'amount',
        'notes',
        'image_path',
        'processed',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
