<?php

namespace App\Services;

use App\Models\ProcurementRequest;
use Illuminate\Support\Facades\Storage;

/** Eligibility for the verified JKSH B -> higher-value LO branch only. */
final class HigherValueLocalOrder
{
    public static function eligible(ProcurementRequest $request): bool
    {
        // This status was issued only after higher-value JKSH B verification.
        // Keep the original approval branch even if the committee's final
        // quotation is RM20,000 or less; do not redirect it to KJ LO approval.
        if ($request->request_status !== 'Approved_JKSH'
            || ProcurementValueClassifier::cents($request->estimated_amount) <= 0
            || ProcurementValueClassifier::cents($request->approved_amount ?? 0) <= 0
            || ProcurementValueClassifier::cents($request->estimated_amount)
                > ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS
            || ProcurementValueClassifier::cents($request->approved_amount ?? 0)
                > ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS
        ) {
            return false;
        }

        $request->loadMissing(['jkshBDecision', 'selectedQuotation']);
        $decision = $request->jkshBDecision;
        $quotation = $request->selectedQuotation;

        return $decision !== null
            && $decision->committee_decision === 'Approved'
            && $decision->verification_status === 'Verified'
            && $decision->verified_by_user_id !== null
            && $decision->verified_at !== null
            && $decision->supporting_pdf_path !== null
            && Storage::disk('local')->exists($decision->supporting_pdf_path)
            && $quotation !== null
            && $quotation->vendor !== null
            && (int) $quotation->procurement_request_id === (int) $request->getKey()
            && (int) $decision->selected_quotation_id === (int) $quotation->getKey()
            && ProcurementValueClassifier::cents($quotation->total_amount)
                === ProcurementValueClassifier::cents($request->approved_amount);
    }

    /** A higher-value PDF never goes on Laravel's public disk. */
    public static function isPrivatePdfPath(?string $path): bool
    {
        return $path !== null
            && str_starts_with($path, 'local_orders/higher_value/')
            && !str_contains($path, '..')
            && str_ends_with($path, '.pdf');
    }
}
