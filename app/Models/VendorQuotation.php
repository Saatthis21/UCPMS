<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorQuotation extends Model
{
    protected $primaryKey = 'quotation_id';

    protected $fillable = [
        'procurement_request_id',
        'vendor_id',
        'quotation_reference_number',
        'quotation_date',
        'total_amount',
        'quotation_file_path',
        'ssm_certificate_path',
        'mof_certificate_path',
        'bank_statement_path',
        'warranty_period',
        'delivery_lead_time',
        'payment_terms',
    ];

    protected $casts = [
        'quotation_date' => 'date',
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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(
            Vendor::class,
            'vendor_id',
            'vendor_id'
        );
    }
}