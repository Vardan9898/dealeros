<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlySummary extends Model
{
    protected $table = 'monthly_summaries';

    protected $fillable = [
        'month',
        'label',
        'cars_sold',
        'revenue',
        'gross_profit',
        'net_profit',
        'expenses',
        'fuel',
    ];

    protected $casts = [
        'cars_sold' => 'integer',
        'revenue' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'net_profit' => 'decimal:2',
        'expenses' => 'decimal:2',
        'fuel' => 'decimal:2',
    ];
}
