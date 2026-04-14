<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedInvoice extends Model
{
    protected $table = 'saved_invoices';

    protected $fillable = [
        'stock_id',
        'invoice_number',
        'sale_price',
        'total_cost',
        'profit',
        'investor_profit',
        'investor_share_pct',
        'investor_name',
        'sale_date',
        'html',
    ];

    protected $casts = [
        'sale_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'profit' => 'decimal:2',
        'investor_profit' => 'decimal:2',
        'investor_share_pct' => 'decimal:2',
        'sale_date' => 'date',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
