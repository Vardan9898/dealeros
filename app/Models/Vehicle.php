<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $primaryKey = 'stock_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'stock_id',
        'plate',
        'model',
        'month',
        'date_acquired',
        'source',
        'investor_id',
        'purchase_price',
        'recon_cost',
        'total_cost',
        'status',
        'notes',
        'days_in_stock',
        'date_sold',
        'sold_price',
        'profit',
        'platform',
        'customer_name',
        'contact_info',
        'warranty',
        'invoice_number',
        'autoguard',
        'investor_share_pct',
        'investor_profit',
        'mp_profit',
        'at_status',
        'ig_status',
        'at_price',
        'at_mileage',
        'at_description',
        'year',
        'colour',
        'fuel',
        'transmission',
        'mileage',
        'website_listed',
        'autotrader_listed',
        'mot_expiry',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'recon_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'sold_price' => 'decimal:2',
        'profit' => 'decimal:2',
        'investor_profit' => 'decimal:2',
        'mp_profit' => 'decimal:2',
        'at_price' => 'decimal:2',
        'investor_share_pct' => 'decimal:2',
        'days_in_stock' => 'integer',
        'mileage' => 'integer',
        'at_mileage' => 'integer',
        'website_listed' => 'boolean',
        'autotrader_listed' => 'boolean',
    ];

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'stock_id');
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class, 'stock_id');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class, 'stock_id');
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class, 'stock_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'stock_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiclePhoto::class, 'stock_id');
    }

    public function atListings(): HasMany
    {
        return $this->hasMany(AtListing::class, 'stock_id');
    }

    public function igPosts(): HasMany
    {
        return $this->hasMany(IgPost::class, 'stock_id');
    }

    public function collectionsDeliveries(): HasMany
    {
        return $this->hasMany(CollectionDelivery::class, 'stock_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'stock_id');
    }

    public function savedInvoices(): HasMany
    {
        return $this->hasMany(SavedInvoice::class, 'stock_id');
    }
}
