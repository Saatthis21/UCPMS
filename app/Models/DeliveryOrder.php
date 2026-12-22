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
        'invoice_reference',
        'ir_number',
        'voucher_approved_by',
        'voucher_approved_at',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'vendor_rating' => 'integer',
        'voucher_details' => 'array',
        'paid_at' => 'datetime',
        'invoice_verified_at' => 'datetime',
        'voucher_approved_at' => 'datetime',
    ];

    public function invoiceVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invoice_verified_by', 'user_id');
    }

    public function voucherApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voucher_approved_by', 'user_id');
    }

    public function hasCurrentVoucher(): bool
    {
        $voucher = $this->voucher_details ?? [];
        return $this->invoice_verification_status === 'Verified'
            && $this->invoice_verified_by && $this->invoice_verified_at
            && filled($this->ir_number) && filled($this->invoice_reference)
            && filled($this->voucher_file_path)
            && ($voucher['generation_mode'] ?? null) === 'finance_direct'
            && !empty($voucher['confirmed_at']) && !empty($voucher['prepared_by_user_id'])
            && ($voucher['ir_number'] ?? null) === $this->ir_number
            && ($voucher['invoice_reference'] ?? null) === $this->invoice_reference;
    }

    public function hasApprovedVoucher(): bool
    {
        $voucher = $this->voucher_details ?? [];
        return $this->hasCurrentVoucher()
            && $this->voucher_approved_by && $this->voucher_approved_at
            && (int) $this->voucher_approved_by !== (int) $voucher['prepared_by_user_id']
            && (int) ($voucher['approved_by_user_id'] ?? 0) === (int) $this->voucher_approved_by
            && ($voucher['approved_at'] ?? null) === $this->voucher_approved_at->toDateTimeString();
    }

    public function scopePreparedVoucher($query)
    {
        return $query->where('invoice_verification_status', 'Verified')
            ->whereNotNull('invoice_verified_by')->whereNotNull('invoice_verified_at')
            ->whereNotNull('invoice_reference')->whereNotNull('ir_number')
            ->whereNotNull('voucher_file_path')
            ->where('voucher_details->generation_mode', 'finance_direct')
            ->whereNotNull('voucher_details->confirmed_at')
            ->whereNotNull('voucher_details->prepared_by_user_id')
            ->whereColumn('invoice_reference', 'voucher_details->invoice_reference')
            ->whereColumn('ir_number', 'voucher_details->ir_number');
    }

    public function scopeReadyForPayment($query)
    {
        return $query->preparedVoucher()
            ->whereNotNull('voucher_approved_by')->whereNotNull('voucher_approved_at')
            ->whereColumn('voucher_approved_by', '!=', 'voucher_details->prepared_by_user_id')
            ->whereColumn('voucher_approved_by', 'voucher_details->approved_by_user_id')
            ->whereColumn('voucher_approved_at', 'voucher_details->approved_at');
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