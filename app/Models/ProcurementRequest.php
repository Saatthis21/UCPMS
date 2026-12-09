<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProcurementRequest extends Model
{
    protected $primaryKey = 'procurement_request_id';

    protected $fillable = [
        'ptj_id',
        'user_id',
        'request_title',
        'request_description',
        'estimated_amount',
        'budget_reservation_amount',

        // PTJ quotation proposal
        'proposed_quotation_id',
        'selection_justification',

        // KJ-approved quotation
        'selected_quotation_id',
        'approved_amount',

        'request_status',
    ];

    protected $casts = [
        'estimated_amount' => 'decimal:2',
        'budget_reservation_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
    ];

    /**
     * Department that owns the request.
     */
    public function ptjDepartment(): BelongsTo
    {
        return $this->belongsTo(
            PtjDepartment::class,
            'ptj_id',
            'ptj_id'
        );
    }

    /**
     * PTJ staff who created the request.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }

    /**
     * Requested procurement items.
     */
    public function items(): HasMany
    {
        return $this->hasMany(
            RequestItem::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /**
     * Vendor quotations for this request.
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(
            VendorQuotation::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /**
     * AI quotation evaluation.
     */
    public function aiRecommendation(): HasOne
    {
        return $this->hasOne(
            AiRecommendation::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /**
     * Approval history.
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(
            Approval::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /** The official JKSH B record (higher-value Direct Purchases only). */
    public function jkshBDecision(): HasOne
    {
        return $this->hasOne(JkshBDecision::class, 'procurement_request_id', 'procurement_request_id');
    }

    /**
     * Generated Local Order.
     */
    public function localOrder(): HasOne
    {
        return $this->hasOne(
            LocalOrder::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /**
     * Procurement audit records.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(
            AuditLog::class,
            'procurement_request_id',
            'procurement_request_id'
        );
    }

    /**
     * Quotation proposed by PTJ Staff.
     *
     * This does not mean the quotation
     * has received KJ approval.
     */
    public function proposedQuotation(): BelongsTo
    {
        return $this->belongsTo(
            VendorQuotation::class,
            'proposed_quotation_id',
            'quotation_id'
        );
    }

    /**
     * Quotation selected during KJ approval.
     *
     * Existing relationship preserved for
     * compatibility with current modules.
     */
    public function selectedQuotation(): BelongsTo
    {
        return $this->belongsTo(
            VendorQuotation::class,
            'selected_quotation_id',
            'quotation_id'
        );
    }
}
