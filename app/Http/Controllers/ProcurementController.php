<?php

namespace App\Http\Controllers;

use App\Models\ProcurementRequest;
use App\Models\RequestItem;
use App\Models\PtjBudget;
use App\Models\Vendor;
use App\Models\VendorQuotation;
use App\Models\AuditLog;
use App\Services\AiEvaluationService;
use App\Services\ProcurementValueClassifier;
use App\Services\HigherValueSupportingDocuments;
use App\Jobs\EvaluateQuotationJob;
use App\Services\HigherValueLocalOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProcurementController extends Controller
{


        public function __construct(
            private readonly AiEvaluationService $aiEvaluationService
        ) {
        }


    /**
     * Display the PTJ role dashboard using live database data.
     *
     * Dashboard responsibilities:
     * - Show the logged-in PTJ department's current available budget.
     * - Show this PTJ staff member's requests still awaiting KJ/Bendahari approval.
     * - Show this PTJ staff member's real procurement request records.
     * - Support dashboard status tabs, search and pagination.
     *
     * This keeps the dashboard inside the existing Manage Procurement Request
     * controller instead of introducing a separate DashboardController.
     */
    public function dashboard(Request $request): View
    {
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | PTJ Assignment
        |--------------------------------------------------------------------------
        */

        if (!$user->ptj_id) {
            abort(
                403,
                'Your account is not assigned to a PTJ department.'
            );
        }

        $department = DB::table('ptj_departments')
            ->where('ptj_id', $user->ptj_id)
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Current PTJ Budget
        |--------------------------------------------------------------------------
        | Available balance = allocated - used - reserved.
        | This is the same budget rule already used by Module 2.
        */

        $budgetYear = now()->year;

        $budget = PtjBudget::where('ptj_id', $user->ptj_id)
            ->where('budget_year', $budgetYear)
            ->first();

        $availableBudget = $budget
            ? max(
                0,
                (float) $budget->allocated_amount
                - (float) $budget->used_amount
                - (float) $budget->reserved_amount
            )
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Dashboard Request Scope
        |--------------------------------------------------------------------------
        | Keep this identical to ProcurementController::index():
        | PTJ staff sees only requests created by themselves under their PTJ.
        */

        $baseQuery = ProcurementRequest::where(
                'user_id',
                $user->user_id
            )
            ->where(
                'ptj_id',
                $user->ptj_id
            );

        /*
        |--------------------------------------------------------------------------
        | Requests Pending Approval KPI
        |--------------------------------------------------------------------------
        | Pending_KJ      = waiting for KJ.
        | Approved_KJ     = KJ approved; next stage is JKSH B or LO preparation/approval.
        */

        $pendingApprovalCount = (clone $baseQuery)
            ->whereIn('request_status', [
                'Pending_Verifier',
                'Pending_KJ',
                'Approved_KJ',
                'Pending_JKSH_Verification',
                'Pending_JKSH_Correction',
                'Approved_JKSH',
            ])
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Dashboard Status Filter
        |--------------------------------------------------------------------------
        */

        $status = (string) $request->query('status', 'all');

        $allowedStatuses = [
            'all',
            'draft',
            'pending-kj',
            'pending-bendahari',
            'update',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $query = clone $baseQuery;

        switch ($status) {
            case 'draft':
                $query->where('request_status', 'Draft');
                break;

            case 'pending-kj':
                $query->where('request_status', 'Pending_KJ');
                break;

            case 'pending-bendahari':
                $query->where('request_status', 'Approved_KJ');
                break;

            case 'update':
                $query->whereIn('request_status', ['Pending_Edit', 'Pending_Verifier_Edit']);
                break;

                    case 'in-progress':
            $query->whereIn('request_status', [
                'Approved_Bendahari',
                'LO_Generated',
            ]);
            break;

            case 'completed':
                $query->where('request_status', 'Completed');
                break;

            case 'rejected':
                $query->whereIn('request_status', [
                    'Rejected_KJ',
                    'Rejected_Bendahari',
                ]);
                break;

            default:
                // All statuses.
                break;
        }

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        | Search by request title or request number such as 6 / REQ-0006 / REQ-6.
        */

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where(
                    'request_title',
                    'like',
                    '%' . $search . '%'
                );

                $normalizedSearch = strtoupper(
                    str_replace([' ', '_'], '', $search)
                );

                if (preg_match('/^(REQ-?)?\\d+$/', $normalizedSearch)) {
                    $requestId = (int) preg_replace(
                        '/\\D/',
                        '',
                        $normalizedSearch
                    );

                    $q->orWhere(
                        'procurement_request_id',
                        $requestId
                    );
                }
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve Real Dashboard Requests
        |--------------------------------------------------------------------------
        */

        $procurementRequests = $query
            ->with('localOrder.deliveryOrder')
            ->latest('created_at')
            ->paginate(5)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | User-Facing Status Labels
        |--------------------------------------------------------------------------
        | Database status values remain unchanged.
        */

        $statusLabels = [
            'Draft' => 'Draft',
            'Pending_KJ' => 'Pending KJ Approval',
            'Pending_Edit' => 'Update Required',
            'Approved_KJ' => 'KJ Approved — LO or JKSH B Pending',
            'Rejected_KJ' => 'Rejected by KJ',
            'Approved_Bendahari' => 'Approved by Bendahari',
            'Rejected_Bendahari' => 'Rejected by Bendahari',
            'LO_Generated' => 'LO Generated',
            'Awaiting_Delivery' => 'Awaiting Delivery',
            'DO_Received' => 'Delivery Received',
            'Invoice_Recorded' => 'Invoice Recorded',
            'Completed' => 'Completed',
            'Pending_Verifier' => 'Pending Verification',
            'Pending_Verifier_Edit' => 'Correction Required by Verifier',
            'Pending_JKSH_Verification' => 'JKSH B Pending Verification',
            'Pending_JKSH_Correction' => 'JKSH B Returned for Correction',
            'Approved_JKSH' => 'JKSH B Verified — LO Authorization Pending',
            'Rejected_JKSH' => 'Rejected by JKSH B',
            'Deferred_JKSH' => 'Deferred by JKSH B',
        ];

        /*
        |--------------------------------------------------------------------------
        | Greeting
        |--------------------------------------------------------------------------
        */

        $hour = now()->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        return view(
            'dashboards.ptj',
            compact(
                'greeting',
                'department',
                'budgetYear',
                'budget',
                'availableBudget',
                'pendingApprovalCount',
                'procurementRequests',
                'status',
                'search',
                'statusLabels'
            )
        );
    }

    /**
     * Display the logged-in PTJ staff's procurement requests.
     */
    public function index(Request $request)
{
    $user = Auth::user();

    /*
    |--------------------------------------------------------------------------
    | Base Query
    |--------------------------------------------------------------------------
    | PTJ staff only sees procurement requests created by themselves
    | under their own PTJ department.
    */
    $baseQuery = ProcurementRequest::where('user_id', $user->user_id)
        ->where('ptj_id', $user->ptj_id);

    /*
    |--------------------------------------------------------------------------
    | Summary Counts
    |--------------------------------------------------------------------------
    */
    $totalRequests = (clone $baseQuery)->count();

    $pendingRequests = (clone $baseQuery)
        ->whereIn('request_status', [
            'Pending_Verifier',
            'Pending_KJ',
            'Approved_KJ',
        ])
        ->count();

    $updateRequests = (clone $baseQuery)
        ->whereIn('request_status', [
            'Pending_Edit',
            'Pending_Verifier_Edit',
        ])
        ->count();

    /*
    |--------------------------------------------------------------------------
    | Status Filter
    |--------------------------------------------------------------------------
    */
    $status = $request->query('status', 'all');

    $query = clone $baseQuery;

    switch ($status) {

        case 'draft':
            $query->where('request_status', 'Draft');
            break;

        case 'pending':
            $query->whereIn('request_status', [
                'Pending_Verifier',
                'Pending_KJ',
                'Approved_KJ',
                'Pending_JKSH_Verification',
                'Pending_JKSH_Correction',
                'Approved_JKSH',
            ]);
            break;

        case 'pending-kj':
            $query->where('request_status', 'Pending_KJ');
            break;

        case 'pending-bendahari':
            $query->where('request_status', 'Approved_KJ');
            break;

        case 'update':
            $query->whereIn('request_status', [
                'Pending_Edit',
                'Pending_Verifier_Edit',
            ]);
            break;

        case 'in-progress':
            $query->where(function ($q) {
                $q->whereIn('request_status', [
                    'Approved_Bendahari',
                    'LO_Generated',
                ])->orWhere(function ($deliveryPending) {
                    $deliveryPending->where('request_status', 'Completed')
                        ->whereHas('localOrder.deliveryOrder')
                        ->whereDoesntHave('localOrder.deliveryOrder', function ($delivery) {
                            $delivery->where('payment_status', 'Paid');
                        });
                });
            });
            break;

        case 'completed':
            // Match the displayed label, retaining the existing legacy
            // behaviour for records without an associated delivery.
            $query->where('request_status', 'Completed')
                ->where(function ($q) {
                    $q->whereHas('localOrder.deliveryOrder', function ($delivery) {
                        $delivery->where('payment_status', 'Paid');
                    })->orWhereDoesntHave('localOrder.deliveryOrder');
                });
            break;

        case 'rejected':
            $query->whereIn('request_status', [
                'Rejected_KJ',
                'Rejected_JKSH',
                'Rejected_Bendahari',
            ]);
            break;

        default:
            // "All" - no additional status condition.
            break;
    }

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */
    $search = trim((string) $request->query('search', ''));

    if ($search !== '') {

        $query->where(function ($q) use ($search) {

            $q->where(
                'request_title',
                'like',
                '%' . $search . '%'
            );

            // Also allow searching using numeric request ID.
            if (ctype_digit($search)) {
                $q->orWhere(
                    'procurement_request_id',
                    (int) $search
                );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Requests
    |--------------------------------------------------------------------------
    */
    $procurementRequests = $query
        ->with('localOrder.deliveryOrder')
        ->latest('created_at')
        ->paginate(10)
        ->withQueryString();

    return view('procurement.requestList', compact(
        'procurementRequests',
        'totalRequests',
        'pendingRequests',
        'updateRequests',
        'status',
        'search'
    ));
}

    /**
     * Display the New Procurement Request form.
     *
     * UCPMS-UC-200 B2: New Procurement Request
     */
    public function create()
    {
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Verify PTJ Assignment
        |--------------------------------------------------------------------------
        */

        if (!$user->ptj_id) {
            return redirect()
                ->route('ptj.procurement.index')
                ->with(
                    'error',
                    'Your account is not assigned to a PTJ department.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Retrieve Pre-Verified Vendors
        |--------------------------------------------------------------------------
        */

        $vendors = Vendor::orderBy('company_name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Retrieve Current PTJ Budget
        |--------------------------------------------------------------------------
        */

        $budget = PtjBudget::where(
                'ptj_id',
                $user->ptj_id
            )
            ->where(
                'budget_year',
                now()->year
            )
            ->first();


        if (!$budget) {
            return redirect()
                ->route('ptj.procurement.index')
                ->with(
                    'error',
                    'No budget allocation was found for your department for the current year.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Calculate Available Budget
        |--------------------------------------------------------------------------
        */

        $availableBudget =
            (float) $budget->allocated_amount
            - (float) $budget->used_amount
            - (float) $budget->reserved_amount;


        /*
        |--------------------------------------------------------------------------
        | Display Documented View
        |--------------------------------------------------------------------------
        */

        return view(
            'procurement.newProcurement',
            compact(
                'vendors',
                'budget',
                'availableBudget'
            )
        );
    }


    /**
     * Store a new procurement request.
     *
     * UCPMS-UC-200 B2:
     * - Validate request details
     * - Save request items
     * - Validate Direct Purchase limit
     * - Check PTJ budget
     * - Save at least 3 vendor quotations
     * - Upload one PDF for each quotation
     * - Soft-reserve PTJ budget
     * - Update request status to Pending_KJ
     */
    
    
public function store(Request $request)
{
    $user = Auth::user();

    if (!$user->ptj_id) {
        return redirect()
            ->route('ptj.procurement.index')
            ->with(
                'error',
                'Your account is not assigned to a PTJ department.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Form Validation
    |--------------------------------------------------------------------------
    */

    $validated = $request->validate(
        [
            'request_title' => [
                'required', 'string', 'max:100',
            ],
            'request_description' => [
                'required', 'string',
            ],
            'items' => [
                'required', 'array', 'min:1',
            ],
            'items.*.item_name' => [
                'required', 'string', 'max:100',
            ],
            'items.*.item_description' => [
                'required', 'string',
            ],
            'items.*.quantity' => [
                'required', 'integer', 'min:1',
            ],
            'items.*.unit_price' => [
                'required', 'numeric', 'min:0.01',
            ],
            'quotations' => [
                'required', 'array', 'min:3',
            ],
            'quotations.*.vendor_id' => [
                'required',
                'integer',
                'distinct',
                'exists:vendors,vendor_id',
            ],
            'quotations.*.quotation_reference_number' => [
                'required', 'string', 'max:100',
            ],
            'quotations.*.quotation_date' => [
                'required', 'date', 'before_or_equal:today',
            ],
            'quotations.*.total_amount' => [
                'required', 'numeric', 'min:0.01',
            ],
            'quotations.*.warranty_period' => [
                'required', 'integer', 'min:0',
            ],
            'quotations.*.delivery_lead_time' => [
                'required', 'integer', 'min:0',
            ],
            'quotations.*.payment_terms' => [
                'required', 'string', 'max:255',
            ],
            'quotations.*.quotation_file' => [
                'required', 'file', 'mimes:pdf', 'max:5120',
            ],
            ...HigherValueSupportingDocuments::rules('quotations'),
        ],
        [
            'request_title.required' =>
                'Please enter the procurement request title.',

            'request_description.required' =>
                'Please enter the request description.',

            'items.required' =>
                'Please add at least one request item.',

            'items.min' =>
                'Please add at least one request item.',

            'items.*.item_name.required' =>
                'Each request item must have an item name.',

            'items.*.item_description.required' =>
                'Each request item must have a description.',

            'items.*.quantity.required' =>
                'Please enter the quantity for every item.',

            'items.*.quantity.min' =>
                'Item quantity must be at least 1.',

            'items.*.unit_price.required' =>
                'Please enter the unit price for every item.',

            'quotations.required' =>
                'At least three vendor quotations are required.',

            'quotations.min' =>
                'At least three vendor quotations are required.',

            'quotations.*.vendor_id.required' =>
                'Please select a vendor for every quotation.',

            'quotations.*.vendor_id.distinct' =>
                'The same vendor cannot be selected more than once.',

            'quotations.*.quotation_reference_number.required' =>
                'Please enter the quotation reference number.',

            'quotations.*.quotation_date.required' =>
                'Please enter the quotation date.',

            'quotations.*.total_amount.required' =>
                'Please enter the quoted amount for every vendor.',

            'quotations.*.quotation_file.required' =>
                'Please upload a quotation PDF for every vendor.',

            'quotations.*.quotation_file.mimes' =>
                'Quotation documents must be PDF files.',

            'quotations.*.quotation_file.max' =>
                'Each quotation PDF must not exceed 5 MB.',
        ]
    );

    /*
    |--------------------------------------------------------------------------
    | Calculate Estimated Amount on Server
    |--------------------------------------------------------------------------
    */

    $calculatedItems = [];
    $estimatedAmount = 0;

    foreach ($validated['items'] as $item) {
        $quantity = (int) $item['quantity'];

        $unitPrice = round(
            (float) $item['unit_price'],
            2
        );

        $totalPrice = round(
            $quantity * $unitPrice,
            2
        );

        $estimatedAmount += $totalPrice;

        $calculatedItems[] = [
            'item_name' => $item['item_name'],
            'item_description' => $item['item_description'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $totalPrice,
        ];
    }

    $estimatedAmount = round($estimatedAmount, 2);

    /*
    |--------------------------------------------------------------------------
    | Direct Purchase Limit
    |--------------------------------------------------------------------------
    */

    if ($estimatedAmount > 50000) {
        throw ValidationException::withMessages([
            'estimated_amount' =>
                'Amount exceeds RM 50,000 Direct Purchase limit.',
        ]);
    }

    if ($estimatedAmount <= 0) {
        throw ValidationException::withMessages([
            'estimated_amount' =>
                'Estimated amount must be greater than RM 0.00.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Draft — No Budget Reservation
    |--------------------------------------------------------------------------
    */

    $storedFiles = [];
    $storedPrivateFiles = [];
    $oldPrivateFiles = [];
    $draftProcurementRequest = null;

    try {
        DB::transaction(function () use (
            $request,
            $user,
            $validated,
            $calculatedItems,
            $estimatedAmount,
            &$storedFiles,
            &$storedPrivateFiles,
            &$oldPrivateFiles,
            &$draftProcurementRequest
        ) {

            /*
            |--------------------------------------------------------------------------
            | Confirm PTJ Budget Record Exists
            |--------------------------------------------------------------------------
            |
            | A Draft may be saved even when available
            | funds are insufficient.
            |
            | The actual available-budget validation and
            | reservation occur at Submit to Verifier.
            |
            */

            $budget = PtjBudget::where(
                    'ptj_id',
                    $user->ptj_id
                )
                ->where('budget_year', now()->year)
                ->first();

            if (!$budget) {
                throw ValidationException::withMessages([
                    'estimated_amount' =>
                        'No budget allocation was found for your department for the current year.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Create Draft Procurement Request
            |--------------------------------------------------------------------------
            */

            $procurementRequest = ProcurementRequest::create([
                'ptj_id' => $user->ptj_id,
                'user_id' => $user->user_id,

                'request_title' =>
                    $validated['request_title'],

                'request_description' =>
                    $validated['request_description'],

                'estimated_amount' => $estimatedAmount,

                'proposed_quotation_id' => null,
                'selection_justification' => null,

                'selected_quotation_id' => null,
                'approved_amount' => null,

                'request_status' => 'Draft',
            ]);

            $draftProcurementRequest = $procurementRequest;

            /*
            |--------------------------------------------------------------------------
            | Save Request Items
            |--------------------------------------------------------------------------
            */

            foreach ($calculatedItems as $item) {
                RequestItem::create([
                    'procurement_request_id' =>
                        $procurementRequest->procurement_request_id,

                    'item_name' => $item['item_name'],
                    'item_description' => $item['item_description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Save Vendor Quotations and PDF Files
            |--------------------------------------------------------------------------
            */

            foreach (
                $validated['quotations'] as $index => $quotation
            ) {
                $quotationFile = $request->file(
                    "quotations.$index.quotation_file"
                );

                $quotationFilePath = $quotationFile->store(
                    'procurement/quotations/'
                    . $procurementRequest->procurement_request_id,
                    'local'
                );

                $storedFiles[] = $quotationFilePath;

                $createdQuotation = VendorQuotation::create([
                    'procurement_request_id' =>
                        $procurementRequest->procurement_request_id,

                    'vendor_id' =>
                        $quotation['vendor_id'],

                    'quotation_reference_number' =>
                        $quotation['quotation_reference_number'],

                    'quotation_date' =>
                        $quotation['quotation_date'],

                    'total_amount' =>
                        $quotation['total_amount'],

                    'quotation_file_path' =>
                        $quotationFilePath,

                    'warranty_period' =>
                        $quotation['warranty_period'] ?? null,

                    'delivery_lead_time' =>
                        $quotation['delivery_lead_time'] ?? null,

                    'payment_terms' =>
                        $quotation['payment_terms'] ?? null,
                ]);

                HigherValueSupportingDocuments::storeForQuotation(
                    $request, $createdQuotation, "quotations.$index",
                    $storedPrivateFiles, $oldPrivateFiles
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Budget Is NOT Reserved During Draft
            |--------------------------------------------------------------------------
            |
            | No changes to:
            | - allocated_amount
            | - used_amount
            | - reserved_amount
            |
            */

            /*
            |--------------------------------------------------------------------------
            | Audit Log — Draft Saved
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'procurement_request_id' =>
                    $procurementRequest->procurement_request_id,
                'user_id' => $user->user_id,
                'action' => 'Procurement Draft Saved',
                'description' => 'PTJ staff saved request REQ-'
                    . str_pad($procurementRequest->procurement_request_id, 4, '0', STR_PAD_LEFT)
                    . ' as Draft. No budget was reserved.',
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Module 3 — Background AI Evaluation
        |--------------------------------------------------------------------------
        |
        | Keep existing Gemini service and queue job.
        | The request remains Draft during evaluation.
        |
        */

        if ($draftProcurementRequest) {
            try {
                $this->aiEvaluationService
                    ->prepareForEvaluation(
                        $draftProcurementRequest->fresh()
                    );

                EvaluateQuotationJob::dispatch(
                    $draftProcurementRequest->procurement_request_id
                );

            } catch (\Throwable $aiQueueException) {
                report($aiQueueException);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Successful Draft Creation
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('ptj.procurement.index')
            ->with(
                'success',
                'Procurement request saved as Draft. '
                . 'The request has not yet been submitted '
                . 'for verification.'
            );

    } catch (ValidationException $exception) {

        if (!empty($storedFiles)) {
            Storage::disk('local')->delete($storedFiles);
        }
        if ($storedPrivateFiles) {
            Storage::disk('local')->delete($storedPrivateFiles);
        }

        throw $exception;

    } catch (\Throwable $exception) {

        if (!empty($storedFiles)) {
            Storage::disk('local')->delete($storedFiles);
        }
        if ($storedPrivateFiles) {
            Storage::disk('local')->delete($storedPrivateFiles);
        }

        report($exception);

        return back()
            ->withInput()
            ->with(
                'error',
                'The procurement request could not be saved. Please try again.'
            );
    }
}



    /**
     * Display one procurement request.
     */
    public function show(
        ProcurementRequest $procurementRequest
    ): View {

        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        $procurementRequest->load([
            'user',
            'ptjDepartment',
            'items',
            'quotations.vendor',
            'selectedQuotation.vendor',
            'approvals',
            'localOrder.deliveryOrder',
        ]);


        $rejectionDecision = null;


        if (
            $procurementRequest->request_status
            === 'Rejected_KJ'
        ) {

            $rejectionDecision =
                $procurementRequest
                    ->approvals()
                    ->where(
                        'approval_stage',
                        'KJ'
                    )
                    ->where(
                        'decision',
                        'Rejected'
                    )
                    ->latest('created_at')
                    ->first();

        } elseif (
            $procurementRequest->request_status
            === 'Rejected_Bendahari'
        ) {

            $rejectionDecision =
                $procurementRequest
                    ->approvals()
                    ->where(
                        'approval_stage',
                        'Bendahari'
                    )
                    ->where(
                        'decision',
                        'Rejected'
                    )
                    ->latest('created_at')
                    ->first();

        }


        $rejectionRemarks =
            $rejectionDecision?->remarks;


        return view(
            'procurement.requestDetails',
            [
                'procurementRequest' =>
                    $procurementRequest,

                'rejectionDecision' =>
                    $rejectionDecision,

                'rejectionRemarks' =>
                    $rejectionRemarks,
            ]
        );
    }


    /**
     * Display the Edit and Resubmit Request form.
     *
     * UCPMS-UC-200 B4: Edit and Resubmit Request
     */
    public function edit(ProcurementRequest $procurementRequest)
    {
        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        /*
        |--------------------------------------------------------------------------
        | Only requests returned for amendment may be edited
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $procurementRequest->request_status,
                ['Pending_Edit', 'Pending_Verifier_Edit'],
                true
            )
        ) {

            return redirect()
                ->route(
                    'ptj.procurement.show',
                    $procurementRequest->procurement_request_id
                )
                ->with(
                    'error',
                    'This procurement request cannot currently be edited.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Load Current Request Data
        |--------------------------------------------------------------------------
        */

        $procurementRequest->load([
            'items',
            'quotations.vendor',
            'ptjDepartment',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Retrieve Return Remarks
        |--------------------------------------------------------------------------
        |
        | KJ returns use the existing approvals table.
        | Verifier returns use audit_logs.
        |
        */

        $returnRemarks = null;

        if (
            $procurementRequest->request_status
            === 'Pending_Verifier_Edit'
        ) {
            $returnLog = AuditLog::where(
                    'procurement_request_id',
                    $procurementRequest->procurement_request_id
                )
                ->where(
                    'action',
                    'Verifier Returned Procurement Request for Correction'
                )
                ->orderByDesc('audit_log_id')
                ->first();

            $returnRemarks = $returnLog?->description;

        } else {
            $returnApproval = $procurementRequest
                ->approvals()
                ->where('approval_stage', 'KJ')
                ->where('decision', 'Returned')
                ->latest('created_at')
                ->first();

            $returnRemarks = $returnApproval?->remarks;
        }


        /*
        |--------------------------------------------------------------------------
        | Retrieve Pre-Verified Vendors
        |--------------------------------------------------------------------------
        */

        $vendors = Vendor::orderBy('company_name')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Retrieve Current PTJ Budget
        |--------------------------------------------------------------------------
        */

        $budget = PtjBudget::where(
                'ptj_id',
                auth()->user()->ptj_id
            )
            ->where(
                'budget_year',
                now()->year
            )
            ->first();


        if (!$budget) {

            return redirect()
                ->route('ptj.procurement.index')
                ->with(
                    'error',
                    'No budget allocation was found for your department for the current year.'
                );
        }


        
        /*
        |--------------------------------------------------------------------------
        | Available Budget for Editing
        |--------------------------------------------------------------------------
        |
        | KJ return:
        |     Reservation is still held, so include
        |     this request's existing reserved amount.
        |
        | Verifier return:
        |     Reservation was released on return,
        |     so do NOT add the request amount again.
        |
        */

        $isVerifierReturn =
            $procurementRequest->request_status
            === 'Pending_Verifier_Edit';

        $availableBudget =
            (float) $budget->allocated_amount
            - (float) $budget->used_amount
            - (float) $budget->reserved_amount
            + (
                $isVerifierReturn
                ? 0
                : (float) $procurementRequest->budget_reservation_amount
            );

        // Current comparison and AI state are visible on the edit page.
        $procurementRequest->load([
            'aiRecommendation',
            'proposedQuotation.vendor',
        ]);

        return view('procurement.editRequest', compact(
            'procurementRequest',
            'vendors',
            'budget',
            'availableBudget',
            'returnRemarks'
        ));
    }


    /**
     * Update and resubmit a request returned by KJ.
     *
     * Full resubmission logic will be added together with
     * the Edit Procurement Request form.
     */

    public function update(
        Request $request,
        ProcurementRequest $procurementRequest
    ) {
        $user = Auth::user();


        /*
        |--------------------------------------------------------------------------
        | Ownership Check
        |--------------------------------------------------------------------------
        */

        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        $isVerifierReturn =
            $procurementRequest->request_status
            === 'Pending_Verifier_Edit';


        /*
        |--------------------------------------------------------------------------
        | Status Check
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $procurementRequest->request_status,
                ['Pending_Edit', 'Pending_Verifier_Edit'],
                true
            )
        ) {

            return redirect()
                ->route(
                    'ptj.procurement.show',
                    $procurementRequest->procurement_request_id
                )
                ->with(
                    'error',
                    'This procurement request cannot currently be edited.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate(

            [

                /*
                | General Request Details
                */

                'request_title' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'request_description' => [
                    'required',
                    'string',
                ],


                /*
                | Request Items
                */

                'items' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'items.*.item_name' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'items.*.item_description' => [
                    'required',
                    'string',
                ],

                'items.*.quantity' => [
                    'required',
                    'integer',
                    'min:1',
                ],

                'items.*.unit_price' => [
                    'required',
                    'numeric',
                    'min:0.01',
                ],


                /*
                | Vendor Quotations
                |
                | Updated UCPMS rule:
                | minimum 3 distinct vendors.
                */

                'quotations' => [
                    'required',
                    'array',
                    'min:3',
                ],

                /*
                * Existing quotation ID.
                * New quotation cards will have no quotation_id.
                */
                'quotations.*.quotation_id' => [
                    'nullable',
                    'integer',
                    'distinct',
                ],

                'quotations.*.vendor_id' => [
                    'required',
                    'integer',
                    'distinct',
                    'exists:vendors,vendor_id',
                ],

                'quotations.*.quotation_reference_number' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'quotations.*.quotation_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

                'quotations.*.total_amount' => [
                    'required',
                    'numeric',
                    'min:0.01',
                ],

                'quotations.*.warranty_period' => [
                    'required',
                    'integer',
                    'min:0',
                ],

                'quotations.*.delivery_lead_time' => [
                    'required',
                    'integer',
                    'min:0',
                ],

                'quotations.*.payment_terms' => [
                    'required',
                    'string',
                    'max:255',
                ],

                /*
                * Existing quotation:
                * PDF may remain unchanged.
                *
                * New quotation:
                * PDF requirement is checked below.
                */
                'quotations.*.quotation_file' => [
                    'nullable',
                    'file',
                    'mimes:pdf',
                    'max:5120',
                ],
                ...HigherValueSupportingDocuments::rules('quotations'),
            ],

            [

                'request_title.required' =>
                    'Please enter the procurement request title.',

                'request_description.required' =>
                    'Please enter the request description.',

                'items.required' =>
                    'Please add at least one request item.',

                'items.min' =>
                    'Please add at least one request item.',

                'items.*.item_name.required' =>
                    'Each request item must have an item name.',

                'items.*.item_description.required' =>
                    'Each request item must have a description.',

                'items.*.quantity.required' =>
                    'Please enter the quantity for every item.',

                'items.*.quantity.min' =>
                    'Item quantity must be at least 1.',

                'items.*.unit_price.required' =>
                    'Please enter the unit price for every item.',

                'quotations.required' =>
                    'At least three vendor quotations are required.',

                'quotations.min' =>
                    'At least three vendor quotations are required.',

                'quotations.*.vendor_id.required' =>
                    'Please select a vendor for every quotation.',

                'quotations.*.vendor_id.distinct' =>
                    'The same vendor cannot be selected more than once.',

                'quotations.*.quotation_reference_number.required' =>
                    'Please enter the quotation reference number.',

                'quotations.*.quotation_date.required' =>
                    'Please enter the quotation date.',

                'quotations.*.total_amount.required' =>
                    'Please enter the quoted amount for every vendor.',

                'quotations.*.warranty_period.required' =>
                    'Please enter the warranty period.',

                'quotations.*.delivery_lead_time.required' =>
                    'Please enter the delivery lead time.',

                'quotations.*.payment_terms.required' =>
                    'Please enter the payment terms.',

                'quotations.*.quotation_file.mimes' =>
                    'Quotation documents must be PDF files.',

                'quotations.*.quotation_file.max' =>
                    'Each quotation PDF must not exceed 5 MB.',
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Calculate Request Items Again on Server
        |--------------------------------------------------------------------------
        */

        $calculatedItems = [];

        $newEstimatedAmount = 0;


        foreach ($validated['items'] as $item) {

            $quantity =
                (int) $item['quantity'];


            $unitPrice =
                round(
                    (float) $item['unit_price'],
                    2
                );


            $totalPrice =
                round(
                    $quantity * $unitPrice,
                    2
                );


            $newEstimatedAmount +=
                $totalPrice;


            $calculatedItems[] = [

                'item_name' =>
                    $item['item_name'],

                'item_description' =>
                    $item['item_description'],

                'quantity' =>
                    $quantity,

                'unit_price' =>
                    $unitPrice,

                'total_price' =>
                    $totalPrice,

            ];
        }


        $newEstimatedAmount =
            round(
                $newEstimatedAmount,
                2
            );


        /*
        |--------------------------------------------------------------------------
        | Direct Purchase Limit
        |--------------------------------------------------------------------------
        */

        if ($newEstimatedAmount > 50000) {

            throw ValidationException::withMessages([

                'estimated_amount' =>
                    'Amount exceeds RM 50,000 Direct Purchase limit.',

            ]);
        }


        if ($newEstimatedAmount <= 0) {

            throw ValidationException::withMessages([

                'estimated_amount' =>
                    'Estimated amount must be greater than RM 0.00.',

            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Uploaded File Tracking
        |--------------------------------------------------------------------------
        */

        $newStoredFiles = [];
        $newPrivateFiles = [];
        $oldPrivateFiles = [];

        $needsAiReevaluation = false;

        /*
        * These files must only be deleted AFTER the database
        * transaction succeeds.
        */
        $oldFilesToDelete = [];


        try {

            DB::transaction(function () use (
                $request,
                $user,
                $validated,
                $calculatedItems,
                $newEstimatedAmount,
                $procurementRequest,
                $isVerifierReturn,
                &$needsAiReevaluation,
                &$newStoredFiles,
                &$newPrivateFiles,
                &$oldPrivateFiles,
                &$oldFilesToDelete
            ) {


                /*
                |--------------------------------------------------------------------------
                | Lock Procurement Request
                |--------------------------------------------------------------------------
                */

                $lockedRequest =
                    ProcurementRequest::where(
                        'procurement_request_id',
                        $procurementRequest->procurement_request_id
                    )
                    ->lockForUpdate()
                    ->firstOrFail();


                /*
                * Prevent a stale edit page from changing a request after
                * another process has already changed its workflow state.
                */

                
                if (
                    !in_array(
                        $lockedRequest->request_status,
                        ['Pending_Edit', 'Pending_Verifier_Edit'],
                        true
                    )
                    ||
                    (
                        (
                            $lockedRequest->request_status
                            === 'Pending_Verifier_Edit'
                        ) !== $isVerifierReturn
                    )
                ) {
                    throw ValidationException::withMessages([
                        'request_status' =>
                            'This request is no longer available for editing.',
                    ]);
                }



                if (
                    (int) $lockedRequest->user_id !== (int) $user->user_id
                    || (int) $lockedRequest->ptj_id !== (int) $user->ptj_id
                ) {
                    abort(403, 'You are not authorized to edit this request.');
                }

                /*
                |--------------------------------------------------------------------------
                | Lock Current PTJ Budget
                |--------------------------------------------------------------------------
                */

                $budget =
                    PtjBudget::where(
                        'ptj_id',
                        $user->ptj_id
                    )
                    ->where(
                        'budget_year',
                        now()->year
                    )
                    ->lockForUpdate()
                    ->first();


                if (!$budget) {

                    throw ValidationException::withMessages([

                        'estimated_amount' =>
                            'No budget allocation was found for your department for the current year.',

                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Calculate Budget Available to This Request
                |--------------------------------------------------------------------------
                */

                $oldEstimatedAmount =
                    (float) $lockedRequest->estimated_amount;


                $availableForThisRequest =
                    (float) $budget->allocated_amount
                    - (float) $budget->used_amount
                    - (float) $budget->reserved_amount
                    + ($isVerifierReturn ? 0 : (float) $lockedRequest->budget_reservation_amount);

                // Verifier corrections are saved without re-reserving.
                // Budget is rechecked on Submit to Verifier.
                if (!$isVerifierReturn && $newEstimatedAmount > $availableForThisRequest) {
                    throw ValidationException::withMessages([
                        'estimated_amount' => 'Insufficient PTJ budget to resubmit.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Update Procurement Request
                |--------------------------------------------------------------------------
                */

                
                /*
                |--------------------------------------------------------------------------
                | Save Corrections
                |--------------------------------------------------------------------------
                |
                | Verifier return -> Draft for quotation review
                | KJ return       -> Pending_KJ (existing behaviour)
                |
                */

                $lockedRequest->update([
                    'request_title' =>
                        $validated['request_title'],

                    'request_description' =>
                        $validated['request_description'],

                    'estimated_amount' =>
                        $newEstimatedAmount,

                    'request_status' =>
                        $isVerifierReturn
                        ? 'Pending_Verifier_Edit'
                        : 'Pending_KJ',

                    /*
                    | Verifier-returned corrections may change
                    | the quotations, so require PTJ to select
                    | and justify the vendor again.
                    */

                    'proposed_quotation_id' =>
                        $isVerifierReturn
                        ? null
                        : $lockedRequest->proposed_quotation_id,

                    'selection_justification' =>
                        $isVerifierReturn
                        ? null
                        : $lockedRequest->selection_justification,
                ]);


                // Snapshot evaluated quotation data before updating rows.
                $comparisonBefore = $lockedRequest->quotations()
                    ->orderBy('quotation_id')
                    ->get()
                    ->map(fn ($q) => [
                        (int) $q->quotation_id,
                        (int) $q->vendor_id,
                        round((float) $q->total_amount, 2),
                        (int) $q->warranty_period,
                        (int) $q->delivery_lead_time,
                        trim((string) $q->payment_terms),
                    ])->toJson();

                /*
                |--------------------------------------------------------------------------
                | Replace Request Items
                |--------------------------------------------------------------------------
                |
                | Since the request is still in amendment stage, replacing
                | its item rows is simpler and keeps them synchronized with
                | the submitted edit form.
                |--------------------------------------------------------------------------
                */

                RequestItem::where(
                    'procurement_request_id',
                    $lockedRequest->procurement_request_id
                )->delete();


                foreach ($calculatedItems as $item) {

                    RequestItem::create([

                        'procurement_request_id' =>
                            $lockedRequest->procurement_request_id,

                        'item_name' =>
                            $item['item_name'],

                        'item_description' =>
                            $item['item_description'],

                        'quantity' =>
                            $item['quantity'],

                        'unit_price' =>
                            $item['unit_price'],

                        'total_price' =>
                            $item['total_price'],

                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Existing Quotation Records
                |--------------------------------------------------------------------------
                */

                $existingQuotations =
                    VendorQuotation::where(
                        'procurement_request_id',
                        $lockedRequest->procurement_request_id
                    )
                    ->get()
                    ->keyBy('quotation_id');


                $submittedExistingQuotationIds = [];


                /*
                |--------------------------------------------------------------------------
                | Update Existing / Create New Quotations
                |--------------------------------------------------------------------------
                */

                foreach (
                    $validated['quotations']
                    as $index => $quotationData
                ) {

                    $quotationId =
                        $quotationData['quotation_id']
                        ?? null;


                    $newFile =
                        $request->file(
                            "quotations.$index.quotation_file"
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | Existing quotation
                    |--------------------------------------------------------------------------
                    */

                    if ($quotationId) {

                        if (
                            !$existingQuotations->has(
                                $quotationId
                            )
                        ) {

                            throw ValidationException::withMessages([

                                "quotations.$index.quotation_id" =>
                                    'Invalid quotation record.',

                            ]);
                        }


                        $quotation =
                            $existingQuotations->get(
                                $quotationId
                            );


                        $submittedExistingQuotationIds[] =
                            (int) $quotationId;


                        $originalVendorId = (int) $quotation->vendor_id;
                        if ($originalVendorId !== (int) $quotationData['vendor_id'] && !$newFile) {
                            throw ValidationException::withMessages([
                                "quotations.$index.quotation_file" =>
                                    'Changing the vendor requires uploading that vendor’s own quotation PDF.',
                            ]);
                        }
                        $quotationFilePath =
                            $quotation->quotation_file_path;


                        /*
                        * Replace PDF only when PTJ uploads a new PDF.
                        */
                        if ($newFile) {

                            $newPath =
                                $newFile->store(
                                    'procurement/quotations/'
                                    . $lockedRequest->procurement_request_id,
                                    'local'
                                );


                            $newStoredFiles[] =
                                $newPath;


                            if (
                                $quotation->quotation_file_path
                            ) {

                                $oldFilesToDelete[] =
                                    $quotation->quotation_file_path;
                            }


                            $quotationFilePath =
                                $newPath;
                        }


                        $quotation->update([

                            'vendor_id' =>
                                $quotationData['vendor_id'],

                            'quotation_reference_number' =>
                                $quotationData['quotation_reference_number'],

                            'quotation_date' =>
                                $quotationData['quotation_date'],

                            'total_amount' =>
                                $quotationData['total_amount'],

                            'quotation_file_path' =>
                                $quotationFilePath,

                            'warranty_period' =>
                                $quotationData['warranty_period'],

                            'delivery_lead_time' =>
                                $quotationData['delivery_lead_time'],

                            'payment_terms' =>
                                $quotationData['payment_terms'],

                        ]);

                        HigherValueSupportingDocuments::storeForQuotation(
                            $request, $quotation, "quotations.$index",
                            $newPrivateFiles, $oldPrivateFiles,
                            $originalVendorId !== (int) $quotationData['vendor_id']
                        );

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | New quotation
                        |--------------------------------------------------------------------------
                        |
                        | A newly added vendor must provide a PDF.
                        |--------------------------------------------------------------------------
                        */

                        if (!$newFile) {

                            throw ValidationException::withMessages([

                                "quotations.$index.quotation_file" =>
                                    'Please upload a quotation PDF for the newly added vendor.',

                            ]);
                        }


                        $newPath =
                            $newFile->store(
                                'procurement/quotations/'
                                . $lockedRequest->procurement_request_id,
                                'local'
                            );


                        $newStoredFiles[] =
                            $newPath;


                        $addedQuotation = VendorQuotation::create([

                            'procurement_request_id' =>
                                $lockedRequest->procurement_request_id,

                            'vendor_id' =>
                                $quotationData['vendor_id'],

                            'quotation_reference_number' =>
                                $quotationData['quotation_reference_number'],

                            'quotation_date' =>
                                $quotationData['quotation_date'],

                            'total_amount' =>
                                $quotationData['total_amount'],

                            'quotation_file_path' =>
                                $newPath,

                            'warranty_period' =>
                                $quotationData['warranty_period'],

                            'delivery_lead_time' =>
                                $quotationData['delivery_lead_time'],

                            'payment_terms' =>
                                $quotationData['payment_terms'],

                        ]);

                        HigherValueSupportingDocuments::storeForQuotation(
                            $request, $addedQuotation, "quotations.$index",
                            $newPrivateFiles, $oldPrivateFiles
                        );
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | Remove Deleted Existing Quotations
                |--------------------------------------------------------------------------
                |
                | Example:
                | Request originally had 4 vendors.
                | PTJ removes Vendor 4 during amendment.
                |
                | Minimum-three validation still prevents fewer than 3.
                |--------------------------------------------------------------------------
                */

                foreach (
                    $existingQuotations
                    as $existingQuotation
                ) {

                    if (
                        !in_array(
                            (int) $existingQuotation->quotation_id,
                            $submittedExistingQuotationIds,
                            true
                        )
                    ) {

                        if (
                            $existingQuotation->quotation_file_path
                        ) {

                            $oldFilesToDelete[] =
                                $existingQuotation->quotation_file_path;
                        }


                        foreach (HigherValueSupportingDocuments::DOCUMENT_FIELDS as $field => $column) {
                            if ($existingQuotation->{$column}) {
                                $oldPrivateFiles[] = $existingQuotation->{$column};
                            }
                        }

                        $existingQuotation->delete();
                    }
                }


               
                $comparisonAfter = $lockedRequest->quotations()
                    ->orderBy('quotation_id')
                    ->get()
                    ->map(fn ($q) => [
                        (int) $q->quotation_id,
                        (int) $q->vendor_id,
                        round((float) $q->total_amount, 2),
                        (int) $q->warranty_period,
                        (int) $q->delivery_lead_time,
                        trim((string) $q->payment_terms),
                    ])->toJson();

                $needsAiReevaluation = $comparisonBefore !== $comparisonAfter;

                /*
                |--------------------------------------------------------------------------
                | Budget Adjustment
                |--------------------------------------------------------------------------
                |
                | KJ return:
                | Existing reservation remains active.
                | Adjust it using old and new estimates.
                |
                | Verifier return:
                | Reservation was already released.
                | Saving as Draft must not reserve again.
                |
                */

                if (!$isVerifierReturn) {
                    // Recompute after quotation rows have been edited/deleted.
                    $proposedQuotation = $lockedRequest->proposed_quotation_id
                        ? $lockedRequest->quotations()
                            ->where('quotation_id', $lockedRequest->proposed_quotation_id)
                            ->first()
                        : null;

                    if ($lockedRequest->proposed_quotation_id && !$proposedQuotation) {
                        throw ValidationException::withMessages([
                            'proposed_quotation_id' => 'The proposed quotation is no longer available. Return the request for a new PTJ proposal.',
                        ]);
                    }

                    HigherValueSupportingDocuments::ensureComplete(
                        $lockedRequest, $proposedQuotation?->total_amount ?? $newEstimatedAmount
                    );

                    $targetCents = ProcurementValueClassifier::routingCents(
                        $newEstimatedAmount,
                        $proposedQuotation?->total_amount
                    );
                    $oldHeldCents = ProcurementValueClassifier::cents(
                        $lockedRequest->budget_reservation_amount
                    );
                    $reservedCents = ProcurementValueClassifier::cents($budget->reserved_amount);
                    $usedCents = ProcurementValueClassifier::cents($budget->used_amount);
                    $allocatedCents = ProcurementValueClassifier::cents($budget->allocated_amount);
                    $newReservedCents = $reservedCents - $oldHeldCents + $targetCents;

                    if (
                        $oldHeldCents <= 0
                        || $reservedCents < $oldHeldCents
                        || $targetCents <= 0
                        || $targetCents > ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS
                        || $newReservedCents + $usedCents > $allocatedCents
                    ) {
                        throw ValidationException::withMessages([
                            'estimated_amount' => 'Budget reservation or proposed amount is invalid. Please review the available budget.',
                        ]);
                    }

                    $budget->update(['reserved_amount' => $newReservedCents / 100]);
                    $lockedRequest->update([
                        'budget_reservation_amount' => $targetCents / 100,
                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Audit Log - Procurement Request Resubmitted
                |--------------------------------------------------------------------------
                */

                AuditLog::create([
                    'procurement_request_id' => $lockedRequest->procurement_request_id,
                    'user_id' => $user->user_id,
                    'action' => $isVerifierReturn
                        ? 'PTJ Saved Verifier-Returned Corrections'
                        : 'Procurement Request Resubmitted',
                    'description' => $isVerifierReturn
                        ? 'PTJ saved corrections to request REQ-'
                            . str_pad($lockedRequest->procurement_request_id, 4, '0', STR_PAD_LEFT)
                            . '. Status remains Pending_Verifier_Edit; no budget reserved.'
                        : 'PTJ amended request and resubmitted it to KJ.',
                ]);

             });


            /*
            |--------------------------------------------------------------------------
            | Database succeeded — now old files can safely be removed
            |--------------------------------------------------------------------------
            */

            if (!empty($oldFilesToDelete)) {

                Storage::disk('local')
                    ->delete(
                        array_unique(
                            $oldFilesToDelete
                        )
                    );
            }

            if ($oldPrivateFiles) {
                try {
                    Storage::disk('local')->delete(array_unique($oldPrivateFiles));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Module 3 - Queue AI Re-Evaluation After Resubmission
            |--------------------------------------------------------------------------
            |
            | The amended request and quotations are already committed and
            | the request status is now Pending_KJ. Reuse the same unique
            | ai_recommendations row, reset it to Pending, and queue one
            | fresh AI evaluation in the background.
            |
            */

            // KJ returns keep the original automatic AI refresh behaviour.
            // Verifier corrections refresh AI only when evaluated quotation data changes.
            if (!$isVerifierReturn || $needsAiReevaluation) {
                try {
                    $this->aiEvaluationService->prepareForEvaluation($procurementRequest->fresh());
                    EvaluateQuotationJob::dispatch($procurementRequest->procurement_request_id);
                } catch (\Throwable $aiQueueException) {
                    report($aiQueueException);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Verifier-Returned Request: Continue at PTJ Evaluation
            |--------------------------------------------------------------------------
            */

            if ($isVerifierReturn) {
                return redirect()
                    ->route(
                        'ptj.procurement.edit',
                        $procurementRequest->procurement_request_id
                    )
                    ->with(
                        'success',
                        'Corrections saved. Your request remains in correction status. '
                        . 'Review the latest AI evaluation, select your proposed vendor, '
                        . 'enter justification and submit the request to the Verifier again.'
                    );
            }



            /*
            |--------------------------------------------------------------------------
            | B4 Success
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('ptj.procurement.index')
                ->with(
                    'success',
                    'Procurement request updated and resubmitted successfully for KJ approval.'
                );


        } catch (ValidationException $exception) {

            /*
            * Any newly uploaded files must be removed because
            * the database transaction was rolled back.
            */

            if (!empty($newStoredFiles)) {

                Storage::disk('local')
                    ->delete(
                        $newStoredFiles
                    );
            }
            if ($newPrivateFiles) {
                Storage::disk('local')->delete($newPrivateFiles);
            }


            throw $exception;


        } catch (\Throwable $exception) {

            if (!empty($newStoredFiles)) {

                Storage::disk('local')
                    ->delete(
                        $newStoredFiles
                    );
            }
            if ($newPrivateFiles) {
                Storage::disk('local')->delete($newPrivateFiles);
            }


            report($exception);


            return back()
                ->withInput()
                ->with(
                    'error',
                    'The procurement request could not be resubmitted. Please try again.'
                );
        }
    }
    

    /**
     * Stage 2: Display PTJ Quotation Evaluation.
     */
    public function evaluateQuotations(
        ProcurementRequest $procurementRequest
    ): View {

        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        if ($procurementRequest->request_status !== 'Draft') {
            abort(
                403,
                'Only Draft procurement requests can be evaluated at the PTJ proposal stage.'
            );
        }

        $procurementRequest->load([
            'user',
            'ptjDepartment',
            'items',
            'quotations.vendor',
            'aiRecommendation',
            'proposedQuotation.vendor',
        ]);

        return view(
            'procurement.quotationEvaluation',
            compact('procurementRequest')
        );
    }


    /**
     * Stage 2: Save PTJ Proposed Vendor and Justification.
     */
    public function saveProposedQuotation(
        Request $request,
        ProcurementRequest $procurementRequest
    ) {

        $user = Auth::user();

        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate(
            [
                'proposed_quotation_id' => [
                    'required',
                    'integer',
                ],

                'selection_justification' => [
                    'required',
                    'string',
                ],
                ...HigherValueSupportingDocuments::rules('supporting_documents'),
            ],
            [
                'proposed_quotation_id.required' =>
                    'Please select a vendor quotation.',

                'selection_justification.required' =>
                    'Please explain why you selected this vendor.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Save Proposal Within Database Transaction
        |--------------------------------------------------------------------------
        */

        $newPrivateFiles = [];
        $oldPrivateFiles = [];
        try {
            DB::transaction(function () use (
            $request,
            &$newPrivateFiles,
            &$oldPrivateFiles,
            $user,
            $procurementRequest,
            $validated
        ) {

            $lockedRequest = ProcurementRequest::where(
                    'procurement_request_id',
                    $procurementRequest->procurement_request_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Ownership Validation
            |--------------------------------------------------------------------------
            */

            if (
                (int) $lockedRequest->user_id
                    !== (int) $user->user_id
                ||
                (int) $lockedRequest->ptj_id
                    !== (int) $user->ptj_id
            ) {
                abort(
                    403,
                    'You are not authorized to modify this procurement request.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Only Draft Requests Can Be Modified
            |--------------------------------------------------------------------------
            */

            if ($lockedRequest->request_status !== 'Draft') {
                throw ValidationException::withMessages([
                    'request_status' =>
                        'This request is no longer available for PTJ quotation selection.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Selected Quotation
            |--------------------------------------------------------------------------
            */

            $selectedQuotation = $lockedRequest
                ->quotations()
                ->where(
                    'quotation_id',
                    $validated['proposed_quotation_id']
                )
                ->first();

            if (!$selectedQuotation) {
                throw ValidationException::withMessages([
                    'proposed_quotation_id' =>
                        'The selected quotation does not belong to this procurement request.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Direct Purchase Limit
            |--------------------------------------------------------------------------
            */

            if ((float) $selectedQuotation->total_amount > 50000) {
                throw ValidationException::withMessages([
                    'proposed_quotation_id' =>
                        'The selected quotation exceeds the RM50,000 Direct Purchase limit.',
                ]);
            }

            foreach ($lockedRequest->quotations as $quote) {
                HigherValueSupportingDocuments::storeForQuotation(
                    $request, $quote, 'supporting_documents.' . $quote->quotation_id,
                    $newPrivateFiles, $oldPrivateFiles
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Save PTJ Proposal
            |--------------------------------------------------------------------------
            |
            | Do not change the request status.
            | Do not approve the quotation.
            | Do not reserve any budget.
            |
            */

            $lockedRequest->update([
                'proposed_quotation_id' =>
                    $selectedQuotation->quotation_id,

                'selection_justification' =>
                    $validated['selection_justification'],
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
                    'PTJ Proposed Vendor Quotation',

                'description' =>
                    'PTJ staff proposed quotation ID '
                    . $selectedQuotation->quotation_id
                    . ' for request REQ-'
                    . str_pad(
                        $lockedRequest->procurement_request_id,
                        4,
                        '0',
                        STR_PAD_LEFT
                    )
                    . '. Selection justification was recorded. '
                    . 'Provisional routing: '
                    . ProcurementValueClassifier::category(
                        $lockedRequest->estimated_amount,
                        $selectedQuotation->total_amount
                    )
                    . '. Request remains Draft and no budget was reserved.',
            ]);
        });
        } catch (\Throwable $exception) {
            if ($newPrivateFiles) {
                Storage::disk('local')->delete($newPrivateFiles);
            }
            throw $exception;
        }
        if ($oldPrivateFiles) {
            try {
                Storage::disk('local')->delete(array_unique($oldPrivateFiles));
            } catch (\Throwable $exception) {
                report($exception); // DB already committed; do not delete new files.
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Success
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'ptj.procurement.evaluate',
                $procurementRequest->procurement_request_id
            )
            ->with(
                'success',
                'Proposed vendor and justification saved successfully. '
                . 'The request remains Draft and has not been submitted to the Verifier.'
            );
    }


    /**
     * Submit a Draft procurement request to the PTJ Verifier.
     *
     * This action:
     * 1. Saves the proposed quotation and justification.
     * 2. Validates the PTJ budget.
     * 3. Reserves max(estimated, proposed quotation) exactly once.
     * 4. Changes Draft to Pending_Verifier.
     *
     * It does NOT approve the quotation or send it to KJ.
     */
    public function submitToVerifier(
        Request $request,
        ProcurementRequest $procurementRequest
    ) {
        $user = Auth::user();

        $this->ensureRequestBelongsToLoggedInPtj(
            $procurementRequest
        );

        $validated = $request->validate(
            [
                'proposed_quotation_id' => [
                    'required',
                    'integer',
                ],
                'selection_justification' => [
                    'required',
                    'string',
                    'max:2000',
                ],
                ...HigherValueSupportingDocuments::rules('supporting_documents'),
            ],
            [
                'proposed_quotation_id.required' =>
                    'Please select a vendor before submitting.',
                'selection_justification.required' =>
                    'Please enter your vendor selection justification.',
            ]
        );

        $newPrivateFiles = [];
        $oldPrivateFiles = [];
        try {
            DB::transaction(function () use (
            $request,
            &$newPrivateFiles,
            &$oldPrivateFiles,
            $procurementRequest,
            $validated,
            $user
        ) {
            /*
            |--------------------------------------------------------------------------
            | 1. Lock Procurement Request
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
            | 2. Recheck Owner and Workflow State
            |--------------------------------------------------------------------------
            */

            if (
                (int) $lockedRequest->user_id !== (int) $user->user_id
                ||
                (int) $lockedRequest->ptj_id !== (int) $user->ptj_id
            ) {
                abort(
                    403,
                    'You are not authorized to submit this request.'
                );
            }

            if (!in_array($lockedRequest->request_status, ['Draft', 'Pending_Verifier_Edit'], true)) {
                throw ValidationException::withMessages([
                    'request_status' =>
                        'Only Draft or Verifier-returned requests can be submitted to the Verifier.',
                ]);
            }

            // PTJ must have had a chance to review the refreshed
            // recommendation before resubmitting a Verifier-returned request.
            if ($lockedRequest->request_status === 'Pending_Verifier_Edit') {
                $aiStatus = $lockedRequest->aiRecommendation?->api_status;
                if (in_array($aiStatus, ['Pending', 'Processing'], true)) {
                    throw ValidationException::withMessages([
                        'ai_evaluation' => 'Gemini is still evaluating the changed quotations. Refresh the page after the evaluation finishes.',
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Validate Proposed Quotation
            |--------------------------------------------------------------------------
            */

            $proposedQuotation = $lockedRequest
                ->quotations()
                ->where(
                    'quotation_id',
                    $validated['proposed_quotation_id']
                )
                ->first();

            if (!$proposedQuotation) {
                throw ValidationException::withMessages([
                    'proposed_quotation_id' =>
                        'This quotation does not belong to the request.',
                ]);
            }

            $quotationAmount = (float) $proposedQuotation->total_amount;
            $estimatedAmount = (float) $lockedRequest->estimated_amount;

            if (
                $estimatedAmount <= 0
                || $estimatedAmount > 50000
                || $quotationAmount <= 0
                || $quotationAmount > 50000
            ) {
                throw ValidationException::withMessages([
                    'proposed_quotation_id' =>
                        'The procurement amounts must be greater than RM0 '
                        . 'and must not exceed the RM50,000 Direct Purchase limit.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Confirm at Least Three Distinct Vendors
            |--------------------------------------------------------------------------
            */

            $vendorCount = $lockedRequest
                ->quotations()
                ->distinct()
                ->count('vendor_id');

            if ($vendorCount < 3) {
                throw ValidationException::withMessages([
                    'proposed_quotation_id' =>
                        'At least three distinct vendor quotations are required.',
                ]);
            }

            foreach ($lockedRequest->quotations as $quote) {
                HigherValueSupportingDocuments::storeForQuotation(
                    $request, $quote, 'supporting_documents.' . $quote->quotation_id,
                    $newPrivateFiles, $oldPrivateFiles
                );
            }
            HigherValueSupportingDocuments::ensureComplete(
                $lockedRequest, $quotationAmount
            );

            /*
            |--------------------------------------------------------------------------
            | 5. Lock Current-Year PTJ Budget
            |--------------------------------------------------------------------------
            |
            | Locking prevents concurrent requests from
            | using the same available budget.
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
                        'No PTJ budget record was found for the current year.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Calculate Available Budget
            |--------------------------------------------------------------------------
            |
            | Available = Allocated - Used - Reserved
            |
            | Monetary comparisons use integer cents.
            |--------------------------------------------------------------------------
            */

            $allocatedCents = (int) round(
                (float) $budget->allocated_amount * 100
            );

            $usedCents = (int) round(
                (float) $budget->used_amount * 100
            );

            $reservedCents = (int) round(
                (float) $budget->reserved_amount * 100
            );

            $availableCents = $allocatedCents
                - $usedCents
                - $reservedCents;

            // Hold enough for BOTH the estimate and preferred vendor.
            $routingCents = ProcurementValueClassifier::routingCents(
                $estimatedAmount,
                $quotationAmount
            );

            if ($routingCents > $availableCents) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'Insufficient PTJ budget. Available budget: RM '
                        . number_format(
                            max(0, $availableCents) / 100,
                            2
                        )
                        . '. Please review your request before submitting.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Reserve Routing Budget Once
            |--------------------------------------------------------------------------
            |
            | Store the held amount per request, so returns, rejection
            | and LO approval can release it without guessing.
            |--------------------------------------------------------------------------
            */

            $newReservedAmount = (
                $reservedCents + $routingCents
            ) / 100;

            $budget->update([
                'reserved_amount' => $newReservedAmount,
            ]);

            /*
            |--------------------------------------------------------------------------
            | 8. Save Vendor Proposal and Submit to Verifier
            |--------------------------------------------------------------------------
            */

            $lockedRequest->update([
                'proposed_quotation_id' =>
                    $proposedQuotation->quotation_id,

                'selection_justification' =>
                    $validated['selection_justification'],

                'budget_reservation_amount' => $routingCents / 100,
                'request_status' =>
                    'Pending_Verifier',
            ]);

            /*
            |--------------------------------------------------------------------------
            | 9. Audit Log
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'procurement_request_id' =>
                    $lockedRequest->procurement_request_id,

                'user_id' => $user->user_id,

                'action' =>
                    'PTJ Submitted Procurement Request to Verifier',

                'description' =>
                    'PTJ staff submitted request REQ-'
                    . str_pad(
                        $lockedRequest->procurement_request_id,
                        4,
                        '0',
                        STR_PAD_LEFT
                    )
                    . ' to the PTJ Verifier. Proposed quotation ID: '
                    . $proposedQuotation->quotation_id
                    . '. Routing category: '
                    . ProcurementValueClassifier::category($estimatedAmount, $quotationAmount)
                    . '. Reserved budget (larger of estimate and proposal): RM '
                    . number_format($routingCents / 100, 2)
                    . '.',
            ]);
        });
        } catch (\Throwable $exception) {
            if ($newPrivateFiles) {
                Storage::disk('local')->delete($newPrivateFiles);
            }
            throw $exception;
        }
        if ($oldPrivateFiles) {
            try {
                Storage::disk('local')->delete(array_unique($oldPrivateFiles));
            } catch (\Throwable $exception) {
                report($exception); // DB already committed; do not delete new files.
            }
        }

        return redirect()
            ->route('ptj.procurement.index')
            ->with(
                'success',
                'Procurement request successfully submitted to the '
                . 'PTJ Verifier. The routing amount has been reserved.'
            );
    }

    public function viewQuotation(VendorQuotation $vendorQuotation)
    {
        $user = Auth::user();
        $request = $vendorQuotation->procurementRequest;

        abort_unless($user && $user->is_active && $request, 403);

        $samePtj = $user->ptj_id !== null
            && (int) $user->ptj_id === (int) $request->ptj_id;

        $isOwner = (int) $user->user_id === (int) $request->user_id;

        $decision = $request->jkshBDecision;

        $allowed = match ($user->role) {

            'ptj' => $samePtj && $isOwner,

            'verifier' => $samePtj
                && !$isOwner
                && $request->request_status === 'Pending_Verifier',

            'kj' => $samePtj && (
                $request->request_status === 'Pending_KJ'
                || $request->approvals()
                    ->where('approval_stage', 'KJ')
                    ->where('user_id', $user->user_id)
                    ->exists()
            ),

            'bendahari' => (
                $request->request_status === 'Pending_JKSH_Verification'
                && ProcurementValueClassifier::category(
                    $request->estimated_amount,
                    $request->approved_amount
                ) === 'higher'
                && $decision?->verification_status === 'Pending'
            ) || (
                $decision?->verification_status === 'Verified'
                && (int) $decision->verified_by_user_id === (int) $user->user_id
            ) || $request->approvals()
                ->where('approval_stage', 'Bendahari')
                ->where('user_id', $user->user_id)
                ->exists(),

            'finance_officer' => $samePtj
                && $user->canPrepareLocalOrder()
                && !$request->localOrder
                && (int) $request->selected_quotation_id
                    === (int) $vendorQuotation->quotation_id
                && (
                    HigherValueLocalOrder::eligible($request)
                    || (
                        $request->request_status === 'Approved_KJ'
                        && ProcurementValueClassifier::isLowerValue(
                            $request->estimated_amount,
                            $request->approved_amount ?? 0
                        )
                    )
                ),

            default => false,
        };

        abort_unless($allowed, 403);

        $path = $vendorQuotation->quotation_file_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404
        );

        return Storage::disk('local')->response(
            $path,
            'Quotation-' . $vendorQuotation->quotation_id . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }



    /**
     * Ensure PTJ staff cannot access another user's
     * procurement request by manually changing the URL.
     */
    private function ensureRequestBelongsToLoggedInPtj(
        ProcurementRequest $procurementRequest
    ): void {
        $user = Auth::user();

        if (
            $procurementRequest->user_id !== $user->user_id ||
            $procurementRequest->ptj_id !== $user->ptj_id
        ) {
            abort(403, 'You are not authorized to access this procurement request.');
        }
    }
}