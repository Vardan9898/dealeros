<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Investor extends Model
{
    protected $fillable = [
        'name',
        'initial_balance',
        'capital_returned',
        'total_balance',
        'purchased',
        'total_profit',
        'available',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'capital_returned' => 'decimal:2',
        'total_balance' => 'decimal:2',
        'purchased' => 'decimal:2',
        'total_profit' => 'decimal:2',
        'available' => 'decimal:2',
    ];

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
