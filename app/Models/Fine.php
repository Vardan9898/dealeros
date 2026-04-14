<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    protected $fillable = [
        'stock_id',
        'plate',
        'fine_type',
        'date_issued',
        'amount',
        'due_date',
        'reference',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_issued' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
