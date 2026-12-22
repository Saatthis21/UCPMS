@extends('layouts.ucpms')

@section('title', 'Financial Review - UCPMS')


@section('page-style')

    /* =========================================================
       HEADER
    ========================================================= */

    .review-header {
        margin-bottom: 20px;

        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 20px;
    }

    .breadcrumb {
        margin-bottom: 7px;

        color: var(--muted);

        font-size: 12px;
    }

    .breadcrumb a {
        color: var(--primary);

        font-weight: 650;
    }

    .review-title {
        color: var(--navy);

        font-size: 28px;
        line-height: 1.2;

        letter-spacing: -0.4px;
    }

    .review-subtitle {
        margin-top: 6px;

        color: var(--muted);

        font-size: 12px;
    }

    .header-actions {
        display: flex;
        align-items: center;

        gap: 10px;
    }

    .back-button {
        min-height: 41px;

        padding: 0 14px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 6px;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #ffffff;

        color: #59677e;

        font-size: 11px;
        font-weight: 700;
    }


    /* =========================================================
       STATUS STRIP
    ========================================================= */

    .status-strip {
        margin-bottom: 19px;

        padding: 13px 16px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 16px;

        border: 1px solid var(--border);
        border-radius: 13px;

        background: var(--surface);

        box-shadow: var(--shadow);
    }

    .status-group {
        display: flex;
        align-items: center;

        gap: 9px;
    }

    .status-label {
        color: var(--muted);

        font-size: 10px;
        font-weight: 700;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 6px 10px;

        border-radius: 999px;

        font-size: 10px;
        font-weight: 700;
    }

    .status-pending {
        background: #fff7db;

        color: #a36a00;
    }

    .status-completed {
        background: var(--success-soft);

        color: var(--success);
    }

    .status-dot {
        width: 6px;
        height: 6px;

        border-radius: 50%;

        background: currentColor;
    }

    .status-paid {
        background: var(--success-soft);

        color: var(--success);
    }

    .payment-processed {
        padding: 13px;

        display: flex;
        align-items: flex-start;

        gap: 10px;

        border-radius: 10px;

        background: var(--success-soft);
    }

    .payment-processed-icon {
        width: 30px;
        height: 30px;

        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 8px;

        background: #ffffff;

        color: var(--success);

        font-weight: 800;
    }

    .payment-processed-title {
        color: var(--success);

        font-size: 11px;
        font-weight: 750;
    }

    .payment-processed-text {
        margin-top: 4px;

        color: #587263;

        font-size: 9px;
        line-height: 1.5;
    }


    /* =========================================================
       FINANCIAL REVIEW LAYOUT
    ========================================================= */

    .review-workspace {
        display: grid;

        grid-template-columns:
            minmax(0, 1fr)
            330px;

        gap: 18px;

        align-items: start;
    }


    /* =========================================================
       MAIN FINANCIAL PANEL
    ========================================================= */

    .financial-panel {
        background: var(--surface);

        border: 1px solid var(--border);
        border-radius: 17px;

        box-shadow: var(--shadow);

        overflow: hidden;
    }

    .financial-summary {
        padding: 24px;

        display: flex;
        align-items: flex-end;
        justify-content: space-between;

        gap: 18px;

        border-bottom: 1px solid var(--border);

        background:
            linear-gradient(
                135deg,
                #ffffff,
                var(--primary-soft)
            );
    }

    .amount-label {
        margin-bottom: 7px;

        color: var(--muted);

        font-size: 10px;
        font-weight: 700;

        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .amount-value {
        color: var(--primary);

        font-size: 34px;
        font-weight: 850;

        line-height: 1;
    }

    .amount-note {
        margin-top: 7px;

        color: var(--muted);

        font-size: 10px;
    }

    .request-reference {
        text-align: right;
    }

    .reference-label {
        color: var(--muted);

        font-size: 9px;
        font-weight: 700;

        text-transform: uppercase;
    }

    .reference-value {
        margin-top: 5px;

        color: var(--navy);

        font-size: 13px;
        font-weight: 750;
    }


    /* =========================================================
       PROCUREMENT INFORMATION
    ========================================================= */

    .info-section {
        padding: 22px 24px;
    }

    .section-heading {
        margin-bottom: 14px;

        color: var(--navy);

        font-size: 13px;
        font-weight: 750;
    }

    .information-table {
        width: 100%;

        border-collapse: collapse;
    }

    .information-table td {
        padding: 11px 0;

        border-bottom: 1px solid var(--border);

        vertical-align: top;
    }

    .information-table tr:last-child td {
        border-bottom: none;
    }

    .information-label {
        width: 190px;

        color: var(--muted);

        font-size: 10px;
        font-weight: 650;
    }

    .information-value {
        color: var(--navy);

        font-size: 11px;
        font-weight: 700;

        line-height: 1.45;
    }


    /* =========================================================
       VERIFICATION DOCUMENTS
    ========================================================= */

    .documents-section {
        padding: 0 24px 24px;
    }

    .documents-grid {
        display: grid;

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

        gap: 12px;
    }

    .document-card {
        padding: 15px;

        border: 1px solid var(--border);
        border-radius: 12px;

        background: #fbfcfe;
    }

    .document-icon {
        width: 38px;
        height: 38px;

        margin-bottom: 11px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;

        background: #fff0f0;

        color: #e34848;
    }

    .document-icon svg {
        width: 19px;
        height: 19px;
    }

    .document-title {
        color: var(--navy);

        font-size: 11px;
        font-weight: 750;
    }

    .document-reference {
        margin-top: 4px;

        color: var(--muted);

        font-size: 9px;
    }

    .document-button {
        margin-top: 13px;

        min-height: 34px;

        padding: 0 11px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 5px;

        border: 1px solid var(--border);
        border-radius: 8px;

        background: #ffffff;

        color: var(--navy);

        font-size: 9px;
        font-weight: 700;

        transition: 0.2s;
    }

    .document-button:hover {
        border-color: var(--primary);

        color: var(--primary);
    }

    .document-button svg {
        width: 14px;
        height: 14px;
    }


    /* =========================================================
       PAYMENT ACTION PANEL
    ========================================================= */

    .payment-action-panel {
        position: sticky;

        top: 110px;

        background: var(--surface);

        border: 1px solid var(--border);
        border-radius: 17px;

        box-shadow: var(--shadow);

        overflow: hidden;
    }

    .action-panel-header {
        padding: 18px;

        border-bottom: 1px solid var(--border);
    }

    .action-panel-title {
        color: var(--navy);

        font-size: 13px;
        font-weight: 750;
    }

    .action-panel-description {
        margin-top: 5px;

        color: var(--muted);

        font-size: 10px;
        line-height: 1.5;
    }

    .action-panel-body {
        padding: 18px;
    }

    .payment-check {
        padding: 12px;

        display: flex;
        align-items: flex-start;

        gap: 10px;

        border-radius: 10px;

        background: var(--success-soft);
    }

    .payment-check-icon {
        width: 28px;
        height: 28px;

        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 8px;

        background: #ffffff;

        color: var(--success);
    }

    .payment-check-icon svg {
        width: 15px;
        height: 15px;
    }

    .payment-check-title {
        color: var(--success);

        font-size: 10px;
        font-weight: 750;
    }

    .payment-check-text {
        margin-top: 3px;

        color: #587263;

        font-size: 9px;
        line-height: 1.45;
    }

    .payment-warning {
        margin-top: 14px;

        padding: 11px;

        border: 1px solid #f6df9d;
        border-radius: 9px;

        background: #fffaf0;

        color: #876719;

        font-size: 9px;
        line-height: 1.5;
    }

    .invoice-state {
        padding: 12px;
        border-radius: 10px;
        background: #f0f5fa;
        color: #59677e;
        overflow-wrap: anywhere;
    }
    .invoice-state.pending { background: #fff7db; color: #926500; }
    .invoice-state.returned { background: #fff0f0; color: #b42318; }
    .invoice-state.verified { background: var(--success-soft); color: var(--success); }

    .mark-paid-button {
        width: 100%;
        min-height: 44px;

        margin-top: 16px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        border: none;
        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                var(--primary),
                var(--secondary)
            );

        color: #ffffff;

        font-size: 11px;
        font-weight: 750;

        cursor: pointer;

        box-shadow: var(--shadow);

        transition: 0.2s;
    }

    .mark-paid-button:hover {
        transform: translateY(-1px);
    }

    .mark-paid-button svg {
        width: 16px;
        height: 16px;
    }


    /* =========================================================
       DELIVERY INFORMATION
    ========================================================= */

    .delivery-reference {
        margin-top: 15px;

        padding-top: 14px;

        border-top: 1px solid var(--border);
    }

    .delivery-row {
        display: flex;
        justify-content: space-between;

        gap: 10px;

        padding: 6px 0;

        font-size: 9px;
    }

    .delivery-row-label {
        color: var(--muted);
    }

    .delivery-row-value {
        color: var(--navy);

        font-weight: 700;

        text-align: right;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 1100px) {

        .review-workspace {
            grid-template-columns: 1fr;
        }

        .payment-action-panel {
            position: static;
        }
    }


    @media (max-width: 820px) {

        .documents-grid {
            grid-template-columns: 1fr;
        }

        .financial-summary {
            align-items: flex-start;

            flex-direction: column;
        }

        .request-reference {
            text-align: left;
        }
    }


    @media (max-width: 650px) {

        .review-header {
            flex-direction: column;
        }

        .amount-value {
            font-size: 28px;
        }

        .information-label {
            width: 135px;
        }
    }

@endsection



@section('content')


{{-- =========================================================
     HEADER
========================================================= --}}

@php
    $role = auth()->user()->role;
    $isBendahari = $role === 'bendahari';
    $isFinance = $role === 'finance_officer';
    $isKj = $role === 'kj';
    $isPtj = $role === 'ptj';
    $prefix = match ($role) {
        'kj' => 'kj.invoices',
        'ptj' => 'ptj.invoices',
        'finance_officer' => 'finance.vouchers',
        default => 'bendahari.payments',
    };
    $paid = $deliveryOrder->payment_status === 'Paid';
    $invoiceStatus = $deliveryOrder->invoice_verification_status ?? ($paid ? 'Historical' : 'Pending');
    $backRoute = $isBendahari && $paid ? 'bendahari.payments.history' : $prefix . '.index';
    $pageTitle = $isKj ? 'Invoice Verification' : ($isPtj ? 'Invoice Status' : ($isFinance ? (auth()->user()->canApproveVoucher() ? 'Payment Voucher Approval' : 'Payment Voucher Preparation') : 'Financial Review'));
@endphp
<div class="review-header">
    <div>
        <div class="breadcrumb"><a href="{{ route($backRoute) }}">Back to list</a> › {{ $pageTitle }}</div>
        <h1 class="review-title">{{ $pageTitle }}: {{ $deliveryOrder->ir_number ?? ('REQ-' . str_pad($procurementRequest->procurement_request_id, 4, '0', STR_PAD_LEFT)) }}</h1>
        <div class="review-subtitle">{{ $isPtj ? 'Check invoice progress and submit a corrected invoice if required.' : 'Review the delivery and supporting documents. Payment status remains separate from invoice verification.' }}</div>
    </div>
    <div class="header-actions"><a href="{{ route($backRoute) }}" class="back-button">← Back to list</a></div>
</div>

{{-- =========================================================
     STATUS STRIP
========================================================= --}}

<div class="status-strip">

    <div class="status-group">

        <span class="status-label">
            Payment Status
        </span>

        @if ($deliveryOrder->payment_status === 'Paid')

            <span class="status-badge status-paid">

                <span class="status-dot"></span>

                Paid

            </span>

        @else

            <span class="status-badge status-pending">

                <span class="status-dot"></span>

                Pending

            </span>

        @endif

    </div>


    <div class="status-group">

        <span class="status-label">
            Delivery Status
        </span>

        <span class="status-badge {{ $deliveryOrder->delivery_order_status === 'Matched' ? 'status-completed' : 'status-pending' }}">

            <span class="status-dot"></span>

            {{ $deliveryOrder->delivery_order_status === 'Matched' ? 'Confirmed' : ($deliveryOrder->delivery_order_status ?? 'Not recorded') }}

        </span>

    </div>

</div>



{{-- =========================================================
     WORKSPACE
========================================================= --}}

<div class="review-workspace">


    {{-- =====================================================
         MAIN REVIEW
    ====================================================== --}}

    <div class="financial-panel">


        <div class="financial-summary">

            <div>

                <div class="amount-label">
                    Approved Payment Amount
                </div>

                <div class="amount-value">

                    RM {{
                        number_format(
                            (float) $localOrder->total_amount,
                            2
                        )
                    }}

                </div>

                <div class="amount-note">
                    Final amount based on the approved Local Order
                </div>

            </div>


            <div class="request-reference">

                <div class="reference-label">
                    Local Order
                </div>

                <div class="reference-value">
                    {{ $localOrder->lo_number }}
                </div>

            </div>

        </div>



        {{-- PROCUREMENT / DELIVERY INFORMATION --}}

        <div class="info-section">

            <div class="section-heading">
                Procurement & Delivery Information
            </div>


            <table class="information-table">


                <tr>

                    <td class="information-label">
                        Vendor
                    </td>

                    <td class="information-value">
                        {{ $vendor->company_name }}
                    </td>

                </tr>


                <tr>

                    <td class="information-label">
                        PTJ Department
                    </td>

                    <td class="information-value">

                        {{
                            $procurementRequest
                                ->ptjDepartment
                                ->department_name
                            ?? '-'
                        }}

                    </td>

                </tr>


                <tr>

                    <td class="information-label">
                        Procurement Request
                    </td>

                    <td class="information-value">
                        REQ-{{ str_pad($procurementRequest->procurement_request_id, 4, '0', STR_PAD_LEFT) }} · {{ $procurementRequest->request_title }}
                    </td>

                </tr>


                <tr>

                    <td class="information-label">
                        Delivery Order
                    </td>

                    <td class="information-value">
                        {{ $deliveryOrder->do_number }}
                    </td>

                </tr>


                <tr><td class="information-label">Invoice Registration (IR)</td><td class="information-value">{{ $deliveryOrder->ir_number ?? 'Not recorded (historical)' }}</td></tr>
                <tr><td class="information-label">Supplier Invoice Number</td><td class="information-value">{{ $deliveryOrder->invoice_reference ?? 'Not recorded' }}</td></tr>
                @if ($deliveryOrder->payment_status === 'Paid')
                    <tr><td class="information-label">Payment Date</td><td class="information-value">{{ $deliveryOrder->paid_at?->format('d M Y, h:i A') ?? 'Not recorded (historical)' }}</td></tr>
                @endif
                <tr>

                    <td class="information-label">
                        Actual Delivery Date
                    </td>

                    <td class="information-value">

                        {{
                            $deliveryOrder
                                ->delivery_date
                                ->format('d M Y')
                        }}

                    </td>

                </tr>


                <tr>

                    <td class="information-label">
                        Vendor Rating
                    </td>

                    <td class="information-value">

                        {{ $deliveryOrder->vendor_rating }}
                        / 5

                    </td>

                </tr>


                <tr>

                    <td class="information-label">
                        Delivery Comments
                    </td>

                    <td class="information-value">

                        {{
                            $deliveryOrder
                                ->delivery_comments
                            ?: 'No comments provided.'
                        }}

                    </td>

                </tr>


            </table>

        </div>



        {{-- DOCUMENTS --}}

        <div class="documents-section">

            <div class="section-heading">
                Verification Documents
            </div>


            <div class="documents-grid">


                {{-- LOCAL ORDER --}}
                <div class="document-card">

                    <div class="document-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M6 3H15L19 7V21H6V3Z"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M15 3V8H19"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M9 12H16M9 16H14"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                        </svg>

                    </div>


                    <div class="document-title">
                        Local Order (LO)
                    </div>

                    <div class="document-reference">
                        {{ $localOrder->lo_number }}
                    </div>


                    <a
                        href="{{
                            route(
                                $prefix . '.local-order',
                                $deliveryOrder
                                    ->delivery_order_id
                            )
                        }}"
                        target="_blank"
                        class="document-button"
                    >
                        View Document
                    </a>

                </div>



                {{-- DELIVERY ORDER --}}
                <div class="document-card">

                    <div class="document-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M6 3H15L19 7V21H6V3Z"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M15 3V8H19"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M9 12H16M9 16H14"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                        </svg>

                    </div>


                    <div class="document-title">
                        Delivery Order (DO)
                    </div>

                    <div class="document-reference">
                        {{ $deliveryOrder->do_number }}
                    </div>


                    <a
                        href="{{
                            route(
                                $prefix . '.delivery-order',
                                $deliveryOrder
                                    ->delivery_order_id
                            )
                        }}"
                        target="_blank"
                        class="document-button"
                    >
                        View Document
                    </a>

                </div>



                {{-- INVOICE --}}
                <div class="document-card">

                    <div class="document-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M6 3H15L19 7V21H6V3Z"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M15 3V8H19"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                            <path
                                d="M9 12H16M9 16H14"
                                stroke="currentColor"
                                stroke-width="1.7"
                            />

                        </svg>

                    </div>


                    <div class="document-title">
                        Vendor Invoice
                    </div>

                    <div class="document-reference">
                        Uploaded by PTJ
                    </div>


                    <a
                        href="{{
                            route(
                                $prefix . '.invoice',
                                $deliveryOrder
                                    ->delivery_order_id
                            )
                        }}"
                        target="_blank"
                        class="document-button"
                    >
                        View Document
                    </a>

                </div>


            </div>

        </div>


    </div>



    {{-- =====================================================
         PAYMENT ACTION
    ====================================================== --}}

