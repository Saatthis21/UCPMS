<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryOrder extends Model
{
    protected $primaryKey = 'delivery_order_id';

    protected $fillable = [
        'local_order_id',
        'user_id',
        'do_number',
        'do_pdf_path',
        'invoice_pdf_path',
        'payment_status',
        'delivery_date',
        'vendor_rating',
        'delivery_comments',
        'delivery_order_status',
        'voucher_details',
        'voucher_file_path',
        'payment_evidence_path',
        'paid_at',
        'invoice_verification_status',
        'invoice_verified_by',
        'invoice_verified_at',
        'invoice_return_reason',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'vendor_rating' => 'integer',
        'voucher_details' => 'array',
        'paid_at' => 'datetime',
        'invoice_verified_at' => 'datetime',
    ];

    public function invoiceVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invoice_verified_by', 'user_id');
    }

    public function scopeReadyForPayment($query)
    {
        return $query->where('invoice_verification_status', 'Verified')
            ->whereNotNull('invoice_verified_by')
            ->whereNotNull('invoice_verified_at')
            ->whereNotNull('voucher_file_path')
            ->where('voucher_details->generation_mode', 'finance_direct');
    }

    public function localOrder(): BelongsTo
    {
        return $this->belongsTo(
            LocalOrder::class,
            'local_order_id',
            'local_order_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }
}