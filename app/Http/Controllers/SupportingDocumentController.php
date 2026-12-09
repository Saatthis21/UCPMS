<?php

namespace App\Http\Controllers;

use App\Models\VendorQuotation;
use App\Services\HigherValueSupportingDocuments;
use App\Services\ProcurementValueClassifier;
use Illuminate\Support\Facades\Storage;

class SupportingDocumentController extends Controller
{
    public function show(VendorQuotation $vendorQuotation, string $document)
    {
        $user = auth()->user();
        $request = $vendorQuotation->procurementRequest;

        if (!$user || !$request || !$user->is_active) {
            abort(403);
        }

        // PTJ: only their own RQ.  Verifier/KJ: only their PTJ department.
        $allowed = match ($user->role) {
            'ptj' => (int) $request->user_id === (int) $user->user_id
                && (int) $request->ptj_id === (int) $user->ptj_id,
            'verifier', 'kj' => (int) $request->ptj_id === (int) $user->ptj_id,
            'urus_setia', 'bendahari' =>
                $request->approved_amount !== null
                && in_array($request->request_status, [
                    'Approved_KJ', 'Pending_JKSH_Verification',
                    'Pending_JKSH_Correction', 'Approved_JKSH',
                    'Rejected_JKSH', 'Deferred_JKSH',
                ], true)
                && (
                    ProcurementValueClassifier::category(
                        $request->estimated_amount, $request->approved_amount
                    ) === 'higher'
                    // A verified JKSH B-approved request stays on the
                    // higher-value route even if the committee selects a
                    // quotation of RM20,000 or less.
                    || ($request->request_status === 'Approved_JKSH'
                        && $request->jkshBDecision?->committee_decision === 'Approved'
                        && $request->jkshBDecision?->verification_status === 'Verified')
                ),
            default => false,
        };
        abort_unless($allowed, 403);

        $column = HigherValueSupportingDocuments::DOCUMENT_FIELDS[$document] ?? null;
        abort_unless($column, 404);
        $path = $vendorQuotation->{$column};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response(
            $path,
            $document . '-' . $vendorQuotation->quotation_id . '.pdf',
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']
        );
    }
}
