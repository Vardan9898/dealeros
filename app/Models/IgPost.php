<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IgPost extends Model
{
    protected $table = 'ig_posts';

    protected $fillable = [
        'stock_id',
        'post_type',
        'caption',
        'hashtags',
        'schedule_date',
        'status',
        'photo_ids',
    ];

    protected $casts = [
        'photo_ids' => 'array',
        'schedule_date' => 'date',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'stock_id');
    }
}
