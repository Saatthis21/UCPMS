<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalOrder extends Model
{
    protected $primaryKey = 'local_order_id';

    protected $fillable = [
        'procurement_request_id',
        'selected_quotation_id',
        'lo_number',
        'lo_date',
        'total_amount',
        'lo_file_path',
        'lo_status',
        'required_delivery_date',
        'document_details',
    ];

    protected $casts = [
        'lo_date' => 'date',
        'required_delivery_date' => 'date',
        'document_details' => 'array',
        'total_amount' => 'decimal:2',
    ];

    public function procurementRequest(): BelongsTo
    {
        return $this->belongsTo(
            ProcurementRequest::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    public function selectedQuotation(): BelongsTo
    {
        return $this->belongsTo(
            VendorQuotation::class,
            'selected_quotation_id',
            'quotation_id'
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(LocalOrderItem::class, 'local_order_id', 'local_order_id');
    }

    public function deliveryOrder(): HasOne
    {
        return $this->hasOne(
            DeliveryOrder::class,
            'local_order_id',
            'local_order_id'
        );
    }
}