@php
    $voucher = $deliveryOrder->voucher_details;
    $paid = $deliveryOrder->payment_status === 'Paid';
    $prepared = $paid ? (bool) $deliveryOrder->voucher_file_path : $deliveryOrder->hasCurrentVoucher();
    $approved = $deliveryOrder->hasApprovedVoucher();
    $canPrepare = $isFinance && auth()->user()->canPrepareVoucher();
    $canApprove = $isFinance && auth()->user()->canApproveVoucher();
    $hasReferences = filled($deliveryOrder->ir_number) && filled($deliveryOrder->invoice_reference);
    $evidence = (bool) $deliveryOrder->payment_evidence_path;
    $paymentId = $deliveryOrder->getKey();
@endphp

<aside class="payment-action-panel">
    <div class="action-panel-header">
        <div class="action-panel-title">{{ $pageTitle }}</div>
        <div class="action-panel-description">{{ match (true) {
            $isPtj => 'Track verification and payment progress.',
            $paid => 'View the recorded payment and supporting documents.',
            $isKj => 'Review the documents and record the invoice verification decision.',
            $isFinance => $canApprove ? 'Review the prepared voucher and supporting documents before approval.' : 'Review the verified invoice and submit the payment voucher for approval.',
            default => 'Review the documents, upload demonstration evidence and record simulated payment.',
        } }}</div>
    </div>
    <div class="action-panel-body" style="font-size:13px;line-height:1.5;">
        @if (session('success'))
            <div role="status" class="payment-check" style="margin-bottom:12px;">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="payment-warning" style="font-size:12px;margin-bottom:12px;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @unless ($isPtj)
        <div class="delivery-reference" style="margin-top:0;">
            <div class="delivery-row"><span class="delivery-row-label">Payment Status</span><strong>{{ $deliveryOrder->payment_status }}</strong></div>
            <div class="delivery-row"><span class="delivery-row-label">Delivery Status</span><strong>{{ $deliveryOrder->delivery_order_status }}</strong></div>
            <div class="delivery-row"><span class="delivery-row-label">LO Status</span><strong>{{ $localOrder->lo_status }}</strong></div>
        </div>

        @endunless
        <h3 style="font-size:14px;margin:20px 0 8px;">Invoice Verification</h3>
        <div class="invoice-state {{ strtolower($invoiceStatus) }}">
            <strong>{{ match ($invoiceStatus) {
                'Pending' => 'Pending KJ Verification',
                'Returned' => 'Correction Required',
                'Historical' => 'Historical',
                default => $invoiceStatus,
            } }}</strong>
            @if ($isPtj && $invoiceStatus === 'Historical')
                <div>Verification was not recorded under the current workflow.</div>
            @endif
            @if ($deliveryOrder->invoice_verified_at)
                <div>Verified by {{ $deliveryOrder->invoiceVerifier?->user_name ?? 'Recorded KJ' }} · {{ $deliveryOrder->invoice_verified_at->format('d M Y, H:i') }}</div>
            @endif
            @if ($deliveryOrder->invoice_return_reason)
                <div>Return reason: {{ $deliveryOrder->invoice_return_reason }}</div>
            @endif
        </div>
        @if ($isPtj)
            <h3 style="font-size:14px;margin:20px 0 8px;">Payment Progress</h3>
            <p>{{ match (true) {
                $paid => 'Paid',
                $invoiceStatus === 'Returned' => 'Awaiting invoice correction',
                $invoiceStatus !== 'Verified' => 'Awaiting invoice verification',
                $approved => 'Awaiting Bendahari payment',
                $prepared => 'Awaiting voucher approval',
                default => 'Awaiting voucher preparation',
            } }}</p>
            <a class="document-button" href="{{ route('ptj.procurement.show', $procurementRequest) }}">View Procurement Request</a>
        @endif
        @if ($isKj && !$paid && in_array($invoiceStatus, ['Pending', 'Verified'], true))
            <p>Review the LO, DO and supplier invoice. Verify only if the documents match.</p>
            <form method="POST" action="{{ route('kj.invoices.decision', $paymentId) }}">
                @csrf
                <input type="hidden" name="invoice_revision" value="{{ hash('sha256', (string) $deliveryOrder->invoice_pdf_path) }}">
                @if ($invoiceStatus === 'Pending' && $hasReferences)
                    <button name="decision" value="verify" class="mark-paid-button" type="submit">Verify Invoice</button>
                @elseif (!$hasReferences)
                    <p>Invoice number or IR is missing. Return to PTJ to register the supplier invoice.</p>
                @else
                    <p>Return only if the invoice needs correction. Any existing voucher approval and evidence will be invalidated.</p>
                @endif
                <label for="reason" style="display:block;margin-top:12px;">Reason if returning for correction</label>
                <textarea name="reason" id="reason" rows="3" maxlength="1000" style="width:100%;border:1px solid #d9e2eb;border-radius:8px;padding:8px;">{{ old('reason') }}</textarea>
                <button name="decision" value="return" class="document-button" type="submit">Return to PTJ</button>
            </form>
        @elseif ($isPtj && !$paid && $invoiceStatus === 'Returned')
            <form method="POST" enctype="multipart/form-data" action="{{ route('ptj.invoices.resubmit', $paymentId) }}">
                @csrf
                <label for="corrected_invoice_reference">Supplier Invoice Number</label>
                <input type="text" id="corrected_invoice_reference" name="invoice_reference" value="{{ old('invoice_reference', $deliveryOrder->invoice_reference) }}" required maxlength="100" style="width:100%;margin:8px 0;padding:8px;border:1px solid #d9e2eb;border-radius:8px;">
                <p>The existing IR will be retained. If no IR was recorded, one will be generated.</p>
                <label for="corrected_invoice">Upload corrected supplier invoice (PDF, max 5 MB)</label>
                <input type="file" name="invoice_pdf" id="corrected_invoice" required accept="application/pdf,.pdf" style="width:100%;margin:8px 0;">
                <button type="submit" class="mark-paid-button">Resubmit to KJ</button>
            </form>
        @endif
        @if ($isFinance || $isBendahari)
        <h3 style="font-size:14px;margin:20px 0 8px;">1. Payment Voucher</h3>
        @if ($prepared)
            <div class="payment-check" style="display:block;">
                <strong>{{ $voucher['number'] ?? 'Historical voucher' }}</strong>
                <div>Prepared by: {{ $voucher['drafted_by'] ?? $voucher['reviewed_by'] ?? 'Not recorded' }}</div>
                <div>Preparation date: {{ !empty($voucher['confirmed_at']) ? \Illuminate\Support\Carbon::parse($voucher['confirmed_at'])->format('d M Y, H:i') : 'Not recorded' }}</div>
                <div>IR: {{ $deliveryOrder->ir_number ?? 'Not recorded' }}</div>
                <div>Invoice: {{ $deliveryOrder->invoice_reference ?? $voucher['invoice_reference'] ?? 'Not recorded' }}</div>
                <div><strong>{{ $approved ? 'Approved' : ($paid ? 'Historical approval record' : 'Awaiting voucher approval') }}</strong></div>
                @if ($deliveryOrder->voucher_approved_at)
                    <div>Approved by: {{ $voucher['approved_by'] ?? $deliveryOrder->voucherApprover?->user_name }}</div>
                    <div>Approval date: {{ $deliveryOrder->voucher_approved_at->format('d M Y, H:i') }}</div>
                @endif
                <div><strong>RM {{ number_format(($voucher['amount_cents'] ?? 0) / 100, 2) }}</strong></div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;">
                    <a class="document-button" target="_blank" rel="noopener" href="{{ route($prefix . '.voucher.view', $paymentId) }}">View Voucher</a>
                    <a class="document-button" href="{{ route($prefix . '.voucher.download', $paymentId) }}">Download PDF</a>
                </div>
            </div>
            @if (!$paid && $canPrepare)
                <p>Regeneration retains the voucher number but invalidates any prior approval and payment evidence.</p>
                <form method="POST" action="{{ route('finance.vouchers.voucher.generate', $paymentId) }}" onsubmit="return confirm('Regenerate and submit this voucher for fresh approval?');">
                    @csrf
                    <input type="hidden" name="voucher_revision" value="{{ hash('sha256', $deliveryOrder->voucher_file_path) }}">
                    <button type="submit" class="mark-paid-button">Regenerate &amp; Submit</button>
                </form>
            @elseif (!$paid && $canApprove && !$approved)
                @if ((int) ($voucher['prepared_by_user_id'] ?? 0) === (int) auth()->id())
                    <p>You cannot approve your own prepared voucher.</p>
                @else
                    <p>Review the voucher, LO, DO and supplier invoice before approving.</p>
                    <form method="POST" action="{{ route('finance.vouchers.voucher.approve', $paymentId) }}">
                        @csrf
                        <input type="hidden" name="voucher_revision" value="{{ hash('sha256', $deliveryOrder->voucher_file_path) }}">
                        <button type="submit" class="mark-paid-button">Approve Payment Voucher</button>
                    </form>
                @endif
            @endif
        @elseif ($paid)
            <p>This payment was recorded before voucher preparation was introduced. No voucher is available.</p>
        @elseif ($canPrepare && $hasReferences)
            <p>Review the LO, DO, supplier invoice and approved amount. The invoice and IR references are retrieved automatically.</p>
            <form method="POST" action="{{ route('finance.vouchers.voucher.generate', $paymentId) }}">
                @csrf
                @if ($deliveryOrder->voucher_file_path)
                    <input type="hidden" name="voucher_revision" value="{{ hash('sha256', $deliveryOrder->voucher_file_path) }}">
                    <p>The previous voucher number will be retained; the voucher requires fresh approval.</p>
                @endif
                <button type="submit" class="mark-paid-button">Prepare &amp; Submit Voucher</button>
            </form>
        @elseif ($canPrepare)
            <p>Ask KJ to return this historical invoice to PTJ for invoice number registration before preparing the voucher.</p>
        @endif

        @endif
        @if ($isBendahari)
        <h3 style="font-size:14px;margin:20px 0 8px;">2. Payment Evidence</h3>
        @if ($evidence)
            <div class="payment-check" style="display:block;">
                <strong>Demonstration evidence uploaded</strong>
                <div style="margin-top:8px;"><a class="document-button" target="_blank" rel="noopener" href="{{ route('bendahari.payments.evidence.view', $paymentId) }}">View Payment Evidence</a></div>
            </div>
        @endif
        @if (!$paid && $approved)
            <form method="POST" enctype="multipart/form-data" action="{{ route('bendahari.payments.evidence.upload', $paymentId) }}" style="margin-top:10px;">
                @csrf
                <input type="hidden" name="voucher_revision" value="{{ hash('sha256', $deliveryOrder->voucher_file_path) }}">
                <label for="payment_evidence">{{ $evidence ? 'Replace demonstration evidence' : 'Upload demonstration payment evidence' }}</label>
                <input id="payment_evidence" type="file" name="payment_evidence" accept="application/pdf,.pdf" required style="width:100%;margin:8px 0;">
                <div style="font-size:11px;color:#68778a;">PDF only · Maximum 5 MB · Use a demonstration document, not real bank records.</div>
                <button type="submit" class="mark-paid-button">{{ $evidence ? 'Replace Evidence' : 'Upload Evidence' }}</button>
            </form>
        @elseif (!$evidence)
            <p style="color:#68778a;">{{ $paid ? 'No demonstration evidence was recorded for this historical payment.' : 'An approved Finance Officer voucher is required before uploading payment evidence.' }}</p>
        @endif

        <h3 style="font-size:14px;margin:20px 0 8px;">3. Simulated Payment</h3>
        @if ($paid)
            <div class="payment-processed">
                <div class="payment-processed-icon">✓</div>
                <div>
                    <div class="payment-processed-title">Payment Recorded</div>
                    <div class="payment-processed-text">
                        {{ $deliveryOrder->paid_at?->format('d M Y, h:i A') ?? 'Payment date not recorded (historical)' }}
                    </div>
                </div>
            </div>
        @else
            <div class="payment-warning" style="font-size:11px;">Simulation only — no funds will be transferred.</div>
            @if ($approved && $evidence)
                <form method="POST" action="{{ route('bendahari.payments.mark-paid', $paymentId) }}" id="markPaidForm">
                    @csrf
                <input type="hidden" name="voucher_revision" value="{{ hash('sha256', $deliveryOrder->voucher_file_path) }}">
                    <button type="submit" class="mark-paid-button" id="markPaidButton">Confirm Simulated Payment</button>
                </form>
            @else
                <button type="button" class="mark-paid-button" disabled style="opacity:.45;cursor:not-allowed;">Confirm Simulated Payment</button>
                <p style="color:#68778a;font-size:11px;">An approved Finance Officer voucher and uploaded evidence are required.</p>
            @endif
        @endif
        @endif
    </div>
</aside>



</div>

@endsection



@section('page-script')

<script>

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            const form =
                document.getElementById(
                    'markPaidForm'
                );

            const button =
                document.getElementById(
                    'markPaidButton'
                );


            /*
            |--------------------------------------------------------------------------
            | Paid history records do not have a payment form
            |--------------------------------------------------------------------------
            */

            if (!form || !button) {
                return;
            }


            form.addEventListener(
                'submit',
                function () {

                    button.disabled = true;

                    button.textContent =
                        'Processing Payment...';

                }
            );

        }
    );

</script>

@endsection