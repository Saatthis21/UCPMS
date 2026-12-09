<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JkshBDecision extends Model
{
    protected $table = 'jksh_b_decisions';
    protected $primaryKey = 'jksh_b_decision_id';

    protected $fillable = [
        'procurement_request_id',
        'recorded_by_user_id',
        'selected_quotation_id',
        'decision_reference',
        'decision_date',
        'committee_decision',
        'decision_remarks',
        'supporting_pdf_path',
        'verification_status',
        'verified_by_user_id',
        'verified_at',
        'verification_remarks',
    ];

    protected $casts = [
        'decision_date' => 'date',
        'verified_at' => 'datetime',
    ];

    public function procurementRequest(): BelongsTo
    {
        return $this->belongsTo(ProcurementRequest::class, 'procurement_request_id', 'procurement_request_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id', 'user_id');
    }

    public function selectedQuotation(): BelongsTo
    {
        return $this->belongsTo(VendorQuotation::class, 'selected_quotation_id', 'quotation_id');
    }
}
