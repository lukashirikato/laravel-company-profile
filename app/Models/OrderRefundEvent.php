<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderRefundEvent extends Model
{
    protected $fillable = [
        'order_id',
        'from_status',
        'to_status',
        'action',
        'amount',
        'notes',
        'actor',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'integer',
        'metadata' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
