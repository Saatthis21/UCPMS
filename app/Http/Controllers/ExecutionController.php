<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\DeliveryOrder;
use App\Services\ProcurementValueClassifier;
use App\Services\HigherValueLocalOrder;
use App\Services\LocalOrderDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExecutionController extends Controller
{
    /**
     * B1: Display PTJ Active Orders.
     *
     * Approved_Bendahari:
     * Ready for Local Order preparation.
     *
     * LO_Generated:
     * Local Order generated and the order remains active
     * while waiting for physical vendor delivery.
     */
    public function activeOrders(Request $request): View
    {
        $user = auth()->user();

        $stage = $request->query('stage', 'all');

        $search = trim(
            (string) $request->query('search', '')
        );


        /*
        |--------------------------------------------------------------------------
        | Base Active Order Query
        |--------------------------------------------------------------------------
        |
        | Only orders belonging to the logged-in PTJ are visible.
        |
        */
        $baseQuery = ProcurementRequest::query()
            ->where('ptj_id', $user->ptj_id)
            ->whereIn('request_status', [
                'LO_Generated',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Summary Counts
        |--------------------------------------------------------------------------
        */
        $totalActiveOrders = (clone $baseQuery)->count();

        $readyForLO = (clone $baseQuery)
            ->where(
                'request_status',
                'Approved_Bendahari'
            )
            ->count();

        $generatedLO = (clone $baseQuery)
            ->where(
                'request_status',
                'LO_Generated'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Stage Filter
        |--------------------------------------------------------------------------
        */
        if ($stage === 'ready') {

            $baseQuery->where(
                'request_status',
                'Approved_Bendahari'
            );

        } elseif ($stage === 'generated') {

            $baseQuery->where(
                'request_status',
                'LO_Generated'
            );

        } else {

            $stage = 'all';
        }


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        |
        | Search by:
        | - Request title
        | - Request ID
        | - Winning vendor company name
        |
        */
        if ($search !== '') {

            $baseQuery->where(function ($query) use ($search) {

                $query->where(
                    'request_title',
                    'like',
                    '%' . $search . '%'
                );


                /*
                |--------------------------------------------------------------
                | Request ID Search
                |--------------------------------------------------------------
                |
                | Supports searches such as:
                | 15
                | REQ-0015
                |
                */
                if (
                    preg_match(
                        '/(\d+)/',
                        $search,
                        $matches
                    )
                ) {
                    $query->orWhere(
                        'procurement_request_id',
                        (int) $matches[1]
                    );
                }


                /*
                |--------------------------------------------------------------
                | Winning Vendor Search
                |--------------------------------------------------------------
                */
                $query->orWhereHas(
                    'selectedQuotation.vendor',
                    function ($vendorQuery) use ($search) {

                        $vendorQuery->where(
                            'company_name',
                            'like',
                            '%' . $search . '%'
                        );
                    }
                );

            });
        }


        /*
        |--------------------------------------------------------------------------
        | Retrieve Active Orders
        |--------------------------------------------------------------------------
        */
        $activeOrders = $baseQuery
            ->with([
                'selectedQuotation.vendor',
                'localOrder',
            ])
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();


        return view(
            'execution.activeOrder',
            compact(
                'activeOrders',
                'totalActiveOrders',
                'readyForLO',
                'generatedLO',
                'stage',
                'search'
            )
        );
    }


    
public function draftLO(
    ProcurementRequest $procurementRequest
): View|RedirectResponse {

    $user = auth()->user();

    abort_unless($user?->canPrepareLocalOrder(), 403);

    if (
        $user->ptj_id === null
        || (int) $user->ptj_id !== (int) $procurementRequest->ptj_id
    ) {
        abort(403, 'You cannot prepare an LO for this department.');
    }

    $procurementRequest->load([
        'ptjDepartment',
        'user',
        'items',
        'selectedQuotation.vendor',
        'localOrder',
    ]);

    $higherValue = HigherValueLocalOrder::eligible($procurementRequest);
    $lowerValue = $procurementRequest->request_status === 'Approved_KJ'
        && ProcurementValueClassifier::isLowerValue(
            $procurementRequest->estimated_amount,
            $procurementRequest->approved_amount ?? 0
        );
    abort_unless($higherValue || $lowerValue, 409,
        'This request is not eligible for LO preparation.');

    if ($procurementRequest->localOrder) {
        return redirect()
            ->route('finance.lo.index')
            ->with('info', 'A Local Order already exists.');
    }

    abort_unless(
        $procurementRequest->selectedQuotation
        && (int) $procurementRequest
            ->selectedQuotation
            ->procurement_request_id
            === (int) $procurementRequest->procurement_request_id,
        409,
        'The approved quotation is invalid.'
    );

    abort_if(
        $procurementRequest->items->isEmpty(),
        409,
        'No request items were found.'
    );

    // Reuse the existing LO preparation form.
    return view(
        'execution.draftLO',
        compact('procurementRequest')
    );
}



    /**
     * B1: Validate the Draft LO and generate the official Local Order PDF.
     */
    
public function generateLO(
    Request $request,
    ProcurementRequest $procurementRequest
): RedirectResponse {

    $user = auth()->user();

    abort_unless($user?->canPrepareLocalOrder(), 403);

    if (
        $user->ptj_id === null
        || (int) $user->ptj_id !== (int) $procurementRequest->ptj_id
    ) {
        abort(403);
    }

    $procurementRequest->load([
        'ptjDepartment',
        'user',
        'items',
        'selectedQuotation.vendor',
        'localOrder',
    ]);

    $higherValue = HigherValueLocalOrder::eligible($procurementRequest);
    $lowerValue = $procurementRequest->request_status === 'Approved_KJ'
        && ProcurementValueClassifier::isLowerValue(
            $procurementRequest->estimated_amount,
            $procurementRequest->approved_amount ?? 0
        );
    abort_unless($higherValue || $lowerValue, 409,
        'This request is not eligible for LO generation.');

    abort_if(
        $procurementRequest->localOrder,
        409,
        'A Local Order already exists.'
    );

    abort_unless(
        $procurementRequest->selectedQuotation
        && (int) $procurementRequest
            ->selectedQuotation
            ->procurement_request_id
            === (int) $procurementRequest->procurement_request_id,
        409,
        'The selected quotation is invalid.'
    );

    abort_if(
        $procurementRequest->items->isEmpty(),
        409,
        'No procurement items were found.'
    );

    $validated = $request->validate([
        'required_delivery_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        'unit_prices' => ['required', 'array'],
        'unit_prices.*' => [
            'required', 'numeric', 'min:0', 'decimal:0,2'
        ],

    ]);

    $loItems = [];
    $totalCents = 0;

    foreach ($procurementRequest->items as $item) {
        $id = $item->request_item_id;

        if (!array_key_exists($id, $validated['unit_prices'])) {
            return back()->withInput()->withErrors([
                'unit_prices' => 'A unit price is missing.',
            ]);
        }

        $priceCents = (int) round(
            (float) $validated['unit_prices'][$id] * 100
        );

        $quantity = (int) $item->quantity;

        $lineCents = $priceCents * $quantity;
        $totalCents += $lineCents;

        $loItems[] = [
            'request_item_id' => $id,
            'item_name' => $item->item_name,
            'item_description' => $item->item_description,
            'quantity' => $quantity,
            'unit_price' => $priceCents / 100,
            'line_total' => $lineCents / 100,
        ];
    }

    $approvedCents = (int) round(
        (float) $procurementRequest->approved_amount * 100
    );

    if ($totalCents !== $approvedCents) {
        return back()->withInput()->withErrors([
            'lo_total' =>
                'The LO itemized total must equal the approved '
                . 'quotation amount of RM '
                . number_format($approvedCents / 100, 2) . '.',
        ]);
    }

    $loNumber = 'LO-' . now()->format('Y') . '-'
        . str_pad(
            (string) $procurementRequest->procurement_request_id,
            6,
            '0',
            STR_PAD_LEFT
        );

    $loDate = now()->toDateString();
    $totalAmount = $totalCents / 100;

    $deliveryDate = $validated['required_delivery_date'];
    $details = LocalOrderDocument::details($procurementRequest, null);
    $details['prepared_by_user_id'] = (int) $user->user_id;
    $details['prepared_by_name'] = $user->user_name;
    $details['prepared_by_role'] = 'Finance Officer';
    $details['prepared_at'] = now()->toDateTimeString();
    $pdfContents = LocalOrderDocument::render(
        $details, $loItems, $loNumber, $loDate, $deliveryDate, $totalCents
    );

    // Keep both new branches private. Legacy lower-value files are still readable.
    $branch = $higherValue ? 'higher_value' : 'lower_value';
    $filePath = 'local_orders/' . $branch . '/' . $loNumber . '-' . Str::uuid() . '.draft.pdf';

    $storedPath = null;

    try {
        DB::transaction(function () use (
            $procurementRequest,
            $user,
            $loNumber,
            $loDate,
            $totalAmount,
            $filePath,
            $pdfContents,
            $higherValue,
            $details,
            $loItems,
            $deliveryDate,
            &$storedPath
        ) {
            $locked = ProcurementRequest::where(
                'procurement_request_id',
                $procurementRequest->procurement_request_id
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $higherValue
                    ? HigherValueLocalOrder::eligible($locked)
                    : ($locked->request_status === 'Approved_KJ'
                        && ProcurementValueClassifier::isLowerValue(
                            $locked->estimated_amount,
                            $locked->approved_amount ?? 0
                        )),
                409
            );

            if (
                $user->ptj_id === null
                || (int) $user->ptj_id !== (int) $locked->ptj_id
            ) {
                abort(403);
            }

            abort_if(
                LocalOrder::where(
                    'procurement_request_id',
                    $locked->procurement_request_id
                )->exists(),
                409,
                'A Local Order already exists.'
            );

            abort_unless(
                (int) $locked->selected_quotation_id
                    === (int) $procurementRequest->selected_quotation_id
                && (int) round((float) $locked->approved_amount * 100)
                    === (int) round($totalAmount * 100),
                409,
                'The approved quotation or amount has changed.'
            );

            LocalOrderDocument::validateItems($loItems, $locked);
            $disk = Storage::disk('local');
            $storedPath = $filePath;
            $stored = $disk->put($filePath, $pdfContents);
            if (!$stored) {
                throw new \RuntimeException('Unable to store the Local Order PDF.');
            }

            $localOrder = LocalOrder::create([
                'procurement_request_id' =>
                    $locked->procurement_request_id,
                'selected_quotation_id' =>
                    $locked->selected_quotation_id,
                'lo_number' => $loNumber,
                'lo_date' => $loDate,
                'total_amount' => $totalAmount,
                'lo_file_path' => $filePath,
                'lo_status' => 'Draft',
                'required_delivery_date' => $deliveryDate,
                'document_details' => $details,
            ]);
            $localOrder->items()->createMany($loItems);

            // Preserve Approved_KJ / Approved_JKSH until the relevant LO approver acts.
            // Do not convert the budget reservation while this LO is Draft.

            AuditLog::create([
                'procurement_request_id' =>
                    $locked->procurement_request_id,
                'user_id' => $user->user_id,
                'action' => 'Finance Officer Generated Draft LO',
                'description' =>
                    'Finance Officer prepared Local Order '
                    . $loNumber
                    . ($higherValue
                        ? ' for separate Bendahari LO approval.'
                        : ' for separate KJ LO approval.'),
            ]);
        });
    } catch (\Throwable $exception) {
        $disk = Storage::disk('local');
        if ($storedPath) {
            $disk->delete($storedPath);
        }

        throw $exception;
    }

    return redirect()
        ->route('finance.lo.index', ['tab' => 'prepared'])
        ->with(
            'success',
            'Local Order ' . $loNumber
            . ($higherValue
                ? ' has been prepared and sent for Bendahari LO approval.'
                : ' has been prepared and sent for KJ LO approval.')
        );
}


    /**
     * Display the already-generated official Local Order PDF.
     */
    
public function showLocalOrder(
    LocalOrder $localOrder
): BinaryFileResponse {

    $user = auth()->user();

    $localOrder->load('procurementRequest');

    $procurement = $localOrder->procurementRequest;

    abort_unless($procurement, 404);

    $role = $user?->role;

    if ($role === 'ptj') {
        abort_unless(
            (int) $user->ptj_id === (int) $procurement->ptj_id,
            403
        );

        abort_unless(
            in_array(
                $localOrder->lo_status,
                ['Generated', 'Delivered', 'Closed'],
                true
            )
            && in_array(
                $procurement->request_status,
                [
                    'LO_Generated',
                    'Delivered',
                    'Delivery_Received',
                    'Completed',
                ],
                true
            ),
            403,
            'This Local Order has not yet received final LO approval.'
        );
    } elseif ($role === 'kj') {
        abort_unless(
            (int) $user->ptj_id === (int) $procurement->ptj_id
                && !HigherValueLocalOrder::isPrivatePdfPath($localOrder->lo_file_path)
                && $procurement->request_status !== 'Approved_JKSH'
                && ProcurementValueClassifier::category(
                    $procurement->estimated_amount, $procurement->approved_amount
                ) === 'lower',
            403
        );
    } elseif ($role === 'bendahari') {
        // The Bendahari PDF route is for higher-value LOs only.
        // Higher-value route is established by its secured PDF and verified
        // JKSH B decision, even when the final price is below RM20,000.
        abort_unless(
            HigherValueLocalOrder::isPrivatePdfPath($localOrder->lo_file_path)
            && $procurement->jkshBDecision?->committee_decision === 'Approved'
            && $procurement->jkshBDecision?->verification_status === 'Verified',
            403
        );
    } elseif ($role === 'finance_officer') {
        abort_unless(
            $user->canPrepareLocalOrder()
            && (int) $user->ptj_id === (int) $procurement->ptj_id,
            403
        );
    } else {
        abort(403);
    }

    $diskName = LocalOrderDocument::disk($localOrder->lo_file_path);
    // A higher-value LO must never fall back to a public PDF.
    abort_if(
        (ProcurementValueClassifier::category(
            $procurement->estimated_amount, $procurement->approved_amount
        ) === 'higher'
        || ($procurement->jkshBDecision?->committee_decision === 'Approved'
            && $procurement->jkshBDecision?->verification_status === 'Verified'))
        && $diskName !== 'local',
        403
    );

    abort_unless(
        $localOrder->lo_file_path
        && Storage::disk($diskName)->exists(
            $localOrder->lo_file_path
        ),
        404,
        'Local Order PDF not found.'
    );

    return response()->file(
        Storage::disk($diskName)->path(
            $localOrder->lo_file_path
        ),
        [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Content-Disposition' =>
                'inline; filename="'
                . $localOrder->lo_number
                . '.pdf"',
        ]
    );
}


    /**
     * Display the PTJ delivery confirmation form.
     */
    public function confirmDelivery(
        LocalOrder $localOrder
    ): View|RedirectResponse {

        $user = auth()->user();


        /*
        |--------------------------------------------------------------------------
        | Load Related Procurement Data
        |--------------------------------------------------------------------------
        */

        $localOrder->load([
            'procurementRequest.ptjDepartment',
            'procurementRequest.items',
            'selectedQuotation.vendor',
            'deliveryOrder',
        ]);


        $procurementRequest =
            $localOrder->procurementRequest;

        $selectedQuotation =
            $localOrder->selectedQuotation;

        $vendor =
            $selectedQuotation?->vendor;


        /*
        |--------------------------------------------------------------------------
        | PTJ Ownership Protection
        |--------------------------------------------------------------------------
        */

        abort_if(
            !$procurementRequest
            || (int) $procurementRequest->ptj_id
                !== (int) $user->ptj_id,
            403
        );


        /*
        |--------------------------------------------------------------------------
        | Delivery Can Only Be Confirmed After LO Generation
        |--------------------------------------------------------------------------
        */

        if (
            $procurementRequest->request_status !== 'LO_Generated'
            || $localOrder->lo_status !== 'Generated'
        ) {

            return redirect()
                ->route('ptj.orders.index')
                ->with(
                    'error',
                    'Delivery can only be confirmed for a generated Local Order.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Prevent Duplicate Delivery Record
        |--------------------------------------------------------------------------
        */

        if ($localOrder->deliveryOrder) {

            return redirect()
                ->route('ptj.orders.index')
                ->with(
                    'error',
                    'Delivery has already been recorded for this Local Order.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Required Relationship Validation
        |--------------------------------------------------------------------------
        */

        if (!$selectedQuotation || !$vendor) {

            return redirect()
                ->route('ptj.orders.index')
                ->with(
                    'error',
                    'The approved vendor information could not be found.'
                );
        }


        return view(
            'execution.orderDetails',
            compact(
                'localOrder',
                'procurementRequest',
                'selectedQuotation',
                'vendor'
            )
        );
    }

    /**
     * Store the PTJ delivery confirmation,
     * Delivery Order, invoice and vendor rating.
     */
    public function storeDelivery(
        Request $request,
        LocalOrder $localOrder
    ): RedirectResponse {

        $user = auth()->user();


        /*
        |--------------------------------------------------------------------------
        | Validate PTJ Input
        |--------------------------------------------------------------------------
        |
        | Phase 1 requires PDF delivery documentation.
        |
        | The 5 MB limit is an implementation safeguard for this university
        | prototype. It is not a Phase 1 business rule.
        |
        */

        $validated = $request->validate(
            [
                'delivery_date' => [
                    'required',
                    'date',
                    'before_or_equal:today',
                ],

                'do_number' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'do_pdf' => [
                    'required',
                    'file',
                    'mimes:pdf',
                    'max:5120',
                ],

                'invoice_reference' => ['required', 'string', 'max:100'],

                'invoice_pdf' => [
                    'required',
                    'file',
                    'mimes:pdf',
                    'max:5120',
                ],

                'vendor_rating' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:5',
                ],

                'delivery_comments' => [
                    'nullable',
                    'string',
                ],
            ],
            [
                'delivery_date.required' =>
                    'Actual Delivery Date is required.',

                'delivery_date.before_or_equal' =>
                    'Delivery Date cannot be in the future.',

                'do_number.required' =>
                    'Delivery Order Number is required.',

                'do_pdf.required' =>
                    'Delivery Order PDF is required.',

                'do_pdf.mimes' =>
                    'Delivery Order must be a PDF file.',

                'do_pdf.max' =>
                    'Delivery Order PDF must not exceed 5 MB.',

                'invoice_pdf.required' =>
                    'Vendor Invoice PDF is required.',

                'invoice_pdf.mimes' =>
                    'Vendor Invoice must be a PDF file.',

                'invoice_pdf.max' =>
                    'Vendor Invoice PDF must not exceed 5 MB.',

                'vendor_rating.required' =>
                    'Vendor Rating is required.',

                'vendor_rating.integer' =>
                    'Vendor Rating must be between 1 and 5.',

                'vendor_rating.min' =>
                    'Vendor Rating must be at least 1.',

                'vendor_rating.max' =>
                    'Vendor Rating cannot exceed 5.',
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Prepare Safe File Names
        |--------------------------------------------------------------------------
        */

        $doFilePath = null;

        $invoiceFilePath = null;


        try {

            /*
            |--------------------------------------------------------------------------
            | Store Uploaded Documents
            |--------------------------------------------------------------------------
            */

            $doFileName =
                'DO-'
                . $localOrder->local_order_id
                . '-'
                . Str::uuid()
                . '.pdf';


            $invoiceFileName =
                'INV-'
                . $localOrder->local_order_id
                . '-'
                . Str::uuid()
                . '.pdf';


            $doFilePath =
                $request
                    ->file('do_pdf')
                    ->storeAs(
                        'private_delivery_orders/do',
                        $doFileName,
                        'local'
                    );


            $invoiceFilePath =
                $request
                    ->file('invoice_pdf')
                    ->storeAs(
                        'private_delivery_orders/invoices',
                        $invoiceFileName,
                        'local'
                    );


            if (!$doFilePath || !$invoiceFilePath) {
                throw new \RuntimeException('Could not store delivery documents.');
            }

            /*
            |--------------------------------------------------------------------------
            | Database Transaction
            |--------------------------------------------------------------------------
            */

            DB::transaction(
                function () use (
                    $localOrder,
                    $user,
                    $validated,
                    $doFilePath,
                    $invoiceFilePath
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | Lock Local Order
                    |--------------------------------------------------------------------------
                    |
                    | Prevent two browser submissions from creating the same delivery
                    | record at the same time.
                    |
                    */

                    $lockedLocalOrder =
                        LocalOrder::where(
                            'local_order_id',
                            $localOrder->local_order_id
                        )
                            ->lockForUpdate()
                            ->firstOrFail();


                    $lockedLocalOrder->load([
                        'procurementRequest',
                        'selectedQuotation.vendor',
                        'deliveryOrder',
                    ]);


                    $procurementRequest =
                        $lockedLocalOrder
                            ->procurementRequest;


                    $selectedQuotation =
                        $lockedLocalOrder
                            ->selectedQuotation;


                    $vendor =
                        $selectedQuotation?->vendor;


                    /*
                    |--------------------------------------------------------------------------
                    | Re-check PTJ Ownership
                    |--------------------------------------------------------------------------
                    */

                    abort_if(
                        !$procurementRequest
                        || (int) $procurementRequest->ptj_id
                            !== (int) $user->ptj_id,
                        403
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Re-check Workflow State
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $procurementRequest->request_status
                            !== 'LO_Generated'
                        || $lockedLocalOrder->lo_status
                            !== 'Generated'
                    ) {

                        throw new \RuntimeException(
                            'This Local Order is no longer available for delivery confirmation.'
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Duplicate Protection
                    |--------------------------------------------------------------------------
                    */

                    if ($lockedLocalOrder->deliveryOrder) {

                        throw new \RuntimeException(
                            'Delivery has already been recorded for this Local Order.'
                        );
                    }


                    if (!$vendor) {

                        throw new \RuntimeException(
                            'The approved vendor could not be identified.'
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Create Delivery Record
                    |--------------------------------------------------------------------------
                    |
                    | Normal successful delivery is matched against the generated LO.
                    |
                    */

                    $delivery = DeliveryOrder::create(
                        [
                            'local_order_id' =>
                                $lockedLocalOrder
                                    ->local_order_id,

                            'user_id' =>
                                $user->user_id,

                            'do_number' =>
                                trim($validated['do_number']),

                            'do_pdf_path' =>
                                $doFilePath,

                            'invoice_pdf_path' =>
                                $invoiceFilePath,
                            'invoice_reference' => trim($validated['invoice_reference']),

                            'payment_status' =>
                                'Pending',
                            'invoice_verification_status' => 'Pending',

                            'delivery_date' =>
                                $validated['delivery_date'],

                            'vendor_rating' =>
                                (int) $validated['vendor_rating'],

                            'delivery_comments' =>
                                isset(
                                    $validated['delivery_comments']
                                )
                                    ? trim(
                                        $validated[
                                            'delivery_comments'
                                        ]
                                    )
                                    : null,

                            'delivery_order_status' =>
                                'Matched',
                        ]
                    );


                    $delivery->update(['ir_number' => $this->newIrNumber($delivery)]);

                    /*
                    |--------------------------------------------------------------------------
                    | Update Local Order
                    |--------------------------------------------------------------------------
                    */

                    $lockedLocalOrder->update(
                        [
                            'lo_status' =>
                                'Delivered',
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Update Procurement Request
                    |--------------------------------------------------------------------------
                    |
                    | Based on the settled Phase 1 B2 workflow:
                    | successful PTJ delivery documentation completes this request stage,
                    | while payment remains Pending for Bendahari.
                    |
                    */

                    $procurementRequest->update(
                        [
                            'request_status' =>
                                'Completed',
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Recalculate Vendor Average Rating
                    |--------------------------------------------------------------------------
                    |
                    | delivery_orders.vendor_rating:
                    | individual PTJ score = integer 1–5
                    |
                    | vendors.vendor_rating:
                    | average score = decimal(3,2)
                    |
                    */

                    $averageVendorRating =
                        DeliveryOrder::whereHas(
                            'localOrder.selectedQuotation',
                            function ($query) use ($vendor) {

                                $query->where(
                                    'vendor_id',
                                    $vendor->vendor_id
                                );
                            }
                        )
                            ->avg('vendor_rating');


                    $vendor->update(
                        [
                            'vendor_rating' =>
                                round(
                                    (float)
                                    $averageVendorRating,
                                    2
                                ),
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Audit Log
                    |--------------------------------------------------------------------------
                    */

                    AuditLog::create(
                        [
                            'procurement_request_id' =>
                                $procurementRequest
                                    ->procurement_request_id,

                            'user_id' =>
                                $user->user_id,

                            'action' =>
                                'PTJ Confirmed Delivery',

                            'description' =>
                                'PTJ confirmed delivery for Local Order '
                                . $lockedLocalOrder->lo_number
                                . ' using Delivery Order '
                                . trim($validated['do_number'])
                                . '. Supplier invoice ' . $delivery->invoice_reference . ' registered as ' . $delivery->ir_number
                                . '. DO and invoice documents were uploaded, '
                                . 'vendor rating '
                                . (int) $validated['vendor_rating']
                                . '/5 was recorded, payment status set to Pending, '
                                . 'and request status updated from LO_Generated to Completed.',
                        ]
                    );
                }
            );


        } catch (\Throwable $exception) {

            /*
            |--------------------------------------------------------------------------
            | Remove Stored Files if Database Operation Failed
            |--------------------------------------------------------------------------
            */

            if (
                $doFilePath
                && Storage::disk('local')
                    ->exists($doFilePath)
            ) {

                Storage::disk('local')
                    ->delete($doFilePath);
            }


            if (
                $invoiceFilePath
                && Storage::disk('local')
                    ->exists($invoiceFilePath)
            ) {

                Storage::disk('local')
                    ->delete($invoiceFilePath);
            }


            throw $exception;
        }


        /*
        |--------------------------------------------------------------------------
        | Success
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('ptj.orders.index')
            ->with(
                'success',
                'Delivery confirmed successfully. The Delivery Order and invoice have been recorded and sent to KJ for invoice verification.'
            );
    }

    /**
     * Display Bendahari pending payment records.
     */
    public function pendingPayments(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        $search = trim(
            (string) $request->query('search', '')
        );


        /*
        |--------------------------------------------------------------------------
        | Base Pending Payment Query
        |--------------------------------------------------------------------------
        |
        | Phase 1 B3:
        | Bendahari sees records where payment_status = Pending.
        |
        */

        $query = DeliveryOrder::query()->readyForPayment()
            ->where(
                'payment_status',
                'Pending'
            )
            ->with([
                'user',

                'localOrder.procurementRequest.ptjDepartment',

                'localOrder.selectedQuotation.vendor',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Search Filter
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {

            $query->where(
                function ($paymentQuery) use ($search) {

                    /*
                    |--------------------------------------------------------------
                    | Delivery Order Number
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->where(
                        'do_number',
                        'like',
                        '%' . $search . '%'
                    )->orWhere('ir_number', 'like', '%' . $search . '%')
                        ->orWhere('invoice_reference', 'like', '%' . $search . '%');


                    /*
                    |--------------------------------------------------------------
                    | Local Order Number
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder',
                        function ($localOrderQuery) use ($search) {

                            $localOrderQuery->where(
                                'lo_number',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | Procurement Request
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.procurementRequest',
                        function ($requestQuery) use ($search) {

                            $requestQuery->where(
                                'request_title',
                                'like',
                                '%' . $search . '%'
                            );


                            /*
                            |------------------------------------------------------
                            | Allow REQ-0002 or just 2
                            |------------------------------------------------------
                            */

                            $numericSearch =
                                preg_replace(
                                    '/\D/',
                                    '',
                                    $search
                                );


                            if (
                                $numericSearch !== ''
                                && ctype_digit($numericSearch)
                            ) {

                                $requestQuery->orWhere(
                                    'procurement_request_id',
                                    (int) $numericSearch
                                );
                            }
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | Vendor
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.selectedQuotation.vendor',
                        function ($vendorQuery) use ($search) {

                            $vendorQuery->where(
                                'company_name',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | PTJ Department
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.procurementRequest.ptjDepartment',
                        function ($ptjQuery) use ($search) {

                            $ptjQuery->where(
                                'department_name',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Pending Payment Summary
        |--------------------------------------------------------------------------
        */

        $totalPendingPayments =
            DeliveryOrder::readyForPayment()->where(
                'payment_status',
                'Pending'
            )->count();


        $totalPendingAmount =
            DeliveryOrder::readyForPayment()->where(
                'delivery_orders.payment_status',
                'Pending'
            )
                ->join(
                    'local_orders',
                    'delivery_orders.local_order_id',
                    '=',
                    'local_orders.local_order_id'
                )
                ->sum(
                    'local_orders.total_amount'
                );


        /*
        |--------------------------------------------------------------------------
        | Payment Records
        |--------------------------------------------------------------------------
        */

        $pendingPayments =
            $query
                ->latest('created_at')
                ->paginate(10)
                ->withQueryString();


        return view(
            'execution.pendingPayment',
            compact(
                'pendingPayments',
                'totalPendingPayments',
                'totalPendingAmount',
                'search'
            )
        );
    }

    /**
     * Display Bendahari processed payment history.
     */
    public function paymentHistory(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        $search = trim(
            (string) $request->query('search', '')
        );


        /*
        |--------------------------------------------------------------------------
        | Paid Payment Query
        |--------------------------------------------------------------------------
        */

        $query = DeliveryOrder::query()
            ->where(
                'payment_status',
                'Paid'
            )
            ->with([
                'user',

                'localOrder.procurementRequest.ptjDepartment',

                'localOrder.selectedQuotation.vendor',
            ]);


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {

            $query->where(
                function ($paymentQuery) use ($search) {

                    /*
                    |--------------------------------------------------------------
                    | DO Number
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->where(
                        'do_number',
                        'like',
                        '%' . $search . '%'
                    )->orWhere('ir_number', 'like', '%' . $search . '%')
                        ->orWhere('invoice_reference', 'like', '%' . $search . '%');
                    $paymentQuery->orWhere('voucher_details->number', 'like', '%' . $search . '%');


                    /*
                    |--------------------------------------------------------------
                    | LO Number
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder',
                        function ($localOrderQuery) use ($search) {

                            $localOrderQuery->where(
                                'lo_number',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | Procurement Request
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.procurementRequest',
                        function ($requestQuery) use ($search) {

                            $requestQuery->where(
                                'request_title',
                                'like',
                                '%' . $search . '%'
                            );


                            $numericSearch =
                                preg_replace(
                                    '/\D/',
                                    '',
                                    $search
                                );


                            if (
                                $numericSearch !== ''
                                && ctype_digit($numericSearch)
                            ) {

                                $requestQuery->orWhere(
                                    'procurement_request_id',
                                    (int) $numericSearch
                                );
                            }
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | Vendor
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.selectedQuotation.vendor',
                        function ($vendorQuery) use ($search) {

                            $vendorQuery->where(
                                'company_name',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );


                    /*
                    |--------------------------------------------------------------
                    | PTJ Department
                    |--------------------------------------------------------------
                    */

                    $paymentQuery->orWhereHas(
                        'localOrder.procurementRequest.ptjDepartment',
                        function ($ptjQuery) use ($search) {

                            $ptjQuery->where(
                                'department_name',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );
                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | History Summary
        |--------------------------------------------------------------------------
        */

        $totalPaidPayments =
            DeliveryOrder::where(
                'payment_status',
                'Paid'
            )->count();


        $totalPaidAmount =
            DeliveryOrder::where(
                'delivery_orders.payment_status',
                'Paid'
            )
                ->join(
                    'local_orders',
                    'delivery_orders.local_order_id',
                    '=',
                    'local_orders.local_order_id'
                )
                ->sum(
                    'local_orders.total_amount'
                );


        /*
        |--------------------------------------------------------------------------
        | Records
        |--------------------------------------------------------------------------
        */

        $paymentHistory =
            $query
                ->orderByRaw('COALESCE(paid_at, updated_at) DESC')
                ->paginate(10)
                ->withQueryString();


        return view(
            'execution.paymentHistory',
            compact(
                'paymentHistory',
                'totalPaidPayments',
                'totalPaidAmount',
                'search'
            )
        );
    }

    /**
     * Display the details of one pending payment.
     */
    private function deliveryDocumentDisk(?string $path): string
    {
        return str_starts_with((string) $path, 'private_delivery_orders/') ? 'local' : 'public';
    }

    private function paymentReviewPrefix(): string
    {
        return match (auth()->user()?->role) {
            'kj' => 'kj.invoices',
            'ptj' => 'ptj.invoices',
            'finance_officer' => 'finance.vouchers',
            'bendahari' => 'bendahari.payments',
            default => abort(403),
        };
    }

    private function authorizePaymentReview(DeliveryOrder $delivery): void
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active, 403);
        $delivery->loadMissing('localOrder.procurementRequest');
        $procurement = $delivery->localOrder?->procurementRequest;
        abort_unless($procurement, 404);
        if ($user->role === 'bendahari') {
            abort_unless($delivery->payment_status === 'Paid' ||
                $delivery->hasApprovedVoucher(), 403);
            return;
        }
        abort_unless(in_array($user->role, ['ptj', 'kj', 'finance_officer'], true), 403);
        // Central approvers may review prepared vouchers across all PTJs.
        // Every other reviewer remains limited to their assigned department.
        if (!$user->canApproveVoucher()) {
            abort_unless($user->ptj_id !== null
                && (int) $user->ptj_id === (int) $procurement->ptj_id, 403);
        }
        if ($user->role === 'finance_officer') {
            abort_unless($user->canPrepareVoucher() || $user->canApproveVoucher(), 403);
            abort_unless($delivery->invoice_verification_status === 'Verified' &&
                $delivery->invoice_verified_by && $delivery->invoice_verified_at, 403);
            if ($user->canApproveVoucher()) {
                abort_unless($delivery->payment_status === 'Paid' || $delivery->hasCurrentVoucher(), 403);
            }
        }
    }

    private function newIrNumber(DeliveryOrder $delivery): string
    {
        return 'IR-' . now()->year . '-' . str_pad((string) $delivery->getKey(), 6, '0', STR_PAD_LEFT);
    }

    private function authorizeFinanceVoucher(DeliveryOrder $delivery, bool $approving = false): void
    {
        $user = auth()->user();
        abort_unless($approving ? $user?->canApproveVoucher() : $user?->canPrepareVoucher(), 403);
        $this->authorizePaymentReview($delivery);
    }

    public function invoiceWorkflowQueue(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user && $user->is_active
            && in_array($user->role, ['ptj', 'kj', 'finance_officer'], true), 403);
        $centralApprover = $user->canApproveVoucher();
        abort_unless($centralApprover || $user->ptj_id !== null, 403);
        $query = DeliveryOrder::query()
            ->with(['localOrder.procurementRequest.ptjDepartment', 'localOrder.selectedQuotation.vendor']);
        if (!$centralApprover) {
            $query->whereHas('localOrder.procurementRequest', fn ($q) => $q->where('ptj_id', $user->ptj_id));
        }
        if ($user->role === 'finance_officer') {
            abort_unless($user->canPrepareVoucher() || $user->canApproveVoucher(), 403);
            $query->where('invoice_verification_status', 'Verified')
                ->whereNotNull('invoice_verified_by')->whereNotNull('invoice_verified_at');
            if ($user->canApproveVoucher()) {
                $query->where(fn ($q) => $q->where('payment_status', 'Paid')->orWhere(fn ($q) => $q->preparedVoucher()));
            }
        } elseif ($user->role === 'kj') {
            $query->where('payment_status', 'Pending');
        }
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('do_number', 'like', "%{$search}%")
                    ->orWhere('ir_number', 'like', "%{$search}%")
                    ->orWhere('invoice_reference', 'like', "%{$search}%")
                    ->orWhereHas('localOrder', fn ($lo) => $lo->where('lo_number', 'like', "%{$search}%"))
                    ->orWhereHas('localOrder.procurementRequest', fn ($r) => $r->where('request_title', 'like', "%{$search}%"));
            });
        }
        $records = $query->latest('updated_at')->paginate(10)->withQueryString();
        $prefix = $this->paymentReviewPrefix();
        return view('execution.invoiceWorkflowQueue', compact('records', 'prefix', 'search'));
    }

    public function decideInvoice(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'kj', 403);
        $this->authorizePaymentReview($deliveryOrder);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['verify', 'return'])],
            'reason' => ['required_if:decision,return', 'nullable', 'string', 'max:1000'],
            'invoice_revision' => ['required', 'string', 'size:64'],
        ]);
        $oldVoucher = null; $oldEvidence = null;
        DB::transaction(function () use ($deliveryOrder, $data, &$oldVoucher, &$oldEvidence) {
            $delivery = $this->lockPaymentRecord($deliveryOrder);
            $this->authorizePaymentReview($delivery);
            $this->requirePaymentCondition($delivery->payment_status === 'Pending'
                && (in_array($delivery->invoice_verification_status, [null, 'Pending'], true)
                    || ($data['decision'] === 'return' && $delivery->invoice_verification_status === 'Verified')),
                'This invoice is no longer awaiting verification.');
            $this->requirePaymentCondition(hash_equals(hash('sha256', (string) $delivery->invoice_pdf_path), $data['invoice_revision']),
                'The invoice has changed. Refresh and review the current document.');
            if ($data['decision'] === 'verify') {
                // Ensure delivery/LO/invoice and payable amount are valid before verification.
                $this->paymentVoucherContext($delivery);
                $delivery->update(['invoice_verification_status' => 'Verified',
                    'invoice_verified_by' => auth()->id(), 'invoice_verified_at' => now(),
                    'invoice_return_reason' => null]);
                $this->logPaymentActivity($delivery, 'KJ Verified Invoice', 'Invoice verified for ' . $delivery->ir_number . ' (' . $delivery->invoice_reference . ').');
            } else {
                $oldVoucher = $delivery->voucher_file_path;
                $oldEvidence = $delivery->payment_evidence_path;
                // Keep the existing voucher number, but discard the superseded approval and PDF.
                $voucher = $delivery->voucher_details ?? [];
                unset($voucher['approved_by'], $voucher['approved_by_user_id'], $voucher['approved_at']);
                $delivery->update(['invoice_verification_status' => 'Returned',
                    'voucher_approved_by' => null, 'voucher_approved_at' => null,
                    'voucher_details' => $delivery->voucher_details === null ? null : $voucher,
                    'voucher_file_path' => null, 'payment_evidence_path' => null,
                    'invoice_verified_by' => null, 'invoice_verified_at' => null,
                    'invoice_return_reason' => $data['reason']]);
                $this->logPaymentActivity($delivery, 'KJ Returned Invoice', ($delivery->ir_number ?? $delivery->do_number)
                    . ': ' . $data['reason'] . '. Any prior voucher approval and evidence invalidated.');
            }
        });
        if ($oldVoucher) Storage::disk('local')->delete($oldVoucher);
        if ($oldEvidence) Storage::disk('local')->delete($oldEvidence);
        return back()->with('success', $data['decision'] === 'verify'
            ? 'Invoice verified. Finance Officer can now prepare the payment voucher.'
            : 'Invoice returned to PTJ for correction.');
    }

    public function resubmitInvoice(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'ptj', 403);
        $this->authorizePaymentReview($deliveryOrder);
        $request->validate(['invoice_reference' => ['required', 'string', 'max:100'], 'invoice_pdf' => ['required', 'file', 'mimes:pdf', 'max:5120']]);
        $newPath = null; $oldPath = null;
        try {
            DB::transaction(function () use ($request, $deliveryOrder, &$newPath, &$oldPath) {
                $delivery = $this->lockPaymentRecord($deliveryOrder);
                $this->authorizePaymentReview($delivery);
                $this->requirePaymentCondition($delivery->payment_status === 'Pending'
                    && $delivery->invoice_verification_status === 'Returned', 'Only returned invoices can be replaced.');
                $oldPath = $delivery->invoice_pdf_path;
                $newPath = 'private_delivery_orders/invoices/INV-' . Str::uuid() . '.pdf';
                if (!Storage::disk('local')->put($newPath, $request->file('invoice_pdf')->getContent())) {
                    throw new \RuntimeException('Could not save the corrected invoice.');
                }
                $delivery->update(['invoice_pdf_path' => $newPath,
                    'invoice_reference' => trim($request->input('invoice_reference')),
                    'ir_number' => $delivery->ir_number ?? $this->newIrNumber($delivery),
                    'invoice_verification_status' => 'Pending',
                    'invoice_verified_by' => null, 'invoice_verified_at' => null,
                    'invoice_return_reason' => null]);
                $this->logPaymentActivity($delivery, 'PTJ Resubmitted Invoice', 'Corrected supplier invoice ' . $delivery->invoice_reference
                    . ' registered under ' . $delivery->ir_number . ' and sent to KJ for verification.');
            });
        } catch (\Throwable $exception) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $exception;
        }
        if ($oldPath) Storage::disk($this->deliveryDocumentDisk($oldPath))->delete($oldPath);
        return back()->with('success', 'Corrected invoice submitted to KJ.');
    }


    public function paymentDetails(
        DeliveryOrder $deliveryOrder
    ): View|RedirectResponse {

        $this->authorizePaymentReview($deliveryOrder);

        /*
        |--------------------------------------------------------------------------
        | Load Complete Payment Context
        |--------------------------------------------------------------------------
        */

        $deliveryOrder->load([
            'user',

            'localOrder.procurementRequest.ptjDepartment',

            'localOrder.procurementRequest.user',

            'localOrder.selectedQuotation.vendor',
            'localOrder.items',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Required Relationship Check
        |--------------------------------------------------------------------------
        */

        $localOrder =
            $deliveryOrder->localOrder;


        $procurementRequest =
            $localOrder?->procurementRequest;


        $selectedQuotation =
            $localOrder?->selectedQuotation;


        $vendor =
            $selectedQuotation?->vendor;


        if (
            !$localOrder
            || !$procurementRequest
            || !$selectedQuotation
            || !$vendor
        ) {

            return redirect()
                ->route(
                    $this->paymentReviewPrefix() . '.index'
                )
                ->with(
                    'error',
                    'The payment record is missing required procurement information.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Payment Record Protection
        |--------------------------------------------------------------------------
        |
        | Financial Review can be opened for:
        |
        | Pending = actionable
        | Paid    = read-only history
        |
        */

        if (
            !in_array(
                $deliveryOrder->payment_status,
                ['Pending', 'Paid'],
                true
            )
        ) {

            return redirect()
                ->route(
                    $this->paymentReviewPrefix() . '.index'
                )
                ->with(
                    'error',
                    'This payment record is not available for review.'
                );
        }


        return view(
            'execution.paymentDetail',
            compact(
                'deliveryOrder',
                'localOrder',
                'procurementRequest',
                'selectedQuotation',
                'vendor'
            )
        );
    }

    // Payment voucher preparation, review and simulated payment.
    private function authorizePaymentBendahari(): void
    {
        abort_unless(auth()->user()?->role === 'bendahari' && auth()->user()->is_active, 403);
    }

    private function requirePaymentCondition(bool $condition, string $message): void
    {
        if (!$condition) {
            throw ValidationException::withMessages(['payment' => $message]);
        }
    }

    private function lockPaymentRecord(DeliveryOrder $deliveryOrder): DeliveryOrder
    {
        return DeliveryOrder::query()->lockForUpdate()->findOrFail($deliveryOrder->getKey());
    }

    /** The approved LO, not editable request estimates, is the source of the voucher. */
    private function paymentVoucherContext(DeliveryOrder $delivery): array
    {
        $this->requirePaymentCondition($delivery->payment_status === 'Pending', 'This payment is no longer pending.');
        $this->requirePaymentCondition(filled($delivery->invoice_reference) && filled($delivery->ir_number),
            'Supplier invoice number and IR are required. Return the invoice to PTJ for correction.');
        $delivery->load(['localOrder.procurementRequest.ptjDepartment', 'localOrder.selectedQuotation.vendor', 'localOrder.items']);
        $lo = $delivery->localOrder;
        $request = $lo?->procurementRequest;
        $quote = $lo?->selectedQuotation;
        $vendor = $quote?->vendor;
        $this->requirePaymentCondition($delivery->delivery_order_status === 'Matched'
            && $lo?->lo_status === 'Delivered' && $request && $request->request_status === 'Completed' && $quote && $vendor && $request->ptjDepartment,
            'A matched delivery and completed Local Order are required.');
        $this->requirePaymentCondition($lo->lo_file_path && $delivery->do_pdf_path && $delivery->invoice_pdf_path
            && Storage::disk(LocalOrderDocument::disk($lo->lo_file_path))->exists($lo->lo_file_path)
            && Storage::disk($this->deliveryDocumentDisk($delivery->do_pdf_path))->exists($delivery->do_pdf_path)
            && Storage::disk($this->deliveryDocumentDisk($delivery->invoice_pdf_path))->exists($delivery->invoice_pdf_path),
            'The Local Order, Delivery Order and supplier invoice PDFs must all be available.');
        $amount = ProcurementValueClassifier::cents($lo->total_amount);
        $this->requirePaymentCondition($amount > 0 && $request->approved_amount !== null
            && $amount === ProcurementValueClassifier::cents($request->approved_amount)
            && $amount === ProcurementValueClassifier::cents($quote->total_amount)
            && (int) $request->selected_quotation_id === (int) $quote->getKey()
            && (int) $quote->procurement_request_id === (int) $request->getKey(),
            'The Local Order amount or quotation does not match the approved request.');
        // Earlier LOs may lack stored itemization. Do not invent prices or quantities.
        $items = LocalOrderDocument::storedItems($lo);
        if (count($items)) {
            $sum = 0;
            foreach ($items as $item) {
                $line = ProcurementValueClassifier::cents($item['line_total']);
                $this->requirePaymentCondition($item['quantity'] > 0 && $line >= 0
                    && $line === $item['quantity'] * ProcurementValueClassifier::cents($item['unit_price']),
                    'Stored Local Order itemization is inconsistent.');
                $sum += $line;
            }
            $this->requirePaymentCondition($sum === $amount, 'Stored Local Order items do not match the payable amount.');
        } else {
            $items = [['item_name' => $lo->document_details['request_title'] ?? $request->request_title,
                'quantity' => null, 'line_total' => number_format($amount / 100, 2, '.', '')]];
        }

        // Snapshot document metadata only; line items remain in local_order_items.
        $metadata = [
            'lo_number' => $lo->lo_number,
            'do_number' => $delivery->do_number,
            'invoice_reference' => $delivery->invoice_reference,
            'ir_number' => $delivery->ir_number,
            'payee' => $lo->document_details['vendor_name'] ?? $vendor->company_name,
            'department' => $lo->document_details['department_name'] ?? $request->ptjDepartment->department_name,
            'amount_cents' => $amount,
            'method' => 'EFT — Simulated',
            'items_hash' => hash('sha256', json_encode($items, JSON_THROW_ON_ERROR)),
            'documents_hash' => hash('sha256', json_encode([
                $lo->lo_file_path, $delivery->do_pdf_path, $delivery->invoice_pdf_path,
            ], JSON_THROW_ON_ERROR)),
        ];
        return [$metadata, $items];
    }

    private function logPaymentActivity(DeliveryOrder $delivery, string $action, string $description): void
    {
        AuditLog::create([
            'procurement_request_id' => $delivery->localOrder->procurement_request_id,
            'user_id' => auth()->user()->getKey(),
            'action' => $action,
            'description' => $description,
        ]);
    }

    /**
     * Generate directly from the approved LO. If correcting a pending voucher,
     * replace its PDF and invalidate any evidence linked to the previous version.
     */
    public function generatePaymentVoucher(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        $this->authorizeFinanceVoucher($deliveryOrder);
        $data = $request->validate([
            'invoice_reference' => ['prohibited'],
            'voucher_revision' => ['nullable', 'string', 'size:64'],
        ]);

        $newPath = null;
        $oldPath = null;
        $oldEvidence = null;
        try {
            DB::transaction(function () use ($deliveryOrder, $data, &$newPath, &$oldPath, &$oldEvidence) {
                $delivery = $this->lockPaymentRecord($deliveryOrder);
                $this->authorizeFinanceVoucher($delivery);
                [$voucher, $items] = $this->paymentVoucherContext($delivery);
                $existing = $delivery->voucher_details ?? [];
                $oldPath = $delivery->voucher_file_path;
                $oldEvidence = $delivery->payment_evidence_path;

                if ($oldPath) {
                    $this->requirePaymentCondition(
                        isset($data['voucher_revision'])
                        && hash_equals(hash('sha256', $oldPath), $data['voucher_revision']),
                        'A voucher already exists or has changed. Open the current record to correct it.'
                    );
                } else {
                    $this->requirePaymentCondition(empty($data['voucher_revision']),
                        'The voucher record changed. Refresh the page and try again.');
                }

                // Reuse the existing number, including unfinished drafts from the previous workflow.
                $voucher['number'] = $existing['number'] ?? ('PV-' . now()->year . '-'
                    . str_pad((string) $delivery->getKey(), 6, '0', STR_PAD_LEFT));
                $voucher['drafted_at'] = now()->toDateTimeString();
                $voucher['drafted_by'] = auth()->user()->user_name;
                // Existing metadata keys retained for historical record compatibility.
                $voucher['confirmed_at'] = $voucher['drafted_at'];
                $voucher['reviewed_by'] = $voucher['drafted_by'];
                $voucher['reviewed_staff_id'] = auth()->user()->staff_id;
                $voucher['reviewed_role'] = 'Finance Officer';
                $voucher['generation_mode'] = 'finance_direct';
                $voucher['prepared_by_user_id'] = auth()->id();

                // Additional PDF display information; prefer the original LO snapshot.
                // Preserve the LO snapshot; this submission requires a new approval.
                $lo = $delivery->localOrder;
                $voucher['vendor_ssm'] = $lo->document_details['vendor_ssm']
                    ?? $lo->selectedQuotation->vendor->ssm_number;
                $voucher['request_reference'] = $lo->document_details['request_reference']
                    ?? ('REQ-' . str_pad((string) $lo->procurement_request_id, 4, '0', STR_PAD_LEFT));

                $pdf = Pdf::loadView('execution.paymentVoucherPdf', compact('voucher', 'items'))
                    ->setPaper('a4', 'portrait')->output();
                $newPath = 'payment_vouchers/' . Str::uuid() . '.pdf';
                if (!Storage::disk('local')->put($newPath, $pdf)) {
                    throw new \RuntimeException('Could not save payment voucher PDF.');
                }

                $delivery->update([
                    'voucher_details' => $voucher,
                    'voucher_file_path' => $newPath,
                    'voucher_approved_by' => null,
                    'voucher_approved_at' => null,
                    'payment_evidence_path' => null,
                ]);
                $this->logPaymentActivity($delivery, $oldPath ? 'Payment Voucher Regenerated' : 'Payment Voucher Submitted',
                    $voucher['number'] . ' submitted for approval for ' . $voucher['ir_number']
                    . ($oldPath ? '. Previous approval and evidence invalidated.' : '.'));
            });
        } catch (\Throwable $exception) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        // Superseded files are removed only after the replacement transaction succeeds.
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        if ($oldEvidence) Storage::disk('local')->delete($oldEvidence);

        return back()->with('success', 'Payment voucher submitted for Finance Officer approval. Payment remains pending.');
    }

    public function approvePaymentVoucher(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        $this->authorizeFinanceVoucher($deliveryOrder, true);
        $data = $request->validate(['voucher_revision' => ['required', 'string', 'size:64']]);
        $newPath = null; $oldPath = null; $oldEvidence = null;
        try {
            DB::transaction(function () use ($deliveryOrder, $data, &$newPath, &$oldPath, &$oldEvidence) {
                $delivery = $this->lockPaymentRecord($deliveryOrder);
                $this->authorizeFinanceVoucher($delivery, true);
                [$metadata, $items] = $this->paymentVoucherContext($delivery);
                $voucher = $delivery->voucher_details ?? [];
                abort_if((int) ($voucher['prepared_by_user_id'] ?? 0) === (int) auth()->id(), 403,
                    'You cannot approve your own voucher.');
                $this->requirePaymentCondition($delivery->hasCurrentVoucher() && !$delivery->voucher_approved_at
                    && Storage::disk('local')->exists($delivery->voucher_file_path),
                    'A prepared, unapproved voucher is required.');
                $this->requirePaymentCondition(hash_equals(hash('sha256', $delivery->voucher_file_path), $data['voucher_revision']),
                    'The voucher has changed. Review the current PDF.');
                foreach ($metadata as $field => $value) {
                    $this->requirePaymentCondition(($voucher[$field] ?? null) === $value,
                        'The voucher no longer matches the approved order. Ask the preparer to regenerate it.');
                }
                $approvedAt = now()->toDateTimeString();
                $voucher['approved_by'] = auth()->user()->user_name;
                $voucher['approved_by_user_id'] = auth()->id();
                $voucher['approved_at'] = $approvedAt;
                $oldPath = $delivery->voucher_file_path;
                $oldEvidence = $delivery->payment_evidence_path;
                $newPath = 'payment_vouchers/' . Str::uuid() . '.pdf';
                $pdf = Pdf::loadView('execution.paymentVoucherPdf', compact('voucher', 'items'))->setPaper('a4', 'portrait')->output();
                if (!Storage::disk('local')->put($newPath, $pdf)) {
                    throw new \RuntimeException('Could not save approved voucher PDF.');
                }
                $delivery->update(['voucher_details' => $voucher, 'voucher_file_path' => $newPath,
                    'voucher_approved_by' => auth()->id(), 'voucher_approved_at' => $approvedAt,
                    'payment_evidence_path' => null]);
                $this->logPaymentActivity($delivery, 'Payment Voucher Approved', $voucher['number'] . ' approved for ' . $delivery->ir_number . '.');
            });
        } catch (\Throwable $exception) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $exception;
        }
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        if ($oldEvidence) Storage::disk('local')->delete($oldEvidence);
        return back()->with('success', 'Payment voucher approved and available to Bendahari.');
    }

    private function requireFinalizedPaymentVoucher(DeliveryOrder $delivery): void
    {
        $this->requirePaymentCondition($delivery->hasApprovedVoucher()
            && Storage::disk('local')->exists($delivery->voucher_file_path),
            'An approved Finance Officer payment voucher is required.');
    }

    public function uploadPaymentEvidence(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        $this->authorizePaymentBendahari();
        $request->validate(['payment_evidence' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'voucher_revision' => ['required', 'string', 'size:64']]);
        $newPath = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($request, $deliveryOrder, &$newPath, &$oldPath) {
                $delivery = $this->lockPaymentRecord($deliveryOrder);
                [$metadata] = $this->paymentVoucherContext($delivery);
                $this->requireFinalizedPaymentVoucher($delivery);
                foreach ($metadata as $field => $value) {
                    $this->requirePaymentCondition(($delivery->voucher_details[$field] ?? null) === $value, 'The finalized voucher does not match the approved order.');
                }
                $this->requirePaymentCondition(hash_equals(hash('sha256', $delivery->voucher_file_path), $request->input('voucher_revision')),
                    'The voucher has changed. Review the new PDF before uploading evidence.');
                $oldPath = $delivery->payment_evidence_path;
                $newPath = 'payment_evidence/' . Str::uuid() . '.pdf';
                if (!Storage::disk('local')->put($newPath, $request->file('payment_evidence')->getContent())) {
                    throw new \RuntimeException('Could not save payment evidence.');
                }
                $delivery->update(['payment_evidence_path' => $newPath]);
                $this->logPaymentActivity($delivery, 'Simulated Payment Evidence Uploaded', 'Demonstration evidence ' . ($oldPath ? 'replaced' : 'uploaded') . ' for ' . $delivery->voucher_details['number'] . '.');
            });
        } catch (\Throwable $exception) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $exception;
        }
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        return back()->with('success', 'Demonstration payment evidence saved.');
    }

    public function markAsPaid(Request $request, DeliveryOrder $deliveryOrder): RedirectResponse
    {
        $this->authorizePaymentBendahari();
        DB::transaction(function () use ($request, $deliveryOrder) {
            $delivery = $this->lockPaymentRecord($deliveryOrder);
            [$metadata] = $this->paymentVoucherContext($delivery);
            $this->requireFinalizedPaymentVoucher($delivery);
            $this->requirePaymentCondition(hash_equals(hash('sha256', $delivery->voucher_file_path), (string) $request->input('voucher_revision')),
                'The voucher has changed. Review the current voucher before recording payment.');
            foreach ($metadata as $field => $value) {
                $this->requirePaymentCondition(($delivery->voucher_details[$field] ?? null) === $value, 'The finalized voucher does not match the approved order.');
            }
            $this->requirePaymentCondition($delivery->payment_evidence_path
                && Storage::disk('local')->exists($delivery->payment_evidence_path),
                'Upload demonstration payment evidence before confirming payment.');
            $delivery->update(['payment_status' => 'Paid', 'paid_at' => now()]);
            $this->logPaymentActivity($delivery, 'Bendahari Marked Payment as Paid',
                'Simulated payment completed for ' . $metadata['ir_number'] . ' / ' . $metadata['lo_number'] . ' using voucher ' . $delivery->voucher_details['number'] . '. No funds transferred.');
        });
        return redirect()->route('bendahari.payments.history')->with('success', 'Simulated payment recorded as Paid.');
    }

    private function paymentPdfResponse(?string $path, string $name, bool $download = false): BinaryFileResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $headers = ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $file = Storage::disk('local')->path($path);
        return $download ? response()->download($file, $name, $headers)
            : response()->file($file, $headers + ['Content-Disposition' => 'inline; filename="' . $name . '"']);
    }

    public function viewPaymentVoucher(DeliveryOrder $deliveryOrder): BinaryFileResponse
    {
        $this->authorizePaymentReview($deliveryOrder);
        abort_unless(in_array(auth()->user()->role, ['finance_officer', 'bendahari'], true), 403);

        abort_unless($deliveryOrder->payment_status === 'Paid' || $deliveryOrder->hasCurrentVoucher(), 403);
        return $this->paymentPdfResponse($deliveryOrder->voucher_file_path, 'Voucher-' . $deliveryOrder->getKey() . '.pdf');
    }

    public function downloadPaymentVoucher(DeliveryOrder $deliveryOrder): BinaryFileResponse
    {
        $this->authorizePaymentReview($deliveryOrder);
        abort_unless(in_array(auth()->user()->role, ['finance_officer', 'bendahari'], true), 403);

        abort_unless($deliveryOrder->payment_status === 'Paid' || $deliveryOrder->hasCurrentVoucher(), 403);
        return $this->paymentPdfResponse($deliveryOrder->voucher_file_path, ($deliveryOrder->voucher_details['number'] ?? 'Voucher-' . $deliveryOrder->getKey()) . '.pdf', true);
    }

    public function viewPaymentEvidence(DeliveryOrder $deliveryOrder): BinaryFileResponse
    {
        $this->authorizePaymentBendahari();
        $this->authorizePaymentReview($deliveryOrder);

        return $this->paymentPdfResponse($deliveryOrder->payment_evidence_path, 'Payment-Evidence-' . $deliveryOrder->getKey() . '.pdf');
    }

    /**
     * Bendahari - View the generated Local Order PDF
     * attached to a payment record.
     */
    public function viewPaymentLocalOrder(
        DeliveryOrder $deliveryOrder
    ): BinaryFileResponse {
        $this->authorizePaymentReview($deliveryOrder);


        $deliveryOrder->load([
            'localOrder',
        ]);


        $localOrder =
            $deliveryOrder->localOrder;


        abort_if(
            !$localOrder
            || !$localOrder->lo_file_path,
            404
        );


        // All new PDFs are private; legacy lower-value PDFs remain supported.
        $diskName = LocalOrderDocument::disk($localOrder->lo_file_path);
        abort_unless(
            $localOrder->lo_status !== 'Draft'
            && Storage::disk($diskName)->exists($localOrder->lo_file_path),
            404
        );

        return response()->file(
            Storage::disk($diskName)->path($localOrder->lo_file_path),
            [
                'Content-Type' =>
                    'application/pdf',

                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' =>
                    'inline; filename="'
                    . $localOrder->lo_number
                    . '.pdf"',
            ]
        );
    }


    /**
     * Bendahari - View the uploaded vendor Delivery Order.
     */
    public function viewDeliveryOrderDocument(
        DeliveryOrder $deliveryOrder
    ): BinaryFileResponse {
        $this->authorizePaymentReview($deliveryOrder);


        abort_if(
            !$deliveryOrder->do_pdf_path,
            404
        );


        abort_if(
            !Storage::disk($this->deliveryDocumentDisk($deliveryOrder->do_pdf_path))
                ->exists($deliveryOrder->do_pdf_path),
            404
        );


        return response()->file(
            Storage::disk($this->deliveryDocumentDisk($deliveryOrder->do_pdf_path))
                ->path($deliveryOrder->do_pdf_path),
            [
                'Content-Type' =>
                    'application/pdf',

                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' =>
                    'inline; filename="'
                    . $deliveryOrder->do_number
                    . '.pdf"',
            ]
        );
    }


    /**
     * Bendahari - View the uploaded vendor invoice.
     */
    public function viewInvoiceDocument(
        DeliveryOrder $deliveryOrder
    ): BinaryFileResponse {
        $this->authorizePaymentReview($deliveryOrder);


        abort_if(
            !$deliveryOrder->invoice_pdf_path,
            404
        );


        abort_if(
            !Storage::disk($this->deliveryDocumentDisk($deliveryOrder->invoice_pdf_path))
                ->exists(
                    $deliveryOrder->invoice_pdf_path
                ),
            404
        );


        return response()->file(
            Storage::disk($this->deliveryDocumentDisk($deliveryOrder->invoice_pdf_path))
                ->path(
                    $deliveryOrder->invoice_pdf_path
                ),
            [
                'Content-Type' =>
                    'application/pdf',

                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' =>
                    'inline; filename="Invoice-'
                    . $deliveryOrder
                        ->delivery_order_id
                    . '.pdf"',
            ]
        );
    }

        /**
     * PTJ - View the Delivery Order PDF of their own completed order.
     */
    public function viewMyDeliveryOrder(
        DeliveryOrder $deliveryOrder
    ): BinaryFileResponse {

        $this->authorizePtjDeliveryDocument($deliveryOrder);

        abort_if(
            !$deliveryOrder->do_pdf_path
            || !Storage::disk($this->deliveryDocumentDisk($deliveryOrder->do_pdf_path))->exists($deliveryOrder->do_pdf_path),
            404,
            'Delivery Order PDF not found.'
        );

        return response()->file(
            Storage::disk($this->deliveryDocumentDisk($deliveryOrder->do_pdf_path))->path($deliveryOrder->do_pdf_path),
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' => 'inline; filename="'
                    . $deliveryOrder->do_number . '.pdf"',
            ]
        );
    }

    /**
     * PTJ - View the vendor invoice PDF of their own completed order.
     */
    public function viewMyInvoice(
        DeliveryOrder $deliveryOrder
    ): BinaryFileResponse {

        $this->authorizePtjDeliveryDocument($deliveryOrder);

        abort_if(
            !$deliveryOrder->invoice_pdf_path
            || !Storage::disk($this->deliveryDocumentDisk($deliveryOrder->invoice_pdf_path))->exists($deliveryOrder->invoice_pdf_path),
            404,
            'Invoice PDF not found.'
        );

        return response()->file(
            Storage::disk($this->deliveryDocumentDisk($deliveryOrder->invoice_pdf_path))->path($deliveryOrder->invoice_pdf_path),
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'Content-Disposition' => 'inline; filename="Invoice-'
                    . $deliveryOrder->delivery_order_id . '.pdf"',
            ]
        );
    }

    /**
     * Make sure the document belongs to the logged-in PTJ.
     */
    private function authorizePtjDeliveryDocument(
        DeliveryOrder $deliveryOrder
    ): void {

        $deliveryOrder->load('localOrder.procurementRequest');

        $procurementRequest =
            $deliveryOrder->localOrder?->procurementRequest;

        abort_unless(
            $procurementRequest
            && auth()->user()->ptj_id !== null
            && (int) $procurementRequest->ptj_id
                === (int) auth()->user()->ptj_id,
            403,
            'You are not authorized to view this document.'
        );
    }


public function financeLOQueue(Request $request): View
{
    $user = auth()->user();

    abort_unless($user?->canPrepareLocalOrder(), 403);

    $limit = ProcurementValueClassifier::DELEGATED_LIMIT_CENTS / 100;
    $max = ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS / 100;

    $query = ProcurementRequest::query()
        ->whereNotNull('selected_quotation_id')
        ->whereDoesntHave('localOrder')
        ->where(function ($branches) use ($limit, $max) {
            $branches->where(function ($lower) use ($limit) {
                $lower->where('request_status', 'Approved_KJ')
                    ->where('estimated_amount', '>', 0)
                    ->where('estimated_amount', '<=', $limit)
                    ->where('approved_amount', '>', 0)
                    ->where('approved_amount', '<=', $limit);
            })->orWhere(function ($higher) use ($limit, $max) {
                $higher->where('request_status', 'Approved_JKSH')
                    ->where('estimated_amount', '>', 0)
                    ->where('estimated_amount', '<=', $max)
                    ->where('approved_amount', '>', 0)
                    ->where('approved_amount', '<=', $max)
                    // Original higher-value routing is locked by verified JKSH B.
                    // The committee may choose a lower-priced final quotation.
                    ->whereHas('jkshBDecision', function ($decision) {
                        $decision->where('committee_decision', 'Approved')
                            ->where('verification_status', 'Verified')
                            ->whereNotNull('verified_at')
                            ->whereColumn(
                                'jksh_b_decisions.selected_quotation_id',
                                'procurement_requests.selected_quotation_id'
                            );
                    });
            });
        });

    // Finance Officers may only access requests from their assigned PTJ.
    $query->where('ptj_id', $user->ptj_id);

    $pendingCount = (clone $query)->count();

    $search = trim((string) $request->query('search', ''));

    if ($search !== '') {
        $query->where(function ($q) use ($search) {
            $q->where('request_title', 'like', "%{$search}%");

            $number = preg_replace('/\D/', '', $search);

            if ($number !== '' && ctype_digit($number)) {
                $q->orWhere(
                    'procurement_request_id',
                    (int) $number
                );
            }
        });
    }

    $pendingRequests = $query
        ->with([
            'user',
            'ptjDepartment',
            'selectedQuotation.vendor',
            'jkshBDecision',
        ])
        ->latest('updated_at')
        ->paginate(10)
        ->withQueryString();

    $tab = $request->query('tab') === 'prepared' ? 'prepared' : 'pending';
    $preparedQuery = LocalOrder::query()->whereHas('procurementRequest', function ($q) use ($user) {
        $q->where('ptj_id', $user->ptj_id);
    });
    $preparedCount = (clone $preparedQuery)->count();
    if ($search !== '') {
        $preparedQuery->where(function ($q) use ($search) {
            $q->where('lo_number', 'like', "%{$search}%")
                ->orWhereHas('procurementRequest', function ($r) use ($search) {
                    $r->where('request_title', 'like', "%{$search}%");
                });
        });
    }
    $preparedOrders = $preparedQuery->with(['procurementRequest.ptjDepartment', 'procurementRequest.selectedQuotation.vendor'])
        ->latest('local_order_id')->paginate(10, ['*'], 'prepared_page')->withQueryString();

    return view('execution.financeLOQueue', compact(
        'pendingRequests', 'pendingCount', 'search', 'tab', 'preparedOrders', 'preparedCount'
    ));
}

    /**
     * Higher-value (> RM20,000 to RM50,000) LO approval by Bendahari.
     * Separate from JKSH B decision verification and KJ lower-value LO approval.
     */
    public function bendahariLocalOrders(): View
    {
        abort_unless(Auth::user()?->role === 'bendahari', 403);

        $limit = ProcurementValueClassifier::DELEGATED_LIMIT_CENTS / 100;
        $max = ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS / 100;

        $pendingLocalOrders = LocalOrder::query()
            ->where('lo_status', 'Draft')
            ->whereHas('procurementRequest', function ($query) use ($limit, $max) {
                $query->where('request_status', 'Approved_JKSH')
                    ->where('estimated_amount', '>', 0)
                    ->where('estimated_amount', '<=', $max)
                    ->where('approved_amount', '>', 0)
                    ->where('approved_amount', '<=', $max)
                    // The verified JKSH B decision keeps this on the Bendahari
                    // LO path even when the final quotation is RM20,000 or less.
                    ->whereHas('jkshBDecision', function ($decision) {
                        $decision->where('committee_decision', 'Approved')
                            ->where('verification_status', 'Verified')
                            ->whereNotNull('verified_at')
                            ->whereColumn(
                                'jksh_b_decisions.selected_quotation_id',
                                'procurement_requests.selected_quotation_id'
                            );
                    });
            })
            ->with([
                'procurementRequest.ptjDepartment',
                'procurementRequest.jkshBDecision',
                'selectedQuotation.vendor',
            ])
            ->latest('created_at')
            ->paginate(10);

        return view('approval.bendahariLocalOrders', compact('pendingLocalOrders'));
    }

    public function reviewBendahariLocalOrder(LocalOrder $localOrder): View
    {
        abort_unless(Auth::user()?->role === 'bendahari', 403);

        $localOrder->load([
            'procurementRequest.ptjDepartment',
            'procurementRequest.user',
            'procurementRequest.items',
            'procurementRequest.jkshBDecision',
            'procurementRequest.selectedQuotation.vendor',
            'selectedQuotation.vendor',
        ]);

        $procurement = $localOrder->procurementRequest;
        abort_unless(
            $procurement
            && $localOrder->lo_status === 'Draft'
            && HigherValueLocalOrder::eligible($procurement)
            && $this->matchesHigherValueApprovedRequest($localOrder, $procurement)
            && HigherValueLocalOrder::isPrivatePdfPath($localOrder->lo_file_path)
            && str_ends_with($localOrder->lo_file_path, '.draft.pdf'),
            409,
            'This LO is not eligible for Bendahari authorization.'
        );

        $signatureToken = \App\Services\LocalOrderSignature::token(Auth::user(), $localOrder);
        $reviewDetails = LocalOrderDocument::withPreparer($localOrder, $localOrder->document_details ?? []);
        return view('approval.bendahariLocalOrderReview', compact('localOrder', 'procurement', 'signatureToken', 'reviewDetails'));
    }

    public function approveBendahariLocalOrder(Request $request, LocalOrder $localOrder): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->role === 'bendahari', 403);

        $newApprovedPath = null;
        $oldDraftPath = null;
        $metadataPath = null;

        try {
            DB::transaction(function () use (
                $localOrder, $user, $request, &$newApprovedPath, &$oldDraftPath, &$metadataPath
            ) {
                // Lock request first, just as the current KJ LO approval does.
                $procurement = ProcurementRequest::whereKey($localOrder->procurement_request_id)
                    ->lockForUpdate()->firstOrFail();
                $lo = LocalOrder::whereKey($localOrder->getKey())
                    ->lockForUpdate()->firstOrFail();

                abort_unless(
                    $lo->lo_status === 'Draft'
                    && HigherValueLocalOrder::eligible($procurement)
                    && $this->matchesHigherValueApprovedRequest($lo, $procurement)
                    && HigherValueLocalOrder::isPrivatePdfPath($lo->lo_file_path)
                    && str_ends_with($lo->lo_file_path, '.draft.pdf'),
                    409,
                    'This request is not awaiting higher-value LO approval.'
                );

                $oldDraftPath = $lo->lo_file_path;
                $metadataPath = substr($oldDraftPath, 0, -strlen('.draft.pdf')) . '.items.json';
                $disk = Storage::disk('local');
                abort_unless($disk->exists($oldDraftPath), 409, 'The Draft LO PDF must be available.');
                if ($lo->document_details !== null) {
                    // New LO: persistent itemization is the source of truth.
                    $snapshot = [
                        'request_id' => (int) $lo->procurement_request_id,
                        'quotation_id' => (int) $lo->selected_quotation_id,
                        'total_cents' => ProcurementValueClassifier::cents($lo->total_amount),
                        'signature_profile' => $lo->document_details['signature_profile'] ?? null,
                        'lo_items' => LocalOrderDocument::storedItems($lo),
                    ];
                    LocalOrderDocument::validateItems($snapshot['lo_items'], $procurement);
                } else {
                    // Preserve the previous higher-value Draft LO workflow.
                    abort_unless($disk->exists($metadataPath), 409, 'The legacy Draft LO itemization must be available.');
                    $snapshot = json_decode($disk->get($metadataPath), true);
                }
                $approvedCents = ProcurementValueClassifier::cents($procurement->approved_amount);
                abort_unless(
                    is_array($snapshot)
                    && ($snapshot['request_id'] ?? null) === (int) $procurement->getKey()
                    && ($snapshot['quotation_id'] ?? null) === (int) $procurement->selected_quotation_id
                    && ($snapshot['total_cents'] ?? null) === $approvedCents
                    && is_array($snapshot['lo_items'] ?? null)
                    && count($snapshot['lo_items']) > 0,
                    409,
                    'The Draft LO itemization record does not match the approved request.'
                );

                $items = $procurement->items()->get()->keyBy('request_item_id');
                $sum = 0;
                $seenItemIds = [];
                foreach ($snapshot['lo_items'] as $line) {
                    $id = $line['request_item_id'] ?? null;
                    abort_unless(!isset($seenItemIds[$id]), 409, 'Duplicate item in Draft LO.');
                    $seenItemIds[$id] = true;
                    $realItem = $items->get($id);
                    abort_unless($realItem && (int) $realItem->quantity === (int) ($line['quantity'] ?? -1),
                        409, 'The Draft LO items have changed.');
                    $price = ProcurementValueClassifier::cents($line['unit_price'] ?? -1);
                    abort_unless($price >= 0, 409, 'Invalid Draft LO item price.');
                    $sum += $price * (int) $realItem->quantity;
                }
                abort_unless(count($snapshot['lo_items']) === $items->count() && $sum === $approvedCents,
                    409, 'The Draft LO itemization no longer matches its approved total.');
                LocalOrderDocument::validateItems($snapshot['lo_items'], $procurement);

                $budget = PtjBudget::where('ptj_id', $procurement->ptj_id)
                    // JKSH B reservation uses the request's original budget year.
                    ->where('budget_year', $procurement->created_at->year)
                    ->lockForUpdate()->firstOrFail();

                $heldCents = ProcurementValueClassifier::cents($procurement->budget_reservation_amount);
                $reservedCents = ProcurementValueClassifier::cents($budget->reserved_amount);
                $usedCents = ProcurementValueClassifier::cents($budget->used_amount);
                $allocatedCents = ProcurementValueClassifier::cents($budget->allocated_amount);

                abort_unless($heldCents >= $approvedCents && $reservedCents >= $heldCents,
                    422, 'The PTJ budget reservation is insufficient for LO authorization.');

                $newReserved = $reservedCents - $heldCents;
                $newUsed = $usedCents + $approvedCents;
                abort_unless($newReserved + $newUsed <= $allocatedCents, 422,
                    'Approval would exceed the PTJ allocated budget.');

                $authorization = \App\Services\LocalOrderSignature::confirm($request, $user, $lo);
                $details = LocalOrderDocument::withPreparer($lo, $lo->document_details
                    ?? LocalOrderDocument::details($procurement, null));
                $details['signature_profile'] = null;
                $pdfContents = LocalOrderDocument::render(
                    $details,
                    $snapshot['lo_items'],
                    $lo->lo_number,
                    $lo->lo_date->toDateString(),
                    $lo->required_delivery_date?->toDateString(),
                    $approvedCents,
                    $authorization
                );
                $details['authorization'] = \App\Services\LocalOrderSignature::documentMetadata($authorization, $pdfContents);

                $newApprovedPath = substr($oldDraftPath, 0, -strlen('.draft.pdf')) . '.approved.pdf';
                if (!$disk->put($newApprovedPath, $pdfContents)) {
                    throw new \RuntimeException('Unable to securely store the approved LO PDF.');
                }

                $budget->update([
                    'reserved_amount' => $newReserved / 100,
                    'used_amount' => $newUsed / 100,
                ]);
                if ($lo->document_details === null) {
                    // Earlier higher-value drafts have a private, validated item snapshot.
                    $lo->items()->createMany($snapshot['lo_items']);
                }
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
                    'procurement_request_id' => $procurement->getKey(),
                    'user_id' => $user->user_id,
                    'action' => 'Bendahari Approved Higher-Value Local Order',
                    'description' => 'Bendahari approved and electronically signed LO ' . $lo->lo_number
                        . ' at ' . $authorization['signed_at'] . '. Signature SHA-256: ' . $authorization['signature_sha256'] . '.'
                        . ' after verified JKSH B approval. Released the full RM '
                        . number_format($heldCents / 100, 2) . ' reservation and consumed RM '
                        . number_format($approvedCents / 100, 2) . ' in used budget.',
                ]);
            });
        } catch (\Throwable $exception) {
            // The SQL transaction rolls back; delete any newly written final PDF.
            if ($newApprovedPath !== null) {
                Storage::disk('local')->delete($newApprovedPath);
            }
            throw $exception;
        }

        // Safe post-commit cleanup. The approved PDF is a separate private file.
        Storage::disk('local')->delete(array_filter([$oldDraftPath, $metadataPath]));

        return redirect()->route('bendahari.lo.index')->with('success',
            'Higher-value LO approved and signed. PTJ may now view the final LO.');
    }

    private function matchesHigherValueApprovedRequest(LocalOrder $lo, ProcurementRequest $request): bool
    {
        return (int) $lo->procurement_request_id === (int) $request->getKey()
            && (int) $lo->selected_quotation_id === (int) $request->selected_quotation_id
            && ProcurementValueClassifier::cents($lo->total_amount)
                === ProcurementValueClassifier::cents($request->approved_amount);
    }
}
