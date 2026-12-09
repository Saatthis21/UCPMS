<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalOrderItem extends Model
{
    protected $primaryKey = 'local_order_item_id';

    protected $fillable = [
        'request_item_id', 'item_name', 'item_description', 'quantity',
        'unit_price', 'line_total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function localOrder(): BelongsTo
    {
        return $this->belongsTo(LocalOrder::class, 'local_order_id', 'local_order_id');
    }

    public function requestItem(): BelongsTo
    {
        return $this->belongsTo(RequestItem::class, 'request_item_id', 'request_item_id');
    }
}
