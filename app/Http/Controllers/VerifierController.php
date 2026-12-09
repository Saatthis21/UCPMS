<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Services\ProcurementValueClassifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VerifierController extends Controller
{
    /**
     * Module 4 — Manage Approval
     *
     * Display requests awaiting verification.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        if (
            !$user ||
            $user->role !== 'verifier' ||
            !$user->ptj_id
        ) {
            abort(403, 'Invalid Verifier PTJ assignment.');
        }

        $baseQuery = ProcurementRequest::query()
            ->where('ptj_id', $user->ptj_id)
            ->where('request_status', 'Pending_Verifier')
            ->where('user_id', '!=', $user->user_id);

        $pendingCount = (clone $baseQuery)->count();

        $search = trim(
            (string) $request->query('search', '')
        );

        $query = (clone $baseQuery)->with([
            'user',
            'ptjDepartment',
            'proposedQuotation.vendor',
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where(
                    'request_title',
                    'like',
                    '%' . $search . '%'
                );

                $q->orWhereHas(
                    'user',
                    function ($userQuery) use ($search) {
                        $userQuery->where(
                            'user_name',
                            'like',
                            '%' . $search . '%'
                        );
                    }
                );

                $normalizedSearch = strtoupper(
                    str_replace([' ', '_'], '', $search)
                );

                if (
                    preg_match(
                        '/^(REQ-?)?\d+$/',
                        $normalizedSearch
                    )
                ) {
                    $id = (int) preg_replace(
                        '/\D/',
                        '',
                        $normalizedSearch
                    );

                    $q->orWhere(
                        'procurement_request_id',
                        $id
                    );
                }
            });
        }

        $pendingRequests = $query
            ->orderByDesc('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view(
            'approval.verifierPending',
            compact(
                'pendingRequests',
                'pendingCount',
                'search'
            )
        );
    }

    /**
     * Display a pending request and its live PTJ budget.
     */
    public function show(
        ProcurementRequest $procurementRequest
    ): View {
        $this->authorizeVerifier($procurementRequest);

        if (
            $procurementRequest->request_status
            !== 'Pending_Verifier'
        ) {
            abort(
                403,
                'This request is no longer pending verification.'
            );
        }

        $procurementRequest->load([
            'user',
            'ptjDepartment',
            'items',
            'quotations.vendor',
            'proposedQuotation.vendor',
            'aiRecommendation',
        ]);

        $budget = PtjBudget::where(
                'ptj_id',
                $procurementRequest->ptj_id
            )
            ->where('budget_year', now()->year)
            ->first();

        return view(
            'approval.verifierReview',
            compact('procurementRequest', 'budget')
        );
    }

    /**
     * Verify and Forward to KJ.
     *
     * PTJ already reserved the estimated budget during
     * Submit to Verifier.
     *
     * This method does not reserve additional budget.
     */
    public function forward(
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $this->authorizeVerifier($procurementRequest);

        $user = Auth::user();

        DB::transaction(function () use (
            $procurementRequest,
            $user
        ) {
            /*
            |--------------------------------------------------------------------------
            | Lock Procurement Request
            |--------------------------------------------------------------------------
            */

            $lockedRequest = ProcurementRequest::where(
                    'procurement_request_id',
                    $procurementRequest->procurement_request_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeVerifier($lockedRequest);

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Processing
            |--------------------------------------------------------------------------
            */

            if (
                $lockedRequest->request_status
                !== 'Pending_Verifier'
            ) {
                throw ValidationException::withMessages([
                    'request_status' =>
                        'This request is no longer pending verification.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate PTJ Vendor Proposal
            |--------------------------------------------------------------------------
            */

            if (
                !$lockedRequest->proposed_quotation_id ||
                trim(
                    (string) $lockedRequest->selection_justification
                ) === ''
            ) {
                throw ValidationException::withMessages([
                    'proposal' =>
                        'The PTJ vendor proposal or justification is missing.',
                ]);
            }

            $proposedQuotation = $lockedRequest
                ->quotations()
                ->where(
                    'quotation_id',
                    $lockedRequest->proposed_quotation_id
                )
                ->first();

            if (!$proposedQuotation) {
                throw ValidationException::withMessages([
                    'proposal' =>
                        'The proposed quotation does not belong to this request.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Direct Purchase Requirements
            |--------------------------------------------------------------------------
            */

            $estimatedAmount =
                (float) $lockedRequest->estimated_amount;

            $proposedAmount =
                (float) $proposedQuotation->total_amount;

            if (
                $estimatedAmount <= 0 ||
                $estimatedAmount > 50000 ||
                $proposedAmount <= 0 ||
                $proposedAmount > 50000
            ) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'The request or proposed quotation amount is outside the RM50,000 Direct Purchase limit.',
                ]);
            }

            $distinctVendorCount = $lockedRequest
                ->quotations()
                ->distinct()
                ->count('vendor_id');

            if ($distinctVendorCount < 3) {
                throw ValidationException::withMessages([
                    'quotations' =>
                        'At least three distinct vendor quotations are required.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Forward to KJ
            |--------------------------------------------------------------------------
            |
            | Change status only.
            |
            | Keep:
            | - proposed_quotation_id
            | - selection_justification
            | - selected_quotation_id
            | - approved_amount
            |
            | DO NOT modify PTJ budget.
            |
            */

            $lockedRequest->update([
                'request_status' => 'Pending_KJ',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Audit Log
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'action' =>
                    'Verifier Forwarded Procurement Request to KJ',

                'description' =>
                    'Verifier forwarded request REQ-'
                    . str_pad(
                        $lockedRequest->procurement_request_id,
                        4,
                        '0',
                        STR_PAD_LEFT
                    )
                    . ' to KJ after reviewing the PTJ proposal. '
                    . 'Proposed quotation ID: '
                    . $proposedQuotation->quotation_id
                    . '. No additional budget was reserved.',
            ]);
        });

        return redirect()
            ->route('verifier.approvals.index')
            ->with(
                'success',
                'Procurement request verified and forwarded to KJ successfully.'
            );
    }

    /**
     * Return a request to PTJ for correction.
     *
     * Verifier cannot approve or permanently reject
     * a procurement request.
     *
     * On return:
     * - Require correction remarks.
     * - Release estimated budget reservation.
     * - Set Pending_Verifier_Edit.
     * - Record the reason in audit_logs.
     */
    public function returnForCorrection(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $this->authorizeVerifier($procurementRequest);

        /*
        |--------------------------------------------------------------------------
        | Validate Mandatory Return Reason
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate(
            [
                'remarks' => [
                    'required',
                    'string',
                    'min:10',
                    'max:2000',
                ],
            ],
            [
                'remarks.required' =>
                    'Please provide a reason for returning the request.',

                'remarks.min' =>
                    'Please enter a clear reason of at least 10 characters.',
            ]
        );

        $user = Auth::user();

        DB::transaction(function () use (
            $procurementRequest,
            $validated,
            $user
        ) {
            /*
            |--------------------------------------------------------------------------
            | Lock Request
            |--------------------------------------------------------------------------
            */

            $lockedRequest = ProcurementRequest::where(
                    'procurement_request_id',
                    $procurementRequest->procurement_request_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeVerifier($lockedRequest);

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Return
            |--------------------------------------------------------------------------
            */

            if (
                $lockedRequest->request_status
                !== 'Pending_Verifier'
            ) {
                throw ValidationException::withMessages([
                    'request_status' =>
                        'This request is no longer pending verification.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Lock PTJ Budget
            |--------------------------------------------------------------------------
            */

            $budget = PtjBudget::where(
                    'ptj_id',
                    $lockedRequest->ptj_id
                )
                ->where('budget_year', now()->year)
                ->lockForUpdate()
                ->first();

            if (!$budget) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'The PTJ budget record was not found.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Release Existing Budget Reservation
            |--------------------------------------------------------------------------
            |
            | The routing amount was reserved at PTJ submission.
            | The return action releases it exactly once.
            |
            */

            $reservedCents = (int) round(
                (float) $budget->reserved_amount * 100
            );

            $requestCents = ProcurementValueClassifier::cents(
                $lockedRequest->budget_reservation_amount
            );

            if (
                $requestCents <= 0 ||
                $reservedCents < $requestCents
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'The budget reservation could not be safely released. Please verify the department budget records.',
                ]);
            }

            $newReservedCents =
                $reservedCents - $requestCents;

            $budget->update([
                'reserved_amount' =>
                    number_format(
                        $newReservedCents / 100,
                        2,
                        '.',
                        ''
                    ),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Return to PTJ for Correction
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'budget_reservation_amount' => 0,
                'request_status' =>
                    'Pending_Verifier_Edit',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Store Mandatory Return Reason
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'action' =>
                    'Verifier Returned Procurement Request for Correction',

                'description' =>
                    'Reason: ' . trim($validated['remarks']),
            ]);
        });

        return redirect()
            ->route('verifier.approvals.index')
            ->with(
                'success',
                'The request has been returned to PTJ for correction. '
                . 'Its existing budget reservation was released.'
            );
    }

    /**
     * Verify department ownership and role.
     *
     * A Verifier must not verify their own request.
     */
    private function authorizeVerifier(
        ProcurementRequest $procurementRequest
    ): void {
        $user = Auth::user();

        if (
            !$user ||
            $user->role !== 'verifier' ||
            !$user->ptj_id ||
            (int) $user->ptj_id !==
                (int) $procurementRequest->ptj_id ||
            (int) $user->user_id ===
                (int) $procurementRequest->user_id
        ) {
            abort(
                403,
                'You are not authorized to verify this procurement request.'
            );
        }
    }
}
