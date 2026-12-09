<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\LocalOrder;
use App\Models\JkshBDecision;
use App\Services\ProcurementValueClassifier;
use App\Services\LocalOrderDocument;
use Illuminate\Support\Facades\Storage;

class ApprovalController extends Controller
{
    /**
     * Display the logged-in KJ dashboard using live database data.
     *
     * Dashboard responsibilities:
     * - Show pending KJ approvals from the KJ's own PTJ only.
     * - Count the logged-in KJ's decisions from the last 30 days.
     * - Show the five most recent KJ decisions.
     */
    public function kjDashboard(): View
    {
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Validate KJ PTJ Assignment
        |--------------------------------------------------------------------------
        */

        if (!$user->ptj_id) {
            abort(
                403,
                'Your KJ account is not assigned to a PTJ department.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | PTJ Department
        |--------------------------------------------------------------------------
        */

        $department = PtjDepartment::where(
                'ptj_id',
                $user->ptj_id
            )
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Pending KJ Approval Queue
        |--------------------------------------------------------------------------
        |
        | A KJ may only see Pending_KJ requests belonging to their own PTJ.
        |
        */

        $pendingApprovalCount = ProcurementRequest::where(
                'ptj_id',
                $user->ptj_id
            )
            ->where(
                'request_status',
                'Pending_KJ'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Decisions During the Last 30 Days
        |--------------------------------------------------------------------------
        |
        | Count only real KJ decisions recorded by the logged-in KJ.
        | Pending requests are not decision-history records.
        |
        */

        $decisionsLast30Days = Approval::where(
                'user_id',
                $user->user_id
            )
            ->where(
                'approval_stage',
                'KJ'
            )
            ->whereIn(
                'decision',
                [
                    'Approved',
                    'Rejected',
                    'Returned',
                ]
            )
            ->whereHas(
                'procurementRequest',
                function ($query) use ($user) {
                    $query->where(
                        'ptj_id',
                        $user->ptj_id
                    );
                }
            )
            ->where(
                'created_at',
                '>=',
                now()->subDays(30)
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Recent KJ Decision History
        |--------------------------------------------------------------------------
        */

        $recentDecisions = Approval::with([
                'procurementRequest.ptjDepartment',
            ])
            ->where(
                'user_id',
                $user->user_id
            )
            ->where(
                'approval_stage',
                'KJ'
            )
            ->whereIn(
                'decision',
                [
                    'Approved',
                    'Rejected',
                    'Returned',
                ]
            )
            ->whereHas(
                'procurementRequest',
                function ($query) use ($user) {
                    $query->where(
                        'ptj_id',
                        $user->ptj_id
                    );
                }
            )
            ->latest('created_at')
            ->limit(5)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Time-Based Greeting
        |--------------------------------------------------------------------------
        */

        $hour = now()->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };


        return view(
            'dashboards.kj',
            compact(
                'department',
                'pendingApprovalCount',
                'decisionsLast30Days',
                'recentDecisions',
                'greeting'
            )
        );
    }

    /**
     * Display the Bendahari dashboard using live database data.
     *
     * Dashboard responsibilities:
     * - Show the university-wide queue waiting for Bendahari review.
     * - Show Bendahari approvals completed during the current month.
     * - Show the total approved amount for those monthly approvals.
     * - Show a searchable/filterable preview of submitted JKSH B verification records.
     */
    public function bendahariDashboard(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Treasury Review Queue Count
        |--------------------------------------------------------------------------
        |
        | Bendahari has university-wide scope. Only submitted JKSH B records are pending independent Bendahari review.
        |
        */

        $pendingQueueCount = ProcurementRequest::where(
                'request_status',
                'Pending_JKSH_Verification'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Approved This Month
        |--------------------------------------------------------------------------
        |
        | This card represents university-wide Bendahari approval activity for
        | the current month. Distinct request IDs prevent duplicate approval rows
        | from inflating the dashboard total during testing.
        |
        */

        // Verified official JKSH B approvals (not direct KJ RQ approvals).
        $approvedJksh = JkshBDecision::query()
            ->where('verification_status', 'Verified')
            ->where('committee_decision', 'Approved')
            ->whereYear('verified_at', now()->year)
            ->whereMonth('verified_at', now()->month)
            ->with('selectedQuotation')
            ->get();

        $approvedThisMonth = $approvedJksh->count();
        $approvedAmountThisMonth = $approvedJksh->sum(
            fn ($decision) => (float) ($decision->selectedQuotation?->total_amount ?? 0)
        );

        /*
        |--------------------------------------------------------------------------
        | Active PTJ Departments for Filter
        |--------------------------------------------------------------------------
        */

        $departments = PtjDepartment::where(
                'is_active',
                true
            )
            ->orderBy('department_name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Dashboard Filters
        |--------------------------------------------------------------------------
        */

        $search = trim(
            (string) $request->query('search', '')
        );

        $ptjId = $request->filled('ptj_id')
            ? (int) $request->query('ptj_id')
            : null;

        $amountFilter =
            (string) $request->query('amount', 'all');


        if (!in_array(
            $amountFilter,
            [
                'all',
                'under-10000',
                '10000-30000',
                'over-30000',
            ],
            true
        )) {
            $amountFilter = 'all';
        }


        /*
        |--------------------------------------------------------------------------
        | Treasury Queue Preview
        |--------------------------------------------------------------------------
        */

        $queueQuery = ProcurementRequest::with([
                'ptjDepartment',
                'user',
                'selectedQuotation.vendor',
            ])
            ->where(
                'request_status',
                'Pending_JKSH_Verification'
            );


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {

            $queueQuery->where(
                function ($query) use ($search) {

                    $query->where(
                        'request_title',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhereHas(
                        'ptjDepartment',
                        function ($departmentQuery) use ($search) {

                            $departmentQuery
                                ->where(
                                    'department_name',
                                    'like',
                                    '%' . $search . '%'
                                )
                                ->orWhere(
                                    'department_code',
                                    'like',
                                    '%' . $search . '%'
                                );
                        }
                    );


                    /*
                    | Request ID formats supported:
                    | 6, 0006, REQ-0006, REQ6
                    */

                    $compactSearch = strtoupper(
                        str_replace(
                            [' ', '_'],
                            '',
                            $search
                        )
                    );

                    if (
                        preg_match(
                            '/^(REQ-?)?\\d+$/',
                            $compactSearch
                        )
                    ) {
                        $requestId = (int) preg_replace(
                            '/\\D/',
                            '',
                            $compactSearch
                        );

                        $query->orWhere(
                            'procurement_request_id',
                            $requestId
                        );
                    }
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Department Filter
        |--------------------------------------------------------------------------
        */

        if ($ptjId) {
            $queueQuery->where(
                'ptj_id',
                $ptjId
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Approved Amount Filter
        |--------------------------------------------------------------------------
        |
        | Approved_KJ requests already have approved_amount populated by the KJ
        | approval workflow, so the dashboard uses that actual selected quotation
        | amount rather than estimated_amount.
        |
        */

        switch ($amountFilter) {

            case 'under-10000':

                $queueQuery->where(
                    'approved_amount',
                    '<',
                    10000
                );

                break;


            case '10000-30000':

                $queueQuery->whereBetween(
                    'approved_amount',
                    [10000, 30000]
                );

                break;


            case 'over-30000':

                $queueQuery->where(
                    'approved_amount',
                    '>',
                    30000
                );

                break;
        }


        $queueRequests = $queueQuery
            ->latest('updated_at')
            ->paginate(5)
            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | Time-Based Greeting
        |--------------------------------------------------------------------------
        */

        $hour = now()->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };


        return view(
            'dashboards.bendahari',
            compact(
                'greeting',
                'pendingQueueCount',
                'approvedThisMonth',
                'approvedAmountThisMonth',
                'departments',
                'queueRequests',
                'search',
                'ptjId',
                'amountFilter'
            )
        );
    }

    /**
     * B1: Display KJ pending approval list.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = ProcurementRequest::with([
            'user',
            'ptjDepartment',
        ])
            ->where('ptj_id', $user->ptj_id)
            ->where('request_status', 'Pending_KJ');

        // Search by request ID, title, or requester name.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('request_title', 'like', "%{$search}%")
                    ->orWhere(
                        'procurement_request_id',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where(
                            'user_name',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }


        // Amount filter.
        if ($request->filled('amount')) {
            switch ($request->amount) {
                case 'below_10000':
                    $query->where('estimated_amount', '<', 10000);
                    break;

                case '10000_30000':
                    $query->whereBetween(
                        'estimated_amount',
                        [10000, 30000]
                    );
                    break;

                case '30001_50000':
                    $query->whereBetween(
                        'estimated_amount',
                        [30001, 50000]
                    );
                    break;
            }
        }

        $pendingRequests = $query
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view(
            'approval.approvalPendingList',
            [
                'pendingRequests' => $pendingRequests,
                'approvalRole' => 'kj',
            ]
        );
    }


    /**
     * B1: Display KJ review page.
     */
    public function show(ProcurementRequest $procurementRequest): View
    {
        $user = Auth::user();

        $this->ensureSamePtj(
            $procurementRequest,
            $user->ptj_id
        );

        if ($procurementRequest->request_status !== 'Pending_KJ') {
            abort(
                403,
                'This procurement request is no longer pending KJ approval.'
            );
        }

        $procurementRequest->load([
            'user',
            'ptjDepartment',
            'items',
            'quotations.vendor',
            'aiRecommendation',
        ]);

        return view(
            'approval.approvalDetails',
            compact('procurementRequest')
        );
    }


    /**
     * B2: KJ approves request and selects winning quotation.
     */
    public function approve(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $user = Auth::user();

        $this->ensureSamePtj(
            $procurementRequest,
            $user->ptj_id
        );

        $validated = $request->validate([
            'selected_quotation_id' => [
                'required',
                'integer',
            ],
        ], [
            'selected_quotation_id.required' =>
                'Please select a vendor quotation before approving.',
        ]);

        DB::transaction(function () use (
            $validated,
            $procurementRequest,
            $user
        ) {
            $lockedRequest = ProcurementRequest::where(
                'procurement_request_id',
                $procurementRequest->procurement_request_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSamePtj(
                $lockedRequest,
                $user->ptj_id
            );

            if ($lockedRequest->request_status !== 'Pending_KJ') {
                abort(
                    403,
                    'This procurement request has already been processed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Lock PTJ proposal at KJ stage (new Verifier workflow)
            |--------------------------------------------------------------------------
            |
            | For requests with a PTJ proposal, KJ may approve that quotation,
            | reject the request, or return it for correction. KJ may not swap
            | the quotation, even if someone changes the submitted form value.
            | Older requests without proposed_quotation_id retain the existing
            | manual selection behavior.
            |
            */

            if (
                $lockedRequest->proposed_quotation_id !== null
                && (int) $validated['selected_quotation_id']
                    !== (int) $lockedRequest->proposed_quotation_id
            ) {
                abort(
                    422,
                    'The KJ cannot change the PTJ proposed quotation. Return the request for correction if a different vendor is required.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Validate selected quotation
            |--------------------------------------------------------------------------
            */

            $selectedQuotation = $lockedRequest
                ->quotations()
                ->where(
                    'quotation_id',
                    $validated['selected_quotation_id']
                )
                ->first();

            if (!$selectedQuotation) {
                abort(
                    422,
                    'The selected quotation does not belong to this procurement request.'
                );
            }

            $approvedAmount =
                (float) $selectedQuotation->total_amount;

            /*
            |--------------------------------------------------------------------------
            | Direct Purchase limit
            |--------------------------------------------------------------------------
            */

            if ($approvedAmount > 50000) {
                abort(
                    422,
                    'The selected quotation exceeds the RM50,000 Direct Purchase limit.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Budget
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
                abort(
                    422,
                    'No PTJ budget record was found for the current year.'
                );
            }

            $allocatedAmount =
                (float) $budget->allocated_amount;

            $usedAmount =
                (float) $budget->used_amount;

            $reservedAmount =
                (float) $budget->reserved_amount;

            $estimatedAmount =
                (float) $lockedRequest->estimated_amount;

            /*
            |--------------------------------------------------------------------------
            | Preserve the larger estimate / approved quotation reservation
            |--------------------------------------------------------------------------
            */

            $heldCents = ProcurementValueClassifier::cents(
                $lockedRequest->budget_reservation_amount
            );
            $reservedCents = ProcurementValueClassifier::cents($reservedAmount);
            $newHeldCents = ProcurementValueClassifier::routingCents(
                $estimatedAmount,
                $approvedAmount
            );

            if (
                $heldCents <= 0
                || $reservedCents < $heldCents
                || $newHeldCents > ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS
            ) {
                abort(422, 'The request budget reservation is inconsistent.');
            }

            $newReservedCents = $reservedCents - $heldCents + $newHeldCents;
            if (
                ProcurementValueClassifier::cents($usedAmount) + $newReservedCents
                > ProcurementValueClassifier::cents($allocatedAmount)
            ) {
                abort(422, 'Insufficient PTJ budget for the selected quotation.');
            }

            $newReservedAmount = $newReservedCents / 100;

            /*
            |--------------------------------------------------------------------------
            | Update procurement request
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'selected_quotation_id' =>
                    $selectedQuotation->quotation_id,

                'approved_amount' =>
                    $approvedAmount,

                'budget_reservation_amount' => $newHeldCents / 100,
                'request_status' =>
                    'Approved_KJ',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Update reserved budget
            |--------------------------------------------------------------------------
            */

            $budget->update([
                'reserved_amount' =>
                    $newReservedAmount,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Store KJ approval
            |--------------------------------------------------------------------------
            */

            Approval::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'approval_stage' =>
                    'KJ',

                'decision' =>
                    'Approved',

                'remarks' =>
                    null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Audit log
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'action' =>
                    'KJ Approved Procurement Request',

                'description' =>
                    'KJ approved the request using quotation ID '
                    . $selectedQuotation->quotation_id
                    . ' with approved amount RM '
                    . number_format($approvedAmount, 2)
                    . '.',
            ]);
        });

        $current = $procurementRequest->fresh();
        $message = ProcurementValueClassifier::category(
            $current->estimated_amount, $current->approved_amount
        ) === 'higher'
            ? 'Departmental RQ approved. The request is now available to Urus Setia Perolehan for JKSH B recording; LO generation remains blocked.'
            : 'Procurement request approved successfully. Eligible requests can now proceed to Financial Officer LO preparation.';

        return redirect()
            ->route('kj.approvals.index')
            ->with('success', $message);
    }


    /**
     * A1: KJ rejects procurement request.
     */
    public function reject(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $user = Auth::user();

        $this->ensureSamePtj(
            $procurementRequest,
            $user->ptj_id
        );

        $validated = $request->validate([
            'remarks' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'remarks.required' =>
                'Please provide the rejection reason.',
        ]);

        DB::transaction(function () use (
            $validated,
            $procurementRequest,
            $user
        ) {
            $lockedRequest = ProcurementRequest::where(
                'procurement_request_id',
                $procurementRequest->procurement_request_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSamePtj(
                $lockedRequest,
                $user->ptj_id
            );

            if ($lockedRequest->request_status !== 'Pending_KJ') {
                abort(
                    403,
                    'This procurement request has already been processed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Release soft reservation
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
                abort(
                    422,
                    'No PTJ budget record was found for the current year.'
                );
            }

            $heldCents = ProcurementValueClassifier::cents(
                $lockedRequest->budget_reservation_amount
            );
            $reservedCents = ProcurementValueClassifier::cents(
                $budget->reserved_amount
            );
            abort_unless(
                $heldCents > 0 && $reservedCents >= $heldCents,
                422,
                'The request budget reservation is inconsistent.'
            );
            $newReservedAmount = ($reservedCents - $heldCents) / 100;

            $budget->update([
                'reserved_amount' =>
                    $newReservedAmount,
            ]);

            $lockedRequest->update([
                'selected_quotation_id' => null,
                'approved_amount' => null,
                'budget_reservation_amount' => 0,
                'request_status' => 'Rejected_KJ',
            ]);

            Approval::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'approval_stage' =>
                    'KJ',

                'decision' =>
                    'Rejected',

                'remarks' =>
                    $validated['remarks'],
            ]);

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'action' =>
                    'KJ Rejected Procurement Request',

                'description' =>
                    $validated['remarks'],
            ]);
        });

        return redirect()
            ->route('kj.approvals.index')
            ->with(
                'success',
                'Procurement request rejected successfully.'
            );
    }


    /**
     * A2: KJ returns request to PTJ for amendment.
     */
    public function returnForEdit(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $user = Auth::user();

        $this->ensureSamePtj(
            $procurementRequest,
            $user->ptj_id
        );

        $validated = $request->validate([
            'remarks' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'remarks.required' =>
                'Please enter the amendments required from PTJ.',
        ]);

        DB::transaction(function () use (
            $validated,
            $procurementRequest,
            $user
        ) {
            $lockedRequest = ProcurementRequest::where(
                'procurement_request_id',
                $procurementRequest->procurement_request_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSamePtj(
                $lockedRequest,
                $user->ptj_id
            );

            if ($lockedRequest->request_status !== 'Pending_KJ') {
                abort(
                    403,
                    'This procurement request has already been processed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Do not release reserved budget.
            |
            | Pending_Edit is still an active procurement request.
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'selected_quotation_id' => null,
                'approved_amount' => null,
                'request_status' => 'Pending_Edit',
            ]);

            Approval::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'approval_stage' =>
                    'KJ',

                'decision' =>
                    'Returned',

                'remarks' =>
                    $validated['remarks'],
            ]);

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'action' =>
                    'KJ Returned Procurement Request for Edit',

                'description' =>
                    $validated['remarks'],
            ]);
        });

        return redirect()
            ->route('kj.approvals.index')
            ->with(
                'success',
                'Procurement request returned to PTJ for amendment.'
            );
    }


    /**
     * B3: Display logged-in KJ approval history.
     */
    public function history(Request $request)
    {
        $user = Auth::user();

        $query = Approval::with([
            'procurementRequest.ptjDepartment',
            'procurementRequest.user',
            'procurementRequest.selectedQuotation.vendor',
        ])
            ->where('user_id', $user->user_id)
            ->where('approval_stage', 'KJ')
            ->whereHas('procurementRequest', function ($query) use ($user) {
                $query->where('ptj_id', $user->ptj_id);
            });


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->whereHas(
                'procurementRequest',
                function ($requestQuery) use ($search) {

                    $requestQuery->where(
                        'request_title',
                        'like',
                        '%' . $search . '%'
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Allow numeric Request ID search
                    |--------------------------------------------------------------------------
                    */

                    if (is_numeric($search)) {

                        $requestQuery->orWhere(
                            'procurement_request_id',
                            (int) $search
                        );
                    }
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Decision Filter
        |--------------------------------------------------------------------------
        */

        if (
            $request->filled('decision')
            &&
            in_array(
                $request->decision,
                ['Approved', 'Rejected', 'Returned'],
                true
            )
        ) {

            $query->where(
                'decision',
                $request->decision
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Retrieve History
        |--------------------------------------------------------------------------
        */

        $approvals = $query
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();


        return view(
            'approval.approvalHistory',
            compact('approvals')
        );
    }


    /**
     * Display details of a previous KJ decision.
     */
    public function historyDetails(Approval $approval): View
    {
        $user = Auth::user();

        if (
            $approval->approval_stage !== 'KJ'
            || (int) $approval->user_id !== (int) $user->user_id
        ) {
            abort(
                403,
                'You are not authorised to view this approval record.'
            );
        }

        $approval->load([
            'procurementRequest.user',
            'procurementRequest.ptjDepartment',
            'procurementRequest.items',
            'procurementRequest.quotations.vendor',
            'procurementRequest.selectedQuotation.vendor',
        ]);

        $procurementRequest =
            $approval->procurementRequest;

        $this->ensureSamePtj(
            $procurementRequest,
            $user->ptj_id
        );

        return view(
            'approval.approvalDetails',
            [
                'procurementRequest' =>
                    $procurementRequest,

                'approvalRecord' =>
                    $approval,

                'historyMode' =>
                    true,
            ]
        );
    }

    /**
     * Display Bendahari pending approval list.
     */
    public function bendahariIndex(Request $request): View
    {
        $query = ProcurementRequest::with([
            'user',
            'ptjDepartment',
            'selectedQuotation.vendor',
            'jkshBDecision.recorder',
            'jkshBDecision.selectedQuotation.vendor',
        ])
            ->where('request_status', 'Pending_JKSH_Verification');


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {

            $search = trim($request->search);

            $query->where(function ($q) use ($search) {

                $q->where(
                    'request_title',
                    'like',
                    "%{$search}%"
                )
                    ->orWhere(
                        'procurement_request_id',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'user',
                        function ($userQuery) use ($search) {

                            $userQuery->where(
                                'user_name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    )
                    ->orWhereHas(
                        'ptjDepartment',
                        function ($departmentQuery) use ($search) {

                            $departmentQuery->where(
                                'department_name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | PTJ Department Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('ptj_id')) {

            $query->where(
                'ptj_id',
                $request->ptj_id
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Amount Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('amount')) {

            switch ($request->amount) {

                case 'below_10000':

                    $query->where(
                        'approved_amount',
                        '<',
                        10000
                    );

                    break;


                case '10000_30000':

                    $query->whereBetween(
                        'approved_amount',
                        [10000, 30000]
                    );

                    break;


                case '30001_50000':

                    $query->whereBetween(
                        'approved_amount',
                        [30001, 50000]
                    );

                    break;
            }
        }


        $pendingRequests = $query
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        $departments = PtjDepartment::where('is_active', true)
            ->orderBy('department_name')
            ->get();

        return view(
            'approval.approvalPendingList',
            [
                'pendingRequests' => $pendingRequests,
                'approvalRole' => 'bendahari',
                'departments' => $departments,
            ]
        );
    }

    /**
     * Display procurement request for Bendahari review.
     */
    /**
     * The existing shared Bendahari approval review screen now displays
     * only JKSH B records submitted by Urus Setia for independent verification.
     */
    public function bendahariShow(ProcurementRequest $procurementRequest): View
    {
        abort_unless(
            $procurementRequest->request_status === 'Pending_JKSH_Verification'
            && ProcurementValueClassifier::category(
                $procurementRequest->estimated_amount,
                $procurementRequest->approved_amount
            ) === 'higher',
            403,
            'This request is not awaiting JKSH B verification.'
        );

        $procurementRequest->load([
            'user', 'ptjDepartment', 'items', 'quotations.vendor',
            'selectedQuotation.vendor', 'aiRecommendation', 'approvals.user',
            'jkshBDecision.recorder', 'jkshBDecision.selectedQuotation.vendor',
            'jkshBDecision.verifier',
        ]);

        abort_unless(
            $procurementRequest->jkshBDecision
            && $procurementRequest->jkshBDecision->verification_status === 'Pending',
            409,
            'The JKSH B decision record is unavailable or inconsistent.'
        );

        $kjApproval = $procurementRequest->approvals()
            ->where('approval_stage', 'KJ')
            ->where('decision', 'Approved')
            ->latest('created_at')->first();

        return view('approval.approvalDetails', [
            'procurementRequest' => $procurementRequest,
            'approvalRole' => 'bendahari',
            'kjApproval' => $kjApproval,
            'jkshBMode' => true,
            'jkshBDecision' => $procurementRequest->jkshBDecision,
        ]);
    }

    public function bendahariApprove(
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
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


            /*
            |--------------------------------------------------------------------------
            | Status Validation
            |--------------------------------------------------------------------------
            */

            if (
                $lockedRequest->request_status
                !== 'Approved_KJ'
            ) {
                abort(
                    403,
                    'This procurement request has already been processed or is not awaiting Bendahari approval.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Validate KJ Selected Quotation
            |--------------------------------------------------------------------------
            */

            if (
                !$lockedRequest->selected_quotation_id
                ||
                $lockedRequest->approved_amount === null
            ) {
                abort(
                    422,
                    'The procurement request does not contain a valid KJ-selected quotation.'
                );
            }


            $selectedQuotation = $lockedRequest
                ->quotations()
                ->where(
                    'quotation_id',
                    $lockedRequest->selected_quotation_id
                )
                ->first();


            if (!$selectedQuotation) {
                abort(
                    422,
                    'The KJ-selected quotation does not belong to this procurement request.'
                );
            }


            $approvedAmount =
                (float) $lockedRequest->approved_amount;


            /*
            |--------------------------------------------------------------------------
            | Validate Approved Amount
            |--------------------------------------------------------------------------
            */

            if ($approvedAmount <= 0) {
                abort(
                    422,
                    'The approved procurement amount is invalid.'
                );
            }


            if ($approvedAmount > 50000) {
                abort(
                    422,
                    'The approved amount exceeds the RM50,000 Direct Purchase limit.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Confirm Approved Amount Matches Selected Quotation
            |--------------------------------------------------------------------------
            */

            if (
                abs(
                    $approvedAmount
                    -
                    (float) $selectedQuotation->total_amount
                ) > 0.01
            ) {
                abort(
                    422,
                    'The approved amount does not match the KJ-selected quotation.'
                );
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
                ->where(
                    'budget_year',
                    now()->year
                )
                ->lockForUpdate()
                ->first();


            if (!$budget) {
                abort(
                    422,
                    'No PTJ budget record was found for the current year.'
                );
            }


            $allocatedAmount =
                (float) $budget->allocated_amount;

            $usedAmount =
                (float) $budget->used_amount;

            $reservedAmount =
                (float) $budget->reserved_amount;


            /*
            |--------------------------------------------------------------------------
            | Final Budget Validation
            |--------------------------------------------------------------------------
            |
            | The KJ-approved amount is currently reserved.
            | Bendahari approval converts that reservation into used budget.
            |--------------------------------------------------------------------------
            */

            if ($reservedAmount < $approvedAmount) {
                abort(
                    422,
                    'The PTJ reserved budget is insufficient for this approved procurement amount.'
                );
            }


            $newReservedAmount =
                $reservedAmount - $approvedAmount;

            $newUsedAmount =
                $usedAmount + $approvedAmount;


            if (
                (
                    $newUsedAmount
                    +
                    $newReservedAmount
                )
                > $allocatedAmount
            ) {
                abort(
                    422,
                    'Insufficient PTJ budget for final Bendahari approval.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Update Budget
            |--------------------------------------------------------------------------
            */

            $budget->update([
                'reserved_amount' =>
                    $newReservedAmount,

                'used_amount' =>
                    $newUsedAmount,
            ]);


            /*
            |--------------------------------------------------------------------------
            | Final Procurement Approval
            |--------------------------------------------------------------------------
            |
            | Do NOT generate the LO PDF here.
            | Approved_Bendahari makes the request available later
            | in the PTJ Active Order workflow.
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'request_status' =>
                    'Approved_Bendahari',
            ]);


            /*
            |--------------------------------------------------------------------------
            | Store Bendahari Approval
            |--------------------------------------------------------------------------
            */

            Approval::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'approval_stage' =>
                    'Bendahari',

                'decision' =>
                    'Approved',

                'remarks' =>
                    null,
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
                    'Bendahari Approved Procurement Request',

                'description' =>
                    'Bendahari gave final approval for quotation ID '
                    . $lockedRequest->selected_quotation_id
                    . ' with approved amount RM '
                    . number_format(
                        $approvedAmount,
                        2
                    )
                    . '.',
            ]);

        });


        return redirect()
            ->route(
                'bendahari.approvals.index'
            )
            ->with(
                'success',
                'Procurement request approved successfully. The request is now ready for the PTJ Active Order stage.'
            );
    }

    /**
     * Bendahari rejects a KJ-approved procurement request.
     */
    public function bendahariReject(
        Request $request,
        ProcurementRequest $procurementRequest
    ): RedirectResponse {
        $user = Auth::user();


        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'remarks' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'remarks.required' =>
                'Please provide the Bendahari rejection reason.',
        ]);


        DB::transaction(function () use (
            $validated,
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


            /*
            |--------------------------------------------------------------------------
            | Status Validation
            |--------------------------------------------------------------------------
            */

            if (
                $lockedRequest->request_status
                !== 'Approved_KJ'
            ) {
                abort(
                    403,
                    'This procurement request has already been processed or is not awaiting Bendahari approval.'
                );
            }


            if (
                !$lockedRequest->selected_quotation_id
                ||
                $lockedRequest->approved_amount === null
            ) {
                abort(
                    422,
                    'The procurement request does not contain a valid KJ-approved quotation.'
                );
            }


            $approvedAmount =
                (float) $lockedRequest->approved_amount;


            /*
            |--------------------------------------------------------------------------
            | Lock PTJ Budget
            |--------------------------------------------------------------------------
            */

            $budget = PtjBudget::where(
                'ptj_id',
                $lockedRequest->ptj_id
            )
                ->where(
                    'budget_year',
                    now()->year
                )
                ->lockForUpdate()
                ->first();


            if (!$budget) {
                abort(
                    422,
                    'No PTJ budget record was found for the current year.'
                );
            }


            $reservedAmount =
                (float) $budget->reserved_amount;


            /*
            |--------------------------------------------------------------------------
            | Release Reserved Budget
            |--------------------------------------------------------------------------
            */

            if ($reservedAmount < $approvedAmount) {
                abort(
                    422,
                    'The PTJ reserved budget is inconsistent with this procurement request.'
                );
            }


            $newReservedAmount =
                $reservedAmount - $approvedAmount;


            $budget->update([
                'reserved_amount' =>
                    $newReservedAmount,
            ]);


            /*
            |--------------------------------------------------------------------------
            | Reject Procurement Request
            |--------------------------------------------------------------------------
            |
            | Keep selected_quotation_id and approved_amount.
            | They remain useful as historical evidence of the quotation
            | that KJ selected before Bendahari rejected the request.
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'request_status' =>
                    'Rejected_Bendahari',
            ]);


            /*
            |--------------------------------------------------------------------------
            | Store Bendahari Rejection
            |--------------------------------------------------------------------------
            */

            Approval::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' =>
                    $user->user_id,

                'approval_stage' =>
                    'Bendahari',

                'decision' =>
                    'Rejected',

                'remarks' =>
                    $validated['remarks'],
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
                    'Bendahari Rejected Procurement Request',

                'description' =>
                    $validated['remarks'],
            ]);

        });


        return redirect()
            ->route(
                'bendahari.approvals.index'
            )
            ->with(
                'success',
                'Procurement request rejected successfully.'
            );
    }

    /**
 * Display logged-in Bendahari approval history.
 */
public function bendahariHistory(Request $request): View
{
    $user = Auth::user();

    $query = Approval::with([
        'procurementRequest.ptjDepartment',
        'procurementRequest.user',
        'procurementRequest.selectedQuotation.vendor',
    ])
        ->where('user_id', $user->user_id)
        ->where('approval_stage', 'Bendahari');


    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    if ($request->filled('search')) {

        $search = trim($request->search);

        $query->whereHas(
            'procurementRequest',
            function ($requestQuery) use ($search) {

                $requestQuery
                    ->where(
                        'request_title',
                        'like',
                        '%' . $search . '%'
                    );

                if (is_numeric($search)) {

                    $requestQuery->orWhere(
                        'procurement_request_id',
                        (int) $search
                    );
                }
            }
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Decision Filter
    |--------------------------------------------------------------------------
    |
    | Bendahari has only Approved / Rejected.
    | Return for Edit belongs to KJ only.
    |--------------------------------------------------------------------------
    */

    if (
        $request->filled('decision')
        &&
        in_array(
            $request->decision,
            ['Approved', 'Rejected'],
            true
        )
    ) {

        $query->where(
            'decision',
            $request->decision
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Retrieve History
    |--------------------------------------------------------------------------
    */

    $approvals = $query
        ->latest('created_at')
        ->paginate(10)
        ->withQueryString();


    $jkshHistoryQuery = JkshBDecision::with([
        'procurementRequest.ptjDepartment',
        'procurementRequest.user',
        'selectedQuotation.vendor',
    ])->where('verified_by_user_id', $user->user_id)
      ->where('verification_status', 'Verified');

    if ($request->filled('decision') && in_array($request->decision, ['Approved', 'Rejected', 'Deferred'], true)) {
        $jkshHistoryQuery->where('committee_decision', $request->decision);
    }
    if ($request->filled('search')) {
        $term = trim((string) $request->search);
        $jkshHistoryQuery->whereHas('procurementRequest', function ($q) use ($term) {
            $q->where('request_title', 'like', '%' . $term . '%');
            if (is_numeric($term)) $q->orWhere('procurement_request_id', (int) $term);
        });
    }
    $jkshHistory = $jkshHistoryQuery->latest('verified_at')
        ->paginate(10, ['*'], 'jksh_page')->withQueryString();

    return view(
        'approval.approvalHistory',
        [
            'approvals' => $approvals,
            'approvalRole' => 'bendahari',
            'jkshHistory' => $jkshHistory,
        ]
    );
}


    /** Read-only record of a previously verified JKSH B decision. */
    public function bendahariJkshHistoryDetails(ProcurementRequest $procurementRequest): View
    {
        $record = JkshBDecision::where('procurement_request_id', $procurementRequest->getKey())
            ->where('verification_status', 'Verified')
            ->where('verified_by_user_id', Auth::id())
            ->firstOrFail();

        $procurementRequest->load([
            'user', 'ptjDepartment', 'items', 'quotations.vendor',
            'selectedQuotation.vendor', 'aiRecommendation', 'approvals.user',
            'jkshBDecision.recorder', 'jkshBDecision.selectedQuotation.vendor',
            'jkshBDecision.verifier',
        ]);

        return view('approval.approvalDetails', [
            'procurementRequest' => $procurementRequest,
            'historyMode' => true,
            'approvalRole' => 'bendahari',
            'jkshBMode' => true,
            'jkshBDecision' => $record,
        ]);
    }

    /**
     * Display details of a previous Bendahari decision.
     */
    public function bendahariHistoryDetails(
        Approval $approval
    ): View {
        $user = Auth::user();


        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */

        if (
            $approval->approval_stage !== 'Bendahari'
            ||
            (int) $approval->user_id
                !==
            (int) $user->user_id
        ) {
            abort(
                403,
                'You are not authorised to view this approval record.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Load Related Data
        |--------------------------------------------------------------------------
        */

        $approval->load([
            'procurementRequest.user',
            'procurementRequest.ptjDepartment',
            'procurementRequest.items',
            'procurementRequest.quotations.vendor',
            'procurementRequest.selectedQuotation.vendor',
        ]);


        $procurementRequest =
            $approval->procurementRequest;


        /*
        |--------------------------------------------------------------------------
        | Display Shared Approval Details View
        |--------------------------------------------------------------------------
        */

        return view(
            'approval.approvalDetails',
            [
                'procurementRequest' =>
                    $procurementRequest,

                'approvalRecord' =>
                    $approval,

                'historyMode' =>
                    true,

                'approvalRole' =>
                    'bendahari',
            ]
        );
    }


    /**
     * Prevent KJ from viewing requests belonging to another PTJ.
     */
    private function ensureSamePtj(
        ProcurementRequest $procurementRequest,
        $ptjId
    ): void {
        if (
            !$ptjId
            || (int) $procurementRequest->ptj_id
                !== (int) $ptjId
        ) {
            abort(
                403,
                'You are not authorised to access procurement requests from another PTJ.'
            );
        }
    }


public function kjLocalOrders(): View
{
    $user = Auth::user();

    abort_unless($user?->role === 'kj' && $user->ptj_id, 403);

    $pendingLocalOrders = LocalOrder::query()
        ->where('lo_status', 'Draft')
        ->whereHas('procurementRequest', function ($query) use ($user) {
            $query->where('ptj_id', $user->ptj_id)
                ->where('request_status', 'Approved_KJ')
                ->where('estimated_amount', '<=', ProcurementValueClassifier::DELEGATED_LIMIT_CENTS / 100)
                ->where('approved_amount', '<=', ProcurementValueClassifier::DELEGATED_LIMIT_CENTS / 100);
        })
        ->with([
            'procurementRequest.user',
            'procurementRequest.ptjDepartment',
            'selectedQuotation.vendor',
        ])
        ->latest('created_at')
        ->paginate(10);

    return view(
        'approval.kjLocalOrders',
        compact('pendingLocalOrders')
    );
}

public function reviewLocalOrder(LocalOrder $localOrder): View
{
    $user = Auth::user();
    abort_unless($user?->role === 'kj' && $user->ptj_id, 403);
    $localOrder->load(['procurementRequest.ptjDepartment', 'selectedQuotation.vendor']);
    $procurement = $localOrder->procurementRequest;
    abort_unless($procurement && (int) $procurement->ptj_id === (int) $user->ptj_id, 403);
    abort_unless($localOrder->lo_status === 'Draft'
        && $procurement->request_status === 'Approved_KJ'
        && ProcurementValueClassifier::isLowerValue($procurement->estimated_amount, $procurement->approved_amount ?? 0)
        && (int) $localOrder->selected_quotation_id === (int) $procurement->selected_quotation_id
        && ProcurementValueClassifier::cents($localOrder->total_amount) === ProcurementValueClassifier::cents($procurement->approved_amount), 409);
    $signatureToken = $localOrder->document_details !== null
        ? \App\Services\LocalOrderSignature::token($user, $localOrder) : null;
    $reviewDetails = LocalOrderDocument::withPreparer($localOrder, $localOrder->document_details ?? []);
    return view('approval.kjLocalOrderReview', compact('localOrder', 'procurement', 'signatureToken', 'reviewDetails'));
}

public function approveLocalOrder(
    Request $request, LocalOrder $localOrder
): RedirectResponse {

    $user = Auth::user();

    abort_unless($user?->role === 'kj' && $user->ptj_id, 403);

    $newApprovedPath = null;
    $oldDraftPath = null;
    try {
        DB::transaction(function () use ($localOrder, $user, $request, &$newApprovedPath, &$oldDraftPath) {

            $requestId = $localOrder->procurement_request_id;

            $procurement = ProcurementRequest::where(
                'procurement_request_id',
                $requestId
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                (int) $procurement->ptj_id === (int) $user->ptj_id,
                403
            );

            abort_unless(
                $procurement->request_status === 'Approved_KJ'
                && ProcurementValueClassifier::isLowerValue(
                    $procurement->estimated_amount,
                    $procurement->approved_amount ?? 0
                ),
                409,
                'This request is not awaiting delegated KJ LO approval.'
            );

            $lo = LocalOrder::where(
                'local_order_id',
                $localOrder->local_order_id
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                (int) $lo->procurement_request_id
                    === (int) $procurement->procurement_request_id
                && $lo->lo_status === 'Draft',
                409,
                'This LO is already processed or invalid.'
            );

            $approvedCents = (int) round(
                (float) $procurement->approved_amount * 100
            );

            abort_unless(
                (int) $lo->selected_quotation_id
                    === (int) $procurement->selected_quotation_id
                && (int) round((float) $lo->total_amount * 100)
                    === $approvedCents,
                422,
                'The LO does not match the KJ-approved quotation.'
            );

            $budget = PtjBudget::where(
                'ptj_id',
                $procurement->ptj_id
            )
            ->where('budget_year', now()->year)
            ->lockForUpdate()
            ->firstOrFail();

            $reservedCents = (int) round(
                (float) $budget->reserved_amount * 100
            );

            $usedCents = (int) round(
                (float) $budget->used_amount * 100
            );

            $allocatedCents = (int) round(
                (float) $budget->allocated_amount * 100
            );

            $heldCents = ProcurementValueClassifier::cents(
                $procurement->budget_reservation_amount
            );

            abort_unless(
                $heldCents >= $approvedCents && $reservedCents >= $heldCents,
                422,
                'Insufficient reserved budget for LO approval.'
            );

            // Release the ENTIRE held amount; consume only the approved quotation.
            $newReserved = $reservedCents - $heldCents;
            $newUsed = $usedCents + $approvedCents;

            abort_unless(
                $newReserved + $newUsed <= $allocatedCents,
                422,
                'The LO exceeds the allocated departmental budget.'
            );

            // Only Phase 1 drafts contain the durable item snapshot needed for safe signing.
            abort_unless($lo->document_details !== null, 409,
                'This earlier draft does not contain the stored itemization required for electronic signing. It must be reviewed and re-prepared before signing.');
            abort_unless(LocalOrderDocument::disk($lo->lo_file_path) === 'local'
                && str_starts_with($lo->lo_file_path, 'local_orders/lower_value/')
                && str_ends_with($lo->lo_file_path, '.draft.pdf'), 409,
                'The Draft LO PDF path is invalid.');
            $disk = Storage::disk('local');
            $oldDraftPath = $lo->lo_file_path;
            abort_unless($disk->exists($oldDraftPath), 409, 'The Draft LO PDF is missing.');
            $items = LocalOrderDocument::storedItems($lo);
            LocalOrderDocument::validateItems($items, $procurement);
            $authorization = \App\Services\LocalOrderSignature::confirm($request, $user, $lo);
            $details = LocalOrderDocument::withPreparer($lo, $lo->document_details);
            $details['signature_profile'] = null;
            $pdfContents = LocalOrderDocument::render(
                $details, $items, $lo->lo_number, $lo->lo_date->toDateString(),
                $lo->required_delivery_date?->toDateString(), $approvedCents, $authorization
            );
            $details['authorization'] = \App\Services\LocalOrderSignature::documentMetadata($authorization, $pdfContents);
            $newApprovedPath = substr($oldDraftPath, 0, -strlen('.draft.pdf')) . '.approved.pdf';
            if (!$disk->put($newApprovedPath, $pdfContents)) {
                throw new \RuntimeException('Unable to securely store the authorized LO PDF.');
            }

            // One conversion: reserved budget -> used budget.
            $budget->update([
                'reserved_amount' => $newReserved / 100,
                'used_amount' => $newUsed / 100,
            ]);

            $lo->update([
                'lo_status' => 'Generated',
                'lo_file_path' => $newApprovedPath,
                'document_details' => $details,
            ]);

            $procurement->update([
                'request_status' => 'LO_Generated',
                'budget_reservation_amount' => 0,
            ]);

            AuditLog::create([
                'procurement_request_id' =>
                    $procurement->procurement_request_id,
                'user_id' => $user->user_id,
                'action' => 'KJ Approved Local Order',
                'description' =>
                    'KJ approved and electronically signed Local Order '
                    . $lo->lo_number
                    . ' at ' . $authorization['signed_at'] . '. Signature SHA-256: ' . $authorization['signature_sha256'] . '.'
                    . ' separately from the RQ. Approved amount RM '
                    . number_format($approvedCents / 100, 2)
                    . ' converted from reserved to used budget.',
            ]);
        });
    } catch (\Throwable $exception) {
        if ($newApprovedPath !== null) {
            Storage::disk('local')->delete($newApprovedPath);
        }
        throw $exception;
    }
    if ($oldDraftPath !== null && $newApprovedPath !== null) {
        Storage::disk('local')->delete($oldDraftPath);
    }

    return redirect()
        ->route('kj.lo.index')
        ->with(
            'success',
            'Local Order approved and signed successfully. PTJ can now access the LO.'
        );
}

}