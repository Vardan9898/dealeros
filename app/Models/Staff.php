<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    protected $table = 'staff';

    protected $fillable = [
        'name',
        'role',
        'pay_type',
        'rate',
        'phone',
        'owed',
        'paid',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'owed' => 'decimal:2',
        'paid' => 'decimal:2',
    ];

    public function wagePayments(): HasMany
    {
        return $this->hasMany(WagePayment::class);
    }
}
