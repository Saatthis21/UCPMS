<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JkshBDecision;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\VendorQuotation;
use App\Services\ProcurementValueClassifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JkshBController extends Controller
{
    /**
     * Higher-value classification already approved in UCPMS Part 2A.
     * A request is higher-value when MAX(estimate, KJ-selected quote) > RM20k.
     */
    private function isHigherValue(ProcurementRequest $procurement): bool
    {
        // Once JKSH B has independently verified a higher-value request, its
        // original routing is not undone merely because the final committee
        // quotation is RM20,000 or less. Do not re-route it to KJ's LO queue.
        if (in_array($procurement->request_status, [
            'Approved_JKSH', 'Rejected_JKSH', 'Deferred_JKSH',
        ], true) && $procurement->jkshBDecision()->exists()) {
            return true;
        }

        return $procurement->selected_quotation_id !== null
            && $procurement->approved_amount !== null
            && ProcurementValueClassifier::category(
                $procurement->estimated_amount,
                $procurement->approved_amount
            ) === 'higher';
    }

    private function eligibleQuery()
    {
        return ProcurementRequest::query()
            ->where(function ($query) {
                $query->where('estimated_amount', '>', 20000)
                    ->orWhere('approved_amount', '>', 20000);
            })
            ->whereNotNull('selected_quotation_id')
            ->whereNotNull('approved_amount')
            ->where('approved_amount', '>', 0)
            ->where('approved_amount', '<=', 50000)
            ->where('estimated_amount', '<=', 50000);
    }

    /** Urus Setia's incoming KJ-approved queue and returned corrections. */
    public function secretaryIndex(): View
    {
        $requests = $this->eligibleQuery()
            ->whereIn('request_status', [
                'Approved_KJ',
                'Pending_JKSH_Correction',
            ])
            ->with(['ptjDepartment', 'selectedQuotation.vendor', 'jkshBDecision'])
            ->orderBy('updated_at')
            ->paginate(15);

        return view('jksh-b.secretary-index', compact('requests'));
    }

    /** Legacy JKSH B URL redirects to the pre-existing Bendahari approval queue. */
    public function bendahariIndex(): RedirectResponse
    {
        return redirect()->route('bendahari.approvals.index');
    }

    public function show(ProcurementRequest $procurementRequest): View
    {
        abort_unless(
            Auth::user()?->role === 'urus_setia'
            && $this->isHigherValue($procurementRequest),
            403
        );

        // Never expose unrelated or not-yet-KJ-approved requests.
        abort_unless(in_array($procurementRequest->request_status, [
            'Approved_KJ', 'Pending_JKSH_Verification',
            'Pending_JKSH_Correction', 'Approved_JKSH',
            'Rejected_JKSH', 'Deferred_JKSH',
        ], true), 403);

        $procurementRequest->load([
            'ptjDepartment',
            'user',
            'selectedQuotation.vendor',
            'quotations.vendor',
            'jkshBDecision.recorder',
            'jkshBDecision.verifier',
            'jkshBDecision.selectedQuotation.vendor',
        ]);

        return view('jksh-b.show', compact('procurementRequest'));
    }

    /**
     * Official decision recorded by Urus Setia.
     * A record is NOT Bendahari authorization.
     */
    public function store(Request $request, ProcurementRequest $procurementRequest): RedirectResponse
    {
        abort_unless(Auth::user()?->role === 'urus_setia', 403);

        // The form has three distinct actions, but the database keeps the
        // established official decision values: Approved and Rejected.
        // An alternative vendor is still an Approved committee decision.
        $validated = $request->validate([
            'committee_decision' => [
                'required', Rule::in(['Approved', 'Approved_Alternative', 'Rejected']),
            ],
            'selected_quotation_id' => [
                'nullable', 'integer',
                'required_if:committee_decision,Approved_Alternative',
                'prohibited_unless:committee_decision,Approved_Alternative',
            ],
            'decision_reference' => ['required', 'string', 'max:100'],
            'decision_date' => ['required', 'date', 'before_or_equal:today'],
            'decision_remarks' => ['required', 'string', 'max:5000'],
            'supporting_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $path = null;
        try {
            // Store privately: never public disk, never a user-provided path.
            $path = $request->file('supporting_pdf')->store(
                'jksh-b/evidence/' . $procurementRequest->procurement_request_id,
                'local'
            );
            if (!$path) {
                abort(422, 'JKSH B evidence could not be stored.');
            }

            DB::transaction(function () use ($procurementRequest, $validated, $path) {
                $locked = ProcurementRequest::whereKey($procurementRequest->getKey())
                    ->lockForUpdate()->firstOrFail();

                abort_unless(
                    $this->isHigherValue($locked)
                    && in_array($locked->request_status, [
                        'Approved_KJ', 'Pending_JKSH_Correction',
                    ], true),
                    409,
                    'This request is not eligible for recording or resubmitting a JKSH B decision.'
                );

                // Require an actual KJ approval; not just a manually set status.
                abort_unless(
                    $locked->approvals()->where('approval_stage', 'KJ')
                        ->where('decision', 'Approved')->exists(),
                    409,
                    'A recorded KJ approval is required.'
                );

                // One current JKSH B record per request; only returned records may be revised.
                $record = JkshBDecision::where('procurement_request_id', $locked->getKey())
                    ->first();

                if ($locked->request_status === 'Approved_KJ') {
                    abort_if($record !== null, 409, 'JKSH B has already been recorded.');
                } else {
                    abort_unless(
                        $record !== null && $record->verification_status === 'Returned',
                        409,
                        'Only a Bendahari-returned record may be resubmitted.'
                    );
                }

                // Approved: preserve the KJ selection without asking the
                // secretary to select a vendor again. Approved_Alternative:
                // explicitly require a DIFFERENT quotation from this request.
                // Both actions are stored as official committee_decision=Approved.
                // Rejected: no quotation. Deferred is unavailable for new records.
                $selectionMode = $validated['committee_decision'];
                $officialDecision = $selectionMode === 'Rejected' ? 'Rejected' : 'Approved';
                $officialSelection = null;

                if ($selectionMode === 'Approved') {
                    $officialSelection = $locked->quotations()
                        ->where('quotation_id', $locked->selected_quotation_id)
                        ->first();
                    abort_unless($officialSelection, 422,
                        'The KJ-selected quotation is missing from this request.');
                    abort_unless(
                        ProcurementValueClassifier::cents($officialSelection->total_amount)
                            === ProcurementValueClassifier::cents($locked->approved_amount),
                        422,
                        'The KJ-approved quotation amount is inconsistent.'
                    );
                } elseif ($selectionMode === 'Approved_Alternative') {
                    abort_if(
                        (int) $validated['selected_quotation_id'] === (int) $locked->selected_quotation_id,
                        422,
                        'Committee alternative must differ from the KJ-selected quotation.'
                    );
                    $officialSelection = $locked->quotations()
                        ->where('quotation_id', $validated['selected_quotation_id'])
                        ->first();
                    abort_unless($officialSelection, 422,
                        'The committee-selected quotation must belong to this request.'
                    );
                }

                if ($officialSelection) {
                    abort_unless(
                        ProcurementValueClassifier::cents($officialSelection->total_amount) > 0
                        && ProcurementValueClassifier::cents($officialSelection->total_amount)
                            <= ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS,
                        422,
                        'The selected quotation must remain within the RM50,000 Direct Purchase limit.'
                    );
                }

                $oldEvidence = $record?->supporting_pdf_path;
                $data = [
                    'recorded_by_user_id' => Auth::id(),
                    'selected_quotation_id' => $officialSelection?->quotation_id,
                    'decision_reference' => $validated['decision_reference'],
                    'decision_date' => $validated['decision_date'],
                    'committee_decision' => $officialDecision,
                    'decision_remarks' => $validated['decision_remarks'],
                    'supporting_pdf_path' => $path,
                    'verification_status' => 'Pending',
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'verification_remarks' => null,
                ];

                if ($record) {
                    $record->update($data);
                } else {
                    JkshBDecision::create(array_merge(
                        ['procurement_request_id' => $locked->getKey()],
                        $data
                    ));
                }

                $locked->update(['request_status' => 'Pending_JKSH_Verification']);

                AuditLog::create([
                    'procurement_request_id' => $locked->getKey(),
                    'user_id' => Auth::id(),
                    'action' => $record ? 'JKSH B Decision Resubmitted' : 'JKSH B Decision Recorded',
                    'description' => 'Official JKSH B ' . $officialDecision
                        . ' decision recorded (' . match ($selectionMode) {
                            'Approved' => 'KJ-selected quotation accepted',
                            'Approved_Alternative' => 'alternative quotation selected by committee',
                            default => 'procurement rejected',
                        } . '; ref: ' . $validated['decision_reference']
                        . '). Official quotation ID: '
                        . ($officialSelection?->quotation_id ?? 'none')
                        . '. Submitted for independent Bendahari verification.'
                        . ($oldEvidence ? ' Previous evidence retained at ' . $oldEvidence . '.' : ''),
                ]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('urus_setia.jksh-b.index')
            ->with('success', 'Official JKSH B record submitted to Bendahari for verification.');
    }

    public function verify(ProcurementRequest $procurementRequest): RedirectResponse
    {
        abort_unless(Auth::user()?->role === 'bendahari', 403);

        DB::transaction(function () use ($procurementRequest) {
            $locked = ProcurementRequest::whereKey($procurementRequest->getKey())
                ->lockForUpdate()->firstOrFail();

            abort_unless(
                $this->isHigherValue($locked)
                && $locked->request_status === 'Pending_JKSH_Verification',
                409,
                'This decision is not pending Bendahari verification.'
            );

            $decision = JkshBDecision::where('procurement_request_id', $locked->getKey())
                ->lockForUpdate()->firstOrFail();
            abort_unless(
                $decision->verification_status === 'Pending'
                && (int) $decision->recorded_by_user_id !== (int) Auth::id()
                && $decision->supporting_pdf_path
                && Storage::disk('local')->exists($decision->supporting_pdf_path),
                409,
                'The decision or evidence is inconsistent; return it to Urus Setia.'
            );

            $officialSelection = null;
            if (in_array($decision->committee_decision, ['Approved', 'Deferred'], true)) {
                $officialSelection = $locked->quotations()
                    ->where('quotation_id', $decision->selected_quotation_id)
                    ->first();
                $sameAsKj = $officialSelection
                    && (int) $officialSelection->quotation_id === (int) $locked->selected_quotation_id;
                abort_unless(
                    $officialSelection
                    && ProcurementValueClassifier::cents($officialSelection->total_amount) > 0
                    && ProcurementValueClassifier::cents($officialSelection->total_amount)
                        <= ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS
                    && ($decision->committee_decision !== 'Deferred' || !$sameAsKj)
                    && ($decision->committee_decision !== 'Approved' || !$sameAsKj
                        || ProcurementValueClassifier::cents($officialSelection->total_amount)
                            === ProcurementValueClassifier::cents($locked->approved_amount)),
                    409,
                    'The recorded JKSH B quotation is inconsistent with the committee outcome.'
                );
            } else {
                abort_unless($decision->selected_quotation_id === null, 409,
                    'A rejected JKSH B decision cannot select a quotation.');
            }

            $nextStatus = match ($decision->committee_decision) {
                'Approved' => 'Approved_JKSH',
                'Rejected' => 'Rejected_JKSH',
                'Deferred' => 'Deferred_JKSH',
                default => abort(422, 'Unknown committee decision.'),
            };

            // Save KJ's original selection in the immutable audit record before
            // the request fields become the committee's final authorization.
            $kjQuotationId = $locked->selected_quotation_id;
            $kjAmountCents = ProcurementValueClassifier::cents($locked->approved_amount);

            if ($nextStatus === 'Approved_JKSH') {
                // Replace the held reservation with MAX(estimate, official JKSH B
                // quotation). No funds are used until the separate LO approval.
                $budget = PtjBudget::where('ptj_id', $locked->ptj_id)
                    ->where('budget_year', $locked->created_at->year)
                    ->lockForUpdate()->firstOrFail();

                $held = ProcurementValueClassifier::cents($locked->budget_reservation_amount);
                $reserved = ProcurementValueClassifier::cents($budget->reserved_amount);
                $newHeld = ProcurementValueClassifier::routingCents(
                    $locked->estimated_amount, $officialSelection->total_amount
                );

                abort_unless($held > 0 && $reserved >= $held, 409,
                    'The existing budget reservation is inconsistent.');

                $newReserved = $reserved - $held + $newHeld;
                abort_unless(
                    ProcurementValueClassifier::cents($budget->used_amount) + $newReserved
                        <= ProcurementValueClassifier::cents($budget->allocated_amount),
                    409,
                    'Insufficient PTJ budget for the official JKSH B quotation. Return the record for correction.'
                );

                $budget->update(['reserved_amount' => $newReserved / 100]);
                $locked->budget_reservation_amount = $newHeld / 100;
                // This is the final committee choice used by the LO modules.
                $locked->selected_quotation_id = $officialSelection->quotation_id;
                $locked->approved_amount = ProcurementValueClassifier::cents(
                    $officialSelection->total_amount
                ) / 100;
            }

            if ($nextStatus === 'Rejected_JKSH') {
                // Verified rejection ends this purchase. Release its reserved funds;
                // it must not accidentally become an LO-eligible Approved_KJ request.
                $budget = PtjBudget::where('ptj_id', $locked->ptj_id)
                    ->where('budget_year', $locked->created_at->year)
                    ->lockForUpdate()->firstOrFail();

                $held = ProcurementValueClassifier::cents($locked->budget_reservation_amount);
                $reserved = ProcurementValueClassifier::cents($budget->reserved_amount);
                abort_unless($held > 0 && $reserved >= $held, 409,
                    'Cannot release an inconsistent budget reservation.');

                $budget->update(['reserved_amount' => ($reserved - $held) / 100]);
                $locked->budget_reservation_amount = 0;
            }

            // Historical Deferred decisions remain blocked. New Deferred
            // submissions are disabled. Approved remains reserved until LO approval.
            $locked->request_status = $nextStatus;
            $locked->save();

            $decision->update([
                'verification_status' => 'Verified',
                'verified_by_user_id' => Auth::id(),
                'verified_at' => now(),
                'verification_remarks' => null,
            ]);

            AuditLog::create([
                'procurement_request_id' => $locked->getKey(),
                'user_id' => Auth::id(),
                'action' => 'JKSH B Decision Verified',
                'description' => 'Bendahari independently verified JKSH B decision '
                    . $decision->committee_decision . ' (ref: ' . $decision->decision_reference
                    . '). KJ quotation ID ' . $kjQuotationId
                    . ' (RM ' . number_format($kjAmountCents / 100, 2) . '); '
                    . 'committee final quotation ID '
                    . ($officialSelection?->quotation_id ?? 'none')
                    . ($officialSelection ? ' (RM ' . number_format((float) $officialSelection->total_amount, 2) . ')' : '')
                    . '. Request status: ' . $nextStatus
                    . '. Local Order authorization was not changed.',
            ]);
        });

        return redirect()->route('bendahari.approvals.index')
            ->with('success', 'JKSH B decision independently verified. LO workflow remains unchanged.');
    }

    public function returnForCorrection(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        abort_unless(Auth::user()?->role === 'bendahari', 403);
        $validated = $request->validate([
            'verification_remarks' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        DB::transaction(function () use ($procurementRequest, $validated) {
            $locked = ProcurementRequest::whereKey($procurementRequest->getKey())
                ->lockForUpdate()->firstOrFail();

            abort_unless(
                $this->isHigherValue($locked)
                && $locked->request_status === 'Pending_JKSH_Verification',
                409
            );

            $decision = JkshBDecision::where('procurement_request_id', $locked->getKey())
                ->lockForUpdate()->firstOrFail();

            abort_unless(
                $decision->verification_status === 'Pending'
                && (int) $decision->recorded_by_user_id !== (int) Auth::id(),
                409
            );

            $decision->update([
                'verification_status' => 'Returned',
                'verified_by_user_id' => Auth::id(),
                'verified_at' => now(),
                'verification_remarks' => $validated['verification_remarks'],
            ]);

            $locked->update(['request_status' => 'Pending_JKSH_Correction']);

            AuditLog::create([
                'procurement_request_id' => $locked->getKey(),
                'user_id' => Auth::id(),
                'action' => 'JKSH B Decision Returned',
                'description' => 'Bendahari returned official JKSH B record for correction: '
                    . $validated['verification_remarks'],
            ]);
        });

        return redirect()->route('bendahari.approvals.index')
            ->with('success', 'Returned to Urus Setia Perolehan for correction.');
    }

    /** Private evidence, accessible only to the two JKSH B workflow roles. */
    public function evidence(ProcurementRequest $procurementRequest)
    {
        abort_unless(
            in_array(Auth::user()?->role, ['urus_setia', 'bendahari'], true)
            && $this->isHigherValue($procurementRequest),
            403
        );
        $decision = $procurementRequest->jkshBDecision;
        abort_unless(
            $decision && $decision->supporting_pdf_path
            && Storage::disk('local')->exists($decision->supporting_pdf_path),
            404
        );

        return Storage::disk('local')->response(
            $decision->supporting_pdf_path,
            'JKSHB-' . $procurementRequest->getKey() . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    /** Quotations were already stored on the local disk by the existing module. */
    public function quotation(ProcurementRequest $procurementRequest, VendorQuotation $vendorQuotation)
    {
        abort_unless(
            in_array(Auth::user()?->role, ['urus_setia', 'bendahari'], true)
            && $this->isHigherValue($procurementRequest)
            && (int) $vendorQuotation->procurement_request_id === (int) $procurementRequest->getKey()
            && in_array($procurementRequest->request_status, [
                'Approved_KJ','Pending_JKSH_Verification','Pending_JKSH_Correction',
                'Approved_JKSH','Rejected_JKSH','Deferred_JKSH',
            ], true),
            403
        );
        abort_unless(
            $vendorQuotation->quotation_file_path
            && Storage::disk('local')->exists($vendorQuotation->quotation_file_path),
            404
        );
        return Storage::disk('local')->response(
            $vendorQuotation->quotation_file_path,
            'Quotation-' . $vendorQuotation->quotation_id . '.pdf',
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']
        );
    }
}
