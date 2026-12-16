@extends('layouts.ucpms')

@section('title', 'PTJ Quotation Evaluation - UCPMS')

@section('page-style')

    .evaluation-header {
        margin-bottom: 22px;
        padding: 22px 24px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: var(--shadow);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }

    .evaluation-title {
        margin: 0;
        color: var(--navy);
        font-size: 23px;
        font-weight: 800;
    }

    .evaluation-subtitle {
        margin-top: 8px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .draft-badge {
        display: inline-block;
        margin-top: 10px;
        padding: 6px 12px;
        border-radius: 999px;
        background: var(--warning-soft);
        color: #986300;
        font-size: 11px;
        font-weight: 800;
    }

    .back-button {
        padding: 11px 15px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #fff;
        color: var(--text);
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .evaluation-grid {
        display: grid;
        grid-template-columns: minmax(0, .95fr) minmax(0, 1.35fr);
        align-items: start;
        gap: 22px;
    }

    .evaluation-column {
        display: flex;
        flex-direction: column;
        min-width: 0;
        gap: 22px;
    }

    .evaluation-card {
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: var(--shadow);
    }

    .evaluation-card-header {
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
    }

    .evaluation-card-title {
        color: var(--navy);
        font-size: 16px;
        font-weight: 800;
    }

    .evaluation-card-description {
        margin-top: 5px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .evaluation-card-body {
        padding: 20px;
    }

    .information-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .information-full {
        grid-column: 1 / -1;
    }

    .information-label {
        margin-bottom: 5px;
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
    }

    .information-value {
        color: var(--text);
        font-size: 13px;
        font-weight: 650;
        overflow-wrap: anywhere;
    }

    .information-description {
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #fafbfd;
        line-height: 1.65;
        white-space: pre-wrap;
    }

    .items-wrapper {
        overflow-x: auto;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
    }

    .items-table th,
    .items-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border);
        text-align: left;
        font-size: 12px;
    }

    .items-table th {
        background: #f8fafc;
        color: var(--muted);
        font-size: 10px;
        font-weight: 800;
    }

    .items-total {
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        background: #fafbfd;
        font-weight: 800;
        color: var(--navy);
    }

    .quotation-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .quotation-card {
        min-width: 0;
        padding: 18px;
        border: 1px solid var(--border);
        border-radius: 14px;
        background: #fff;
        display: flex;
        flex-direction: column;
        gap: 12px;
        transition: .2s ease;
    }

    .quotation-card.selected {
        border: 2px solid var(--primary);
        background: var(--primary-soft);
    }

    .quotation-card.ai-recommended {
        border-color: #4b9bd3;
    }

    .quotation-card.selected.ai-recommended {
        border: 2px solid var(--primary);
    }

    .quotation-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .vendor-name {
        font-size: 14px;
        font-weight: 800;
        line-height: 1.4;
        color: var(--navy);
        overflow-wrap: anywhere;
        cursor: pointer;
    }

    .quotation-radio {
        width: 18px;
        height: 18px;
        accent-color: var(--primary);
        cursor: pointer;
        flex-shrink: 0;
    }

    .quotation-reference {
        color: var(--muted);
        font-size: 10px;
        overflow-wrap: anywhere;
    }

    .quotation-price {
        color: var(--primary);
        font-size: 19px;
        font-weight: 850;
    }

    .quotation-detail {
        padding: 8px 0;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 11px;
    }

    .quotation-detail span:first-child {
        color: var(--muted);
    }

    .quotation-detail span:last-child {
        color: var(--text);
        font-weight: 700;
        text-align: right;
        overflow-wrap: anywhere;
    }

    .quotation-pdf {
        display: block;
        margin-top: auto;
        padding: 11px;
        background: #f7f9fc;
        border: 1px solid var(--border);
        border-radius: 9px;
        color: var(--text);
        text-decoration: none;
        text-align: center;
        font-size: 11px;
        font-weight: 750;
    }

    .ai-label {
        padding: 8px;
        border-radius: 8px;
        background: #e7f4fd;
        color: #1976b9;
        text-align: center;
        font-size: 10px;
        font-weight: 800;
    }

    .proposal-label {
        padding: 8px;
        border-radius: 8px;
        background: var(--success-soft);
        color: var(--success);
        text-align: center;
        font-size: 10px;
        font-weight: 800;
    }

    .ai-box {
        padding: 17px;
        border: 1px solid #b9d9f5;
        border-radius: 12px;
        background: #f1f8fe;
    }

    .ai-status {
        margin-bottom: 14px;
        font-size: 12px;
        font-weight: 800;
        color: var(--navy);
    }

    .ai-vendor {
        font-size: 17px;
        font-weight: 850;
        color: #17324d;
    }

    .ai-amount {
        margin-top: 5px;
        color: #1976b9;
        font-size: 13px;
        font-weight: 750;
    }

    .ai-justification {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid #cfe4f6;
        color: #536177;
        font-size: 12px;
        line-height: 1.7;
        white-space: normal;
        text-align: justify;
        text-indent: 0;
        overflow-wrap: anywhere;
    }

    .notice {
        padding: 12px 14px;
        border-radius: 10px;
        background: var(--primary-soft);
        color: var(--text);
        font-size: 12px;
        line-height: 1.7;
    }

    .notice + .notice {
        margin-top: 12px;
    }

    .proposal-textarea {
        width: 100%;
        min-height: 140px;
        margin-top: 9px;
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.6;
        resize: vertical;
    }

    .proposal-textarea:focus {
        outline: none;
        border-color: var(--primary);
    }

    .proposal-label-title {
        display: block;
        font-size: 12px;
        font-weight: 750;
        color: var(--navy);
    }

    .save-proposal {
        width: 100%;
        min-height: 45px;
        margin-top: 15px;
        padding: 12px;
        border: none;
        border-radius: 10px;
        background: var(--primary);
        color: #fff;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
    }

    .message {
        margin-bottom: 18px;
        padding: 13px 16px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
    }

    .message-success {
        background: var(--success-soft);
        color: var(--success);
    }

    .message-error {
        background: var(--danger-soft);
        color: var(--danger);
    }


    .proposal-action-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 15px;
    }

    .proposal-action-row .save-proposal {
        margin-top: 0;
    }

    .save-draft-button {
        background: #eef2f7;
        color: #475569;
        border: 1px solid var(--border);
    }

    .save-draft-button:hover {
        background: #e2e8f0;
    }

    .submit-verifier-button {
        background: var(--primary);
        color: #fff;
    }

    .submit-verifier-button:hover {
        filter: brightness(0.94);
    }

    @media (max-width: 650px) {
        .proposal-action-row {
            grid-template-columns: 1fr;
        }
    }


    @media (max-width: 1200px) {
        .quotation-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1050px) {
        .evaluation-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 650px) {
        .evaluation-header {
            flex-direction: column;
        }

        .quotation-grid,
        .information-grid {
            grid-template-columns: 1fr;
        }

        .information-full {
            grid-column: auto;
        }
    }
    /* Higher-value supplier documents: make previously uploaded PDFs obvious. */
    .higher-value-documents {
        background: #f4f8ff;
        border: 1px solid #c9d8ee;
        border-radius: 10px;
        padding: 12px;
        margin-top: 12px;
    }
    .higher-value-documents[hidden] { display: none !important; }
    .higher-value-documents h4 { margin: 0 0 6px; font-size: 12px; }
    .higher-value-documents small {
        display: block;
        margin-top: 3px;
        font-size: 11px;
        line-height: 1.5;
        color: var(--muted);
    }
    .supplier-document {
        padding: 10px 0;
        border-top: 1px solid #dce6f3;
    }
    .supplier-document:first-of-type { border-top: 0; }
    .supplier-document-title {
        margin-bottom: 6px;
        font-size: 11px;
        line-height: 1.5;
        font-weight: 800;
        color: var(--navy);
    }
    .supplier-document-status {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 750;
    }
    .supplier-document-status.uploaded { color: #177349; }
    .supplier-document-status.missing { color: #9b5c18; }
    .supplier-document-link {
        display: inline-block;
        margin-top: 6px;
        font-size: 11px;
        font-weight: 800;
        color: var(--primary);
        text-decoration: underline;
    }
    .supplier-document-replace { margin-top: 8px; }
    .supplier-document-replace summary {
        width: fit-content;
        cursor: pointer;
        color: var(--primary);
        font-size: 11px;
        font-weight: 750;
    }
    .supplier-document-replace label,
    .supplier-document-upload-label {
        display: block;
        margin-top: 8px;
        font-size: 11px;
        font-weight: 700;
        color: var(--text);
    }
    .higher-value-documents input[type=file] {
        display: block;
        width: 100%;
        max-width: 100%;
        margin-top: 5px;
        font-size: 11px;
    }

    /*
     | Responsive quotation layout.
     | Keep quotation cards inside the available page width at normal zoom.
     | Does not change PDF upload inputs, forms, or quotation logic.
     */
    .evaluation-grid,
    .evaluation-column,
    .evaluation-card,
    .quotation-grid,
    .quotation-card,
    .higher-value-documents,
    .supplier-document {
        min-width: 0;
    }

    @media (max-width: 1900px) and (min-width: 1051px) {
        .quotation-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1050px) {
        .evaluation-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 800px) {
        .quotation-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .quotation-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
@endsection

@section('content')

@php
    $requestNumber = 'REQ-' . str_pad(
        $procurementRequest->procurement_request_id,
        4,
        '0',
        STR_PAD_LEFT
    );

    $aiRecommendation = $procurementRequest->aiRecommendation;
    $aiStatus = $aiRecommendation?->api_status;

    $recommendedQuotation = $aiRecommendation?->recommended_quotation_id
        ? $procurementRequest->quotations->firstWhere(
            'quotation_id',
            $aiRecommendation->recommended_quotation_id
        )
        : null;

    /*
    | Convert anonymous AI vendor references to real
    | vendor names for display, just like the KJ page.
    */

    $indexToLetters = function (int $index): string {
        $letters = '';
        $index++;

        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)) . $letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    };

    $vendorDisplayMap = [];

    $quotationsForMapping = $procurementRequest
        ->quotations
        ->sortBy('quotation_id')
        ->values();

    foreach ($quotationsForMapping as $index => $quotation) {
        $code = 'Vendor ' . $indexToLetters($index);

        $vendorDisplayMap[$code] =
            $quotation->vendor?->company_name ?? $code;
    }

    $displayJustification =
        $aiRecommendation?->justification_text;

    if ($displayJustification) {
        $displayJustification = preg_replace_callback(
            '/\bVendor [A-Z]+\b/',
            function ($matches) use ($vendorDisplayMap) {
                return $vendorDisplayMap[$matches[0]]
                    ?? $matches[0];
            },
            $displayJustification
        );
    }

    $proposedQuotationId = old(
        'proposed_quotation_id',
        $procurementRequest->proposed_quotation_id
    );
@endphp

<section class="evaluation-header">
    <div>
        <h1 class="evaluation-title">
            PTJ Quotation Evaluation — {{ $requestNumber }}
        </h1>

        <div class="evaluation-subtitle">
            {{ $procurementRequest->request_title }}
            <br>
            Compare submitted quotations, review the AI recommendation,
            and propose the most suitable vendor.
        </div>

        <span class="draft-badge">Draft</span>
    </div>

    <a
        href="{{ route('ptj.procurement.index') }}"
        class="back-button"
    >
        Back to Request List
    </a>
</section>

@if(session('success'))
    <div class="message message-success">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="message message-error">
        {{ $errors->first() }}
    </div>
@endif

<form
    method="POST"
    action="{{ route('ptj.procurement.proposal.save', $procurementRequest) }}"
    id="proposalForm"
    enctype="multipart/form-data"
>
    @csrf

    <div class="evaluation-grid">

        {{-- LEFT COLUMN --}}
        <div class="evaluation-column">

            {{-- Request Information --}}
            <section class="evaluation-card">
                <div class="evaluation-card-header">
                    <div class="evaluation-card-title">
                        Request Information
                    </div>
                    <div class="evaluation-card-description">
                        Procurement details entered by PTJ staff.
                    </div>
                </div>

                <div class="evaluation-card-body">
                    <div class="information-grid">
                        <div>
                            <div class="information-label">Requester</div>
                            <div class="information-value">
                                {{ $procurementRequest->user?->user_name ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="information-label">Staff ID</div>
                            <div class="information-value">
                                {{ $procurementRequest->user?->staff_id ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="information-label">PTJ Department</div>
                            <div class="information-value">
                                {{ $procurementRequest->ptjDepartment?->department_name ?? '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="information-label">Date Created</div>
                            <div class="information-value">
                                {{ $procurementRequest->created_at?->format('d M Y, h:i A') ?? '-' }}
                            </div>
                        </div>

                        <div class="information-full">
                            <div class="information-label">
                                Request Description
                            </div>

                            <div class="information-value information-description">
                                {{ $procurementRequest->request_description }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Request Items --}}
            <section class="evaluation-card">
                <div class="evaluation-card-header">
                    <div class="evaluation-card-title">
                        Request Items
                    </div>
                    <div class="evaluation-card-description">
                        Itemized procurement requirements.
                    </div>
                </div>

                <div class="items-wrapper">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Qty.</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($procurementRequest->items as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $item->item_name }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>
                                        RM {{ number_format((float) $item->unit_price, 2) }}
                                    </td>
                                    <td>
                                        RM {{ number_format((float) $item->total_price, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="items-total">
                    <span>Estimated Amount</span>
                    <span>
                        RM {{ number_format((float) $procurementRequest->estimated_amount, 2) }}
                    </span>
                </div>
            </section>

            {{-- PTJ Proposal --}}
            <section class="evaluation-card">
                <div class="evaluation-card-header">
                    <div class="evaluation-card-title">
                        PTJ Vendor Proposal
                    </div>
                    <div class="evaluation-card-description">
                        Select a vendor and explain your decision.
                    </div>
                </div>

                <div class="evaluation-card-body">
                    <div class="notice">
                        Select one vendor from the quotation comparison
                        on the right. The AI recommendation is advisory
                        only, so you may choose a different vendor
                        based on your assessment.
                    </div>

                    <div class="notice">
                        Saving the proposal will not submit it to the
                        Verifier or reserve departmental budget.
                    </div>

                    <div
                        id="routingPreview"
                        class="notice"
                        style="margin-top:14px;"
                        data-estimated-cents="{{ (int) round((float) $procurementRequest->estimated_amount * 100) }}"
                        role="status"
                        aria-live="polite"
                    >
                        <strong id="routingLabel">Select a quotation to preview the procurement route.</strong>
                        <div id="routingDetails" style="margin-top:5px;"></div>
                    </div>

                    @error('supporting_documents')
                        <div class="message message-error" style="margin-top:12px;">{{ $message }}</div>
                    @enderror
                    <div style="margin-top:18px;">
                        <label
                            for="selectionJustification"
                            class="proposal-label-title"
                        >
                            Selection Justification
                            <span style="color:var(--danger);">*</span>
                        </label>

                        <textarea
                            name="selection_justification"
                            id="selectionJustification"
                            class="proposal-textarea"
                            placeholder="Explain why this vendor offers the most suitable quotation, considering price, warranty, delivery lead time and payment terms..."
                            required
                        >{{ old('selection_justification', $procurementRequest->selection_justification) }}</textarea>

                        @error('selection_justification')
                            <div class="message message-error" style="margin-top:10px;">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    
                    <div class="proposal-action-row">

                        <!-- Optional: Save the vendor selection as Draft -->
                        <button
                            type="submit"
                            class="save-proposal save-draft-button"
                            id="saveProposalButton"
                        >
                            Save Draft
                        </button>

                        <!-- Primary: Save and submit directly to Verifier -->
                        <button
                            type="submit"
                            class="save-proposal submit-verifier-button"
                            id="submitVerifierButton"
                            formaction="{{ route(
                                'ptj.procurement.submit-verifier',
                                $procurementRequest
                            ) }}"
                        >
                            Submit to Verifier
                        </button>

                    </div>

                </div>
            </section>

        </div>

        {{-- RIGHT COLUMN --}}
        <div class="evaluation-column">

            {{-- Quotation Comparison --}}
            <section class="evaluation-card">
                <div class="evaluation-card-header">
                    <div class="evaluation-card-title">
                        Vendor Quotation Comparison
                    </div>
                    <div class="evaluation-card-description">
                        Compare all quotations and select the vendor
                        you want to propose.
                    </div>
                </div>

                <div class="evaluation-card-body">
                    <div class="quotation-grid">

                        @forelse($procurementRequest->quotations as $quotation)

                            @php
                                $isProposed =
                                    (int) $proposedQuotationId
                                    === (int) $quotation->quotation_id;

                                $isAiRecommended =
                                    $aiStatus === 'Completed'
                                    && $aiRecommendation?->recommended_quotation_id !== null
                                    && (int) $aiRecommendation->recommended_quotation_id
                                        === (int) $quotation->quotation_id;
                            @endphp

                            <div
                                class="quotation-card
                                    {{ $isProposed ? 'selected' : '' }}
                                    {{ $isAiRecommended ? 'ai-recommended' : '' }}"
                                id="quotation-card-{{ $quotation->quotation_id }}"
                            >
                                <div class="quotation-header">
                                    <label
                                        class="vendor-name"
                                        for="quotation-{{ $quotation->quotation_id }}"
                                    >
                                        {{ $quotation->vendor?->company_name ?? 'Vendor' }}
                                    </label>

                                    <input
                                        type="radio"
                                        name="proposed_quotation_id"
                                        value="{{ $quotation->quotation_id }}"
                                        data-total-cents="{{ (int) round((float) $quotation->total_amount * 100) }}"
                                        class="quotation-radio"
                                        id="quotation-{{ $quotation->quotation_id }}"
                                        @checked($isProposed)
                                        required
                                    >
                                </div>

                                <div class="quotation-reference">
                                    Ref: {{ $quotation->quotation_reference_number ?? '-' }}
                                </div>

                                <div class="quotation-price">
                                    RM {{ number_format((float) $quotation->total_amount, 2) }}
                                </div>

                                <div>
                                    <div class="quotation-detail">
                                        <span>Quotation Date</span>
                                        <span>
                                            {{ optional($quotation->quotation_date)->format('d M Y') ?? '-' }}
                                        </span>
                                    </div>

                                    <div class="quotation-detail">
                                        <span>Warranty</span>
                                        <span>
                                            {{ $quotation->warranty_period !== null ? $quotation->warranty_period . ' months' : '-' }}
                                        </span>
                                    </div>

                                    <div class="quotation-detail">
                                        <span>Delivery</span>
                                        <span>
                                            {{ $quotation->delivery_lead_time !== null ? $quotation->delivery_lead_time . ' days' : '-' }}
                                        </span>
                                    </div>

                                    <div class="quotation-detail">
                                        <span>Payment Terms</span>
                                        <span>
                                            {{ $quotation->payment_terms ?: '-' }}
                                        </span>
                                    </div>
                                </div>

                                <a
                                    href="{{ asset('storage/' . $quotation->quotation_file_path) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="quotation-pdf"
                                >
                                    View Quotation PDF
                                </a>

                                <div class="higher-value-documents" data-higher-documents hidden>
                                    <h4>Additional supplier documents</h4>
                                    <small>Required for each vendor in higher-value procurement. Previously uploaded PDFs are retained; you only need to upload missing files or replace a document when necessary.</small>

                                    <div class="supplier-document">
                                        <div class="supplier-document-title">SSM Registration Certificate</div>
                                        @if($quotation->ssm_certificate_path)
                                            <div class="supplier-document-status uploaded">
                                                <span aria-hidden="true">&#10003;</span>
                                                <span>Document already uploaded</span>
                                            </div>
                                            <a
                                                class="supplier-document-link"
                                                target="_blank"
                                                rel="noopener"
                                                href="{{ route('procurement.supporting-document.show', [$quotation, 'ssm_certificate']) }}"
                                            >View PDF</a>
                                            <details class="supplier-document-replace">
                                                <summary>Replace PDF (optional)</summary>
                                                <label for="doc-ssm_certificate-{{ $quotation->quotation_id }}">Choose replacement PDF</label>
                                                <input
                                                    id="doc-ssm_certificate-{{ $quotation->quotation_id }}"
                                                    type="file"
                                                    name="supporting_documents[{{ $quotation->quotation_id }}][ssm_certificate]"
                                                    accept="application/pdf,.pdf"
                                                >
                                            </details>
                                        @else
                                            <div class="supplier-document-status missing">
                                                <span>Not uploaded</span>
                                            </div>
                                            <label class="supplier-document-upload-label" for="doc-ssm_certificate-{{ $quotation->quotation_id }}">Upload PDF</label>
                                            <input
                                                id="doc-ssm_certificate-{{ $quotation->quotation_id }}"
                                                type="file"
                                                name="supporting_documents[{{ $quotation->quotation_id }}][ssm_certificate]"
                                                accept="application/pdf,.pdf"
                                            >
                                        @endif
                                        @error('supporting_documents.' . $quotation->quotation_id . '.ssm_certificate')
                                            <div class="message message-error">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="supplier-document">
                                        <div class="supplier-document-title">MOF Registration Certificate</div>
                                        @if($quotation->mof_certificate_path)
                                            <div class="supplier-document-status uploaded">
                                                <span aria-hidden="true">&#10003;</span>
                                                <span>Document already uploaded</span>
                                            </div>
                                            <a
                                                class="supplier-document-link"
                                                target="_blank"
                                                rel="noopener"
                                                href="{{ route('procurement.supporting-document.show', [$quotation, 'mof_certificate']) }}"
                                            >View PDF</a>
                                            <details class="supplier-document-replace">
                                                <summary>Replace PDF (optional)</summary>
                                                <label for="doc-mof_certificate-{{ $quotation->quotation_id }}">Choose replacement PDF</label>
                                                <input
                                                    id="doc-mof_certificate-{{ $quotation->quotation_id }}"
                                                    type="file"
                                                    name="supporting_documents[{{ $quotation->quotation_id }}][mof_certificate]"
                                                    accept="application/pdf,.pdf"
                                                >
                                            </details>
                                        @else
                                            <div class="supplier-document-status missing">
                                                <span>Not uploaded</span>
                                            </div>
                                            <label class="supplier-document-upload-label" for="doc-mof_certificate-{{ $quotation->quotation_id }}">Upload PDF</label>
                                            <input
                                                id="doc-mof_certificate-{{ $quotation->quotation_id }}"
                                                type="file"
                                                name="supporting_documents[{{ $quotation->quotation_id }}][mof_certificate]"
                                                accept="application/pdf,.pdf"
                                            >
                                        @endif
                                        @error('supporting_documents.' . $quotation->quotation_id . '.mof_certificate')
                                            <div class="message message-error">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="supplier-document">
                                        <div class="supplier-document-title">Recent Bank Statement (at least one month)</div>
                                        @if($quotation->bank_statement_path)
                                            <div class="supplier-document-status uploaded">
                                                <span aria-hidden="true">&#10003;</span>
                                                <span>Document already uploaded</span>
                                            </div>
                                            <a
                                                class="supplier-document-link"
                                                target="_blank"
                                                rel="noopener"
                                                href="{{ route('procurement.supporting-document.show', [$quotation, 'bank_statement']) }}"
                                            >View PDF</a>
                                            <details class="supplier-document-replace">
                                                <summary>Replace PDF (optional)</summary>
                                                <label for="doc-bank_statement-{{ $quotation->quotation_id }}">Choose replacement PDF</label>
                                                <input
                                                    id="doc-bank_statement-{{ $quotation->quotation_id }}"
                                                    type="file"
                                                    name="supporting_documents[{{ $quotation->quotation_id }}][bank_statement]"
                                                    accept="application/pdf,.pdf"
                                                >
                                            </details>
                                        @else
                                            <div class="supplier-document-status missing">
                                                <span>Not uploaded</span>
                                            </div>
                                            <label class="supplier-document-upload-label" for="doc-bank_statement-{{ $quotation->quotation_id }}">Upload PDF</label>
                                            <input
                                                id="doc-bank_statement-{{ $quotation->quotation_id }}"
                                                type="file"
                                                name="supporting_documents[{{ $quotation->quotation_id }}][bank_statement]"
                                                accept="application/pdf,.pdf"
                                            >
                                        @endif
                                        @error('supporting_documents.' . $quotation->quotation_id . '.bank_statement')
                                            <div class="message message-error">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                @if($isAiRecommended)
                                    <div class="ai-label">
                                        AI Recommended Best Value
                                    </div>
                                @endif

                                @if($isProposed)
                                    <div class="proposal-label">
                                        PTJ Proposed Vendor
                                    </div>
                                @endif
                            </div>

                        @empty
                            <p>No vendor quotations found.</p>
                        @endforelse

                    </div>

                    @error('proposed_quotation_id')
                        <div class="message message-error" style="margin-top:14px;">
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            </section>

            {{-- AI Evaluation --}}
            <section class="evaluation-card">
                <div class="evaluation-card-header">
                    <div class="evaluation-card-title">
                        AI Quotation Evaluation
                    </div>
                    <div class="evaluation-card-description">
                        AI-assisted Best Value for Money recommendation.
                    </div>
                </div>

                <div class="evaluation-card-body">

                    @if(!$aiRecommendation)
                        <div class="notice">
                            No AI evaluation record is available.
                            You may review the quotations manually.
                        </div>

                    @elseif($aiStatus === 'Pending')
                        <div class="notice">
                            <strong>AI Evaluation Pending</strong>
                            <p>
                                Evaluation has been queued.
                                Refresh the page later to view its result.
                            </p>
                        </div>

                    @elseif($aiStatus === 'Processing')
                        <div class="notice">
                            <strong>AI Evaluation in Progress</strong>
                            <p>
                                Gemini is currently evaluating the quotations.
                            </p>
                        </div>

                    @elseif($aiStatus === 'Completed' && $recommendedQuotation)
                        <div class="ai-status">
                            Evaluation Completed
                        </div>

                        <div class="ai-box">
                            <div class="ai-vendor">
                                {{ $recommendedQuotation->vendor?->company_name ?? 'Vendor' }}
                            </div>

                            <div class="ai-amount">
                                RM {{ number_format((float) $recommendedQuotation->total_amount, 2) }}
                            </div>

                            <div class="ai-justification">
                                {{ $displayJustification ?: 'No explanation was provided.' }}
                            </div>
                        </div>

                        <div class="notice" style="margin-top:14px;">
                            This recommendation is advisory only.
                            PTJ remains responsible for proposing a
                            suitable quotation, and KJ retains approval authority.
                        </div>

                    @elseif(in_array($aiStatus, ['Failed', 'Timeout'], true))
                        <div class="notice">
                            <strong>AI Recommendation Unavailable</strong>
                            <p>
                                AI evaluation could not be completed.
                                You may still compare the quotations
                                and propose a vendor manually.
                            </p>
                        </div>

                    @else
                        <div class="notice">
                            AI recommendation details are currently unavailable.
                            Manual quotation review remains available.
                        </div>
                    @endif

                </div>
            </section>

        </div>
    </div>
</form>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const quotationRadios = document.querySelectorAll(
        'input[name="proposed_quotation_id"]'
    );

    const routingPreview = document.getElementById('routingPreview');
    const routingLabel = document.getElementById('routingLabel');
    const routingDetails = document.getElementById('routingDetails');
    const estimatedCents = Number(routingPreview.dataset.estimatedCents);
    const delegatedLimitCents = {{ \App\Services\ProcurementValueClassifier::DELEGATED_LIMIT_CENTS }};
    const directLimitCents = {{ \App\Services\ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS }};

    function updateRoutingPreview() {
        const checked = document.querySelector('input[name="proposed_quotation_id"]:checked');
        if (!checked) {
            routingLabel.textContent = 'Select a quotation to preview the procurement route.';
            routingDetails.textContent = '';
            document.querySelectorAll('[data-higher-documents]').forEach(section => {
                section.hidden = !(estimatedCents > delegatedLimitCents);
            });
            return;
        }

        const selectedCents = Number(checked.dataset.totalCents);
        const routingCents = Math.max(estimatedCents, selectedCents);
        const higher = routingCents > delegatedLimitCents && routingCents <= directLimitCents;
        document.querySelectorAll('[data-higher-documents]').forEach(section => {
            section.hidden = !higher;
        });
        const money = new Intl.NumberFormat('en-MY', {
            style: 'currency', currency: 'MYR'
        }).format(routingCents / 100);

        if (routingCents > directLimitCents || routingCents <= 0) {
            routingLabel.textContent = 'Outside the current RM50,000 scope';
            routingDetails.textContent = 'This quotation cannot be submitted through the current Direct Purchase workflow.';
        } else if (routingCents > delegatedLimitCents) {
            routingLabel.textContent = 'Higher-value procurement (above RM20,000)';
            routingDetails.textContent = 'Routing amount: ' + money + '. After PTJ verification and KJ approval, JKSH B records the committee decision for Bendahari verification. Finance Officer then prepares the Draft LO for Bendahari approval.';
        } else {
            routingLabel.textContent = 'Existing delegated procurement (up to RM20,000)';
            routingDetails.textContent = 'Routing amount: ' + money + '. After verification and KJ request approval, the existing Finance Officer and KJ LO process applies.';
        }
    }

    quotationRadios.forEach(function (radio) {

        radio.addEventListener('change', function () {

            document.querySelectorAll('.quotation-card')
                .forEach(function (card) {
                    card.classList.remove('selected');
                });

            const selectedCard = document.getElementById(
                'quotation-card-' + radio.value
            );

            if (selectedCard) {
                selectedCard.classList.add('selected');
            }
            updateRoutingPreview();
        });
    });

    updateRoutingPreview();

    const proposalForm = document.getElementById('proposalForm');

    let isSubmitting = false;

    proposalForm.addEventListener('submit', function (event) {

        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        const selectedQuotation = document.querySelector(
            'input[name="proposed_quotation_id"]:checked'
        );

        const justification = document
            .getElementById('selectionJustification')
            .value
            .trim();

        if (!selectedQuotation) {
            event.preventDefault();

            alert('Please select a vendor quotation.');
            return;
        }

        if (!justification) {
            event.preventDefault();

            alert('Please provide your selection justification.');
            return;
        }

        const isSubmittingToVerifier =
            event.submitter?.id === 'submitVerifierButton';

        if (isSubmittingToVerifier) {

            const confirmed = confirm(
                'Submit this procurement request to the PTJ Verifier? ' +
                'The system will validate and reserve the required budget. ' +
                'You will no longer be able to modify this Draft.'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }
        }

        isSubmitting = true;
    });
});
</script>


@endsection
