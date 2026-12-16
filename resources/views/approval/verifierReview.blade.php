@extends('layouts.ucpms')

@section('title', 'Verify Procurement Request - UCPMS')

@section('page-style')

/*
|--------------------------------------------------------------------------
| Module 4 — Verifier Review Page
|--------------------------------------------------------------------------
| This layout already receives a <style> wrapper from layouts.ucpms.
| Do not add additional style tags here.
*/

.vr-page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
    padding: 22px 24px;
    background: var(--surface, #ffffff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 16px;
    box-shadow: var(--shadow);
}

.vr-page-title {
    margin: 0;
    color: var(--navy, #10284b);
    font-size: 23px;
    font-weight: 800;
    line-height: 1.35;
}

.vr-page-subtitle {
    margin: 7px 0 0;
    font-size: 12px;
    color: var(--muted, #64748b);
    line-height: 1.6;
    text-align: left;
}

.vr-page-status {
    display: inline-block;
    margin-top: 10px;
    padding: 7px 12px;
    border-radius: 999px;
    background: #fff4df;
    color: #986300;
    font-size: 11px;
    font-weight: 800;
}

.vr-back-button {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 10px 15px;
    background: #ffffff;
    color: var(--text, #334155);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 10px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 750;
}

.vr-back-button:hover {
    background: #f8fafc;
    color: var(--navy, #10284b);
}

.vr-layout {
    display: grid;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.35fr);
    gap: 22px;
    align-items: start;
}

.vr-column {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.vr-card {
    min-width: 0;
    overflow: hidden;
    background: var(--surface, #ffffff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 16px;
    box-shadow: var(--shadow);
}

.vr-card-header {
    padding: 18px 20px;
    border-bottom: 1px solid var(--border, #e2e8f0);
}

.vr-card-title {
    margin: 0;
    color: var(--navy, #10284b);
    font-size: 15px;
    font-weight: 800;
}

.vr-card-subtitle {
    margin: 6px 0 0;
    color: var(--muted, #64748b);
    font-size: 11px;
    line-height: 1.6;
    text-align: left;
}

.vr-card-body {
    padding: 20px;
}

.vr-information-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.vr-information-full {
    grid-column: 1 / -1;
}

.vr-label {
    display: block;
    margin-bottom: 6px;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted, #64748b);
    text-align: left;
}

.vr-value {
    display: block;
    font-size: 12px;
    font-weight: 650;
    color: var(--text, #334155);
    line-height: 1.65;
    text-align: left;
    overflow-wrap: anywhere;
}

.vr-text-box {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 10px;
    background: #f8fafc;
    color: var(--text, #334155);
    text-align: left;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font-size: 12px;
    line-height: 1.7;
}

.vr-table-scroll {
    width: 100%;
    overflow-x: auto;
}

.vr-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 460px;
}

.vr-table th {
    padding: 12px 14px;
    background: #f8fafc;
    border-bottom: 1px solid var(--border, #e2e8f0);
    color: var(--muted, #64748b);
    text-align: left;
    font-size: 10px;
    font-weight: 800;
}

.vr-table td {
    padding: 13px 14px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    color: var(--text, #334155);
    text-align: left;
    vertical-align: middle;
    font-size: 11px;
}

.vr-table tbody tr:last-child td {
    border-bottom: 0;
}

.vr-table .vr-number {
    white-space: nowrap;
}

.vr-items-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    background: #f8fafc;
    color: var(--navy, #10284b);
    font-size: 13px;
    font-weight: 800;
}

/*
|--------------------------------------------------------------------------
| Department Budget Overview
|--------------------------------------------------------------------------
*/

.vr-budget-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.vr-budget-box {
    min-width: 0;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #f8fafc;
}

.vr-budget-box.available {
    background: #f0fdf8;
    border-color: #bcebd8;
}

.vr-budget-box.reserved {
    background: #eff6ff;
    border-color: #c9dcff;
}

.vr-budget-label {
    font-size: 11px;
    color: #64748b;
    font-weight: 700;
    text-align: left;
}

.vr-budget-amount {
    margin-top: 7px;
    font-size: 19px;
    font-weight: 850;
    color: #10284b;
    line-height: 1.35;
    white-space: nowrap;
}

.vr-budget-box.available .vr-budget-amount {
    color: #047857;
}

.vr-budget-note {
    margin-top: 14px;
    padding: 13px 14px;
    border-radius: 10px;
    background: #eef5ff;
    color: #475569;
    font-size: 11px;
    line-height: 1.7;
    text-align: left;
}

/*
|--------------------------------------------------------------------------
| Vendor Quotation Cards
|--------------------------------------------------------------------------
*/

.vr-quotation-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
}

.vr-quotation-card {
    min-width: 0;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    gap: 11px;
}

.vr-quotation-card.proposed {
    padding: 14px;
    border: 2px solid #099a9a;
    background: #ebf9f7;
}

.vr-vendor-name {
    color: var(--navy, #10284b);
    font-size: 12px;
    font-weight: 800;
    line-height: 1.5;
    text-align: left;
    overflow-wrap: anywhere;
}

.vr-quotation-reference {
    color: var(--muted, #64748b);
    font-size: 10px;
    overflow-wrap: anywhere;
}

.vr-quotation-price {
    color: #078c91;
    font-size: 19px;
    font-weight: 850;
    line-height: 1.35;
}

.vr-quotation-detail {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #e2e8f0;
    font-size: 10px;
}

.vr-quotation-detail span:first-child {
    color: #64748b;
    flex-shrink: 0;
}

.vr-quotation-detail span:last-child {
    color: #334155;
    text-align: right;
    font-weight: 750;
    overflow-wrap: anywhere;
}

.vr-quotation-pdf {
    display: block;
    margin-top: auto;
    padding: 11px 9px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    color: #334155;
    text-align: center;
    text-decoration: none;
    font-size: 11px;
    font-weight: 750;
}

.vr-quotation-pdf:hover {
    color: #1766d6;
    background: #eff6ff;
}

.vr-quotation-badge {
    display: block;
    padding: 8px;
    border-radius: 8px;
    text-align: center;
    font-size: 10px;
    font-weight: 800;
    line-height: 1.5;
}

.vr-proposed-badge {
    color: #047857;
    background: #d9f7e9;
}

.vr-ai-badge {
    color: #1766aa;
    background: #e2f2ff;
}

/*
|--------------------------------------------------------------------------
| Higher-Value Supplier Documents (Part 2B)
|--------------------------------------------------------------------------
| Document files remain private. These links use the existing authorized
| procurement.supporting-document.show route.
*/

.vr-documents-panel {
    padding: 11px;
    border: 1px solid #c9dcff;
    border-radius: 9px;
    background: #f5f9ff;
}

.vr-documents-heading {
    margin-bottom: 7px;
    color: #10284b;
    font-size: 10px;
    font-weight: 800;
}

.vr-documents-summary {
    margin-bottom: 9px;
    color: #475569;
    font-size: 10px;
    line-height: 1.5;
}

.vr-document-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 5px;
    padding: 7px 8px;
    border: 1px solid #dbe5f2;
    border-radius: 7px;
    background: #fff;
    font-size: 10px;
    line-height: 1.4;
}

.vr-document-label {
    min-width: 0;
    color: #334155;
    overflow-wrap: anywhere;
}

.vr-document-link {
    flex-shrink: 0;
    color: #1766c0;
    font-weight: 800;
    white-space: nowrap;
    text-decoration: none;
}

.vr-document-link:hover {
    text-decoration: underline;
}

.vr-document-missing {
    flex-shrink: 0;
    color: #b42318;
    font-weight: 800;
}

/*
|--------------------------------------------------------------------------
| AI Recommendation
|--------------------------------------------------------------------------
*/

.vr-ai-panel {
    padding: 17px;
    border: 1px solid #bbd9f5;
    border-radius: 12px;
    background: #f1f8ff;
}

.vr-ai-heading {
    color: #64748b;
    font-size: 11px;
    font-weight: 750;
}

.vr-ai-vendor {
    margin-top: 9px;
    color: #10284b;
    font-size: 14px;
    font-weight: 850;
    line-height: 1.5;
}

.vr-ai-price {
    margin-top: 4px;
    color: #1766c0;
    font-size: 15px;
    font-weight: 800;
}

.vr-ai-explanation {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #d0e3f7;
    color: #475569;
    font-size: 12px;
    line-height: 1.8;
    text-align: left;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.vr-info-notice {
    padding: 13px 14px;
    border-radius: 10px;
    background: #eef5ff;
    color: #475569;
    text-align: left;
    font-size: 11px;
    line-height: 1.75;
}

.vr-success-notice {
    background: #e6f8f2;
    color: #236956;
}

.vr-error-notice {
    margin-bottom: 20px;
    padding: 14px 16px;
    border-radius: 10px;
    background: #fef0f0;
    color: #b42318;
    font-size: 12px;
}

/*
|--------------------------------------------------------------------------
| Verifier Decision
|--------------------------------------------------------------------------
*/

.vr-decision-info {
    margin-bottom: 17px;
}

.vr-forward-button {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    min-height: 46px;
    padding: 12px 16px;
    background: #099b72;
    border: 1px solid #099b72;
    border-radius: 10px;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.2s ease;
}

.vr-forward-button:hover {
    background: #087f5c;
}

.vr-decision-divider {
    margin: 20px 0;
    height: 1px;
    background: var(--border, #e2e8f0);
}

.vr-return-heading {
    color: #10284b;
    font-size: 13px;
    font-weight: 800;
}

.vr-return-description {
    margin: 7px 0 12px;
    color: #64748b;
    font-size: 11px;
    line-height: 1.7;
    text-align: left;
}

.vr-return-label {
    display: block;
    color: #334155;
    font-size: 11px;
    font-weight: 750;
    margin-bottom: 8px;
}

.vr-return-textarea {
    display: block;
    width: 100%;
    min-height: 120px;
    padding: 13px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: 12px;
    line-height: 1.7;
    text-align: left;
    resize: vertical;
    box-sizing: border-box;
}

.vr-return-textarea:focus {
    outline: none;
    border-color: #d39c35;
    box-shadow: 0 0 0 3px rgba(211,156,53,0.12);
}

.vr-return-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 45px;
    margin-top: 13px;
    padding: 12px 16px;
    border: 1px solid #e5b766;
    border-radius: 10px;
    background: #fff4df;
    color: #955b0a;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.2s ease;
}

.vr-return-button:hover {
    background: #ffebc7;
}

.vr-mandatory {
    color: #dc2626;
}

/*
|--------------------------------------------------------------------------
| Responsive Layout
|--------------------------------------------------------------------------
*/

@media (max-width: 1200px) {
    .vr-quotation-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 1050px) {
    .vr-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 650px) {
    .vr-page-header {
        flex-direction: column;
        padding: 18px;
    }

    .vr-back-button {
        width: 100%;
    }

    .vr-information-grid,
    .vr-budget-grid,
    .vr-quotation-grid {
        grid-template-columns: 1fr;
    }

    .vr-information-full {
        grid-column: auto;
    }

    .vr-budget-amount {
        white-space: normal;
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

    $recommendedQuotation = null;

    if (
        $aiRecommendation
        && $aiRecommendation->api_status === 'Completed'
        && $aiRecommendation->recommended_quotation_id
    ) {
        $recommendedQuotation = $procurementRequest
            ->quotations
            ->firstWhere(
                'quotation_id',
                $aiRecommendation->recommended_quotation_id
            );
    }

    $proposedQuotation = $procurementRequest->proposedQuotation;

    $availableBudget = null;

    if ($budget) {
        $availableBudget =
            (float) $budget->allocated_amount
            - (float) $budget->used_amount
            - (float) $budget->reserved_amount;
    }

    /*
    |--------------------------------------------------------------------------
    | Display Real Vendor Names for Anonymous Gemini Labels
    |--------------------------------------------------------------------------
    |
    | The original AI recommendation remains unchanged.
    |
    */

    $vendorMap = [];

    $sortedQuotations = $procurementRequest
        ->quotations
        ->sortBy('quotation_id')
        ->values();

    foreach ($sortedQuotations as $index => $quotation) {

        $number = $index + 1;
        $letters = '';

        while ($number > 0) {
            $number--;

            $letters =
                chr(65 + ($number % 26)) . $letters;

            $number = intdiv($number, 26);
        }

        $anonymousName = 'Vendor ' . $letters;

        $vendorMap[$anonymousName] =
            $quotation->vendor?->company_name
            ?? $anonymousName;
    }

    $aiExplanation = $aiRecommendation?->justification_text;

    if ($aiExplanation) {

        $aiExplanation = preg_replace_callback(
            '/\bVendor [A-Z]+\b/',
            function ($matches) use ($vendorMap) {
                return $vendorMap[$matches[0]]
                    ?? $matches[0];
            },
            $aiExplanation
        );

        $aiExplanation = trim($aiExplanation);
    }
@endphp

{{-- ============================================================
     PAGE HEADER
============================================================ --}}

<header class="vr-page-header">

    <div>
        <h1 class="vr-page-title">
            Verify Procurement Request — {{ $requestNumber }}
        </h1>

        <p class="vr-page-subtitle">
            {{ $procurementRequest->request_title }}
        </p>

        <span class="vr-page-status">
            Pending Verification
        </span>
    </div>

    <a
        href="{{ route('verifier.approvals.index') }}"
        class="vr-back-button"
    >
        Back to Pending List
    </a>

</header>

@if($errors->any())
    <div class="vr-error-notice">
        {{ $errors->first() }}
    </div>
@endif

@php
    $verifierRoutingAmount = \App\Services\ProcurementValueClassifier::routingCents(
        $procurementRequest->estimated_amount,
        $proposedQuotation?->total_amount
    ) / 100;
    $verifierRoute = \App\Services\ProcurementValueClassifier::category(
        $procurementRequest->estimated_amount,
        $proposedQuotation?->total_amount
    );
@endphp
<div class="vr-card" style="padding:14px 18px;margin-bottom:18px;" role="note">
    <strong>System-determined procurement route:</strong>
    {{ $verifierRoute === 'higher' ? 'Above RM20,000 — higher-value' : 'Up to RM20,000 — delegated' }}
    (RM {{ number_format($verifierRoutingAmount, 2) }}).
    @if ($verifierRoute === 'higher')
        After KJ departmental RQ approval, Urus Setia Perolehan records the official JKSH B decision.
        Finance Officer Draft LO preparation is available only after an approved decision has been verified by Bendahari.
    @endif
</div>

{{-- ============================================================
     MAIN TWO-COLUMN LAYOUT
============================================================ --}}

<div class="vr-layout">

    {{-- ========================================================
         LEFT COLUMN
    ========================================================= --}}

    <div class="vr-column">

        {{-- REQUEST INFORMATION --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    Request Information
                </h2>

                <p class="vr-card-subtitle">
                    Procurement details submitted by PTJ staff.
                </p>
            </div>

            <div class="vr-card-body">

                <div class="vr-information-grid">

                    <div>
                        <span class="vr-label">Requester</span>
                        <span class="vr-value">
                            {{ $procurementRequest->user?->user_name ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="vr-label">Staff ID</span>
                        <span class="vr-value">
                            {{ $procurementRequest->user?->staff_id ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="vr-label">PTJ Department</span>
                        <span class="vr-value">
                            {{ $procurementRequest->ptjDepartment?->department_name ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <span class="vr-label">Date Created</span>
                        <span class="vr-value">
                            {{ $procurementRequest->created_at?->format('d M Y, h:i A') ?? '-' }}
                        </span>
                    </div>

                    <div class="vr-information-full">

                        <span class="vr-label">
                            Request Description
                        </span>

                        <div class="vr-text-box">{{ $procurementRequest->request_description }}</div>

                    </div>

                </div>

            </div>

        </section>

        {{-- REQUEST ITEMS --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    Request Items
                </h2>

                <p class="vr-card-subtitle">
                    Itemized procurement requirements.
                </p>
            </div>

            <div class="vr-table-scroll">

                <table class="vr-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($procurementRequest->items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ $item->item_name }}
                                </td>

                                <td>
                                    {{ $item->quantity }}
                                </td>

                                <td class="vr-number">
                                    RM {{ number_format(
                                        (float) $item->unit_price,
                                        2
                                    ) }}
                                </td>

                                <td class="vr-number">
                                    RM {{ number_format(
                                        (float) $item->total_price,
                                        2
                                    ) }}
                                </td>
                            </tr>
                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="vr-items-total">
                <span>Estimated Amount</span>

                <span>
                    RM {{ number_format(
                        (float) $procurementRequest->estimated_amount,
                        2
                    ) }}
                </span>
            </div>

        </section>

        {{-- DEPARTMENT BUDGET OVERVIEW --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    Department Budget Overview
                </h2>

                <p class="vr-card-subtitle">
                    {{ $procurementRequest->ptjDepartment?->department_name ?? 'PTJ Department' }}
                    · Financial Year {{ $budget?->budget_year ?? now()->year }}
                </p>
            </div>

            <div class="vr-card-body">

                @if($budget)

                    <div class="vr-budget-grid">

                        <div class="vr-budget-box">
                            <div class="vr-budget-label">
                                Allocated Budget
                            </div>

                            <div class="vr-budget-amount">
                                RM {{ number_format(
                                    (float) $budget->allocated_amount,
                                    2
                                ) }}
                            </div>
                        </div>

                        <div class="vr-budget-box">
                            <div class="vr-budget-label">
                                Used Budget
                            </div>

                            <div class="vr-budget-amount">
                                RM {{ number_format(
                                    (float) $budget->used_amount,
                                    2
                                ) }}
                            </div>
                        </div>

                        <div class="vr-budget-box reserved">
                            <div class="vr-budget-label">
                                Total Reserved Budget
                            </div>

                            <div class="vr-budget-amount">
                                RM {{ number_format(
                                    (float) $budget->reserved_amount,
                                    2
                                ) }}
                            </div>
                        </div>

                        <div class="vr-budget-box available">
                            <div class="vr-budget-label">
                                Available Budget
                            </div>

                            <div class="vr-budget-amount">
                                RM {{ number_format(
                                    max(0, $availableBudget),
                                    2
                                ) }}
                            </div>
                        </div>

                    </div>

                    <div class="vr-budget-note">
                         The budget currently reserved for this
                        procurement request is

                        <strong>
                            RM {{ number_format(
                                (float) $procurementRequest->budget_reservation_amount,
                                2
                            ) }}.
                        </strong>

                        This amount is already included in
                        the department's total reserved budget.

                        The Verifier can only view the budget,
                        not modify its allocation or balances.
                    </div>

                @else

                    <div class="vr-info-notice">
                        No budget record was found for the
                        current financial year.
                    </div>

                @endif

            </div>

        </section>

        {{-- PTJ PROPOSED VENDOR --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    PTJ Vendor Proposal
                </h2>

                <p class="vr-card-subtitle">
                    Vendor proposed and justified by PTJ staff.
                </p>
            </div>

            <div class="vr-card-body">

                <div>
                    <span class="vr-label">
                        Proposed Vendor
                    </span>

                    <span class="vr-value">
                        {{ $proposedQuotation?->vendor?->company_name ?? 'Not selected' }}
                    </span>
                </div>

                <div style="margin-top:16px;">

                    <span class="vr-label">
                        Proposed Quotation Amount
                    </span>

                    <span class="vr-value">

                        @if($proposedQuotation)
                            RM {{ number_format(
                                (float) $proposedQuotation->total_amount,
                                2
                            ) }}
                        @else
                            -
                        @endif

                    </span>

                </div>

                <div style="margin-top:17px;">

                    <span class="vr-label">
                        PTJ Selection Justification
                    </span>

                    <div class="vr-text-box">{{ $procurementRequest->selection_justification ?: 'No justification provided.' }}</div>

                </div>

            </div>

        </section>

        {{-- VERIFICATION DECISION --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    Verification Decision
                </h2>

                <p class="vr-card-subtitle">
                    Review the request and choose the appropriate action.
                </p>
            </div>

            <div class="vr-card-body">

                <div class="vr-info-notice vr-success-notice vr-decision-info">
                    Verify the procurement request details,
                    quotations and PTJ's proposed vendor.
                    For higher-value procurement, open and review each
                    supplier's SSM, MOF and bank-statement PDFs.
                    Return the request for correction if documents are missing
                    or unsuitable. Forwarding to KJ confirms verification,
                    not procurement approval. No additional budget will be reserved.
                </div>

                {{-- FORWARD TO KJ --}}

                <form
                    method="POST"
                    action="{{ route(
                        'verifier.approvals.forward',
                        $procurementRequest
                    ) }}"
                    onsubmit="return confirm(
                        'Verify this procurement request and forward it to KJ?'
                    );"
                >
                    @csrf

                    <button
                        type="submit"
                        class="vr-forward-button"
                    >
                        Verify &amp; Forward to KJ
                    </button>

                </form>

                <div class="vr-decision-divider"></div>

                {{-- RETURN FOR CORRECTION --}}

                <form
                    method="POST"
                    action="{{ route(
                        'verifier.approvals.return',
                        $procurementRequest
                    ) }}"
                    onsubmit="return confirm(
                        'Return this request to PTJ for correction? Its existing estimated budget reservation will be released.'
                    );"
                >
                    @csrf

                    <div class="vr-return-heading">
                        Return for Correction
                    </div>

                    <p class="vr-return-description">
                        If information is incorrect or documents are missing,
                        explain what PTJ needs to correct before resubmission.
                    </p>

                    <label
                        for="verifierReturnRemarks"
                        class="vr-return-label"
                    >
                        Correction Remarks
                        <span class="vr-mandatory">*</span>
                    </label>

                    <textarea
                        id="verifierReturnRemarks"
                        name="remarks"
                        class="vr-return-textarea"
                        placeholder="Example: Please update the request description and upload the correct quotation PDF before resubmitting."
                        minlength="10"
                        maxlength="2000"
                        required
                    >{{ old('remarks') }}</textarea>

                    @error('remarks')
                        <div
                            class="vr-error-notice"
                            style="margin-top:12px;"
                        >
                            {{ $message }}
                        </div>
                    @enderror

                    <button
                        type="submit"
                        class="vr-return-button"
                    >
                        Return for Correction
                    </button>

                </form>

            </div>

        </section>

    </div>

    {{-- ========================================================
         RIGHT COLUMN
    ========================================================= --}}

    <div class="vr-column">

        {{-- VENDOR QUOTATION COMPARISON --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    Vendor Quotation Comparison
                </h2>

                <p class="vr-card-subtitle">
                    Compare vendor quotations, quotation PDFs and any
                    supporting documents. The PTJ proposed vendor is highlighted.
                </p>
            </div>

            <div class="vr-card-body">

                <div class="vr-quotation-grid">

                    @forelse($procurementRequest->quotations as $quotation)

                        @php
                            $isProposed =
                                (int) $quotation->quotation_id
                                === (int) $procurementRequest->proposed_quotation_id;

                            $isAiRecommended =
                                $recommendedQuotation !== null
                                && (int) $quotation->quotation_id
                                    === (int) $recommendedQuotation->quotation_id;
                        @endphp

                        <div class="vr-quotation-card {{ $isProposed ? 'proposed' : '' }}">

                            <div class="vr-vendor-name">
                                {{ $quotation->vendor?->company_name ?? 'Vendor' }}
                            </div>

                            <div class="vr-quotation-reference">
                                Ref: {{ $quotation->quotation_reference_number ?? '-' }}
                            </div>

                            <div class="vr-quotation-price">
                                RM {{ number_format(
                                    (float) $quotation->total_amount,
                                    2
                                ) }}
                            </div>

                            <div>

                                <div class="vr-quotation-detail">
                                    <span>Quotation Date</span>

                                    <span>
                                        {{ $quotation->quotation_date
                                            ? \Illuminate\Support\Carbon::parse(
                                                $quotation->quotation_date
                                              )->format('d M Y')
                                            : '-' }}
                                    </span>
                                </div>

                                <div class="vr-quotation-detail">
                                    <span>Warranty</span>

                                    <span>
                                        {{ $quotation->warranty_period !== null
                                            ? $quotation->warranty_period . ' months'
                                            : '-' }}
                                    </span>
                                </div>

                                <div class="vr-quotation-detail">
                                    <span>Delivery</span>

                                    <span>
                                        {{ $quotation->delivery_lead_time !== null
                                            ? $quotation->delivery_lead_time . ' days'
                                            : '-' }}
                                    </span>
                                </div>

                                <div class="vr-quotation-detail">
                                    <span>Payment Terms</span>

                                    <span>
                                        {{ $quotation->payment_terms ?: '-' }}
                                    </span>
                                </div>

                            </div>

                            <a
                                href="{{ asset(
                                    'storage/' . $quotation->quotation_file_path
                                ) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="vr-quotation-pdf"
                            >
                                View Quotation PDF
                            </a>

                            {{-- Part 2B: Verifier reads each submitted supplier document.
                                 Lower-value requests without these uploads retain the old UI. --}}
                            @php
                                $supplierDocuments = [
                                    'ssm_certificate' => [
                                        'label' => 'SSM Registration Certificate',
                                        'path' => $quotation->ssm_certificate_path,
                                    ],
                                    'mof_certificate' => [
                                        'label' => 'MOF Registration Certificate',
                                        'path' => $quotation->mof_certificate_path,
                                    ],
                                    'bank_statement' => [
                                        'label' => 'Recent Bank Statement',
                                        'path' => $quotation->bank_statement_path,
                                    ],
                                ];
                                $uploadedDocumentCount = collect($supplierDocuments)
                                    ->filter(fn ($item) => filled($item['path']))
                                    ->count();
                            @endphp

                            @if ($verifierRoute === 'higher' || $uploadedDocumentCount > 0)
                                <div class="vr-documents-panel">
                                    <div class="vr-documents-heading">
                                        Supplier Supporting Documents
                                    </div>

                                    <div class="vr-documents-summary">
                                        {{ $uploadedDocumentCount }} of 3 PDFs uploaded.
                                        Open each available PDF to review its contents.
                                    </div>

                                    @foreach ($supplierDocuments as $documentType => $documentInfo)
                                        <div class="vr-document-row">
                                            <span class="vr-document-label">
                                                {{ $documentInfo['label'] }}
                                            </span>

                                            @if (filled($documentInfo['path']))
                                                <a
                                                    href="{{ route('procurement.supporting-document.show', [
                                                        'vendorQuotation' => $quotation->quotation_id,
                                                        'document' => $documentType,
                                                    ]) }}"
                                                    class="vr-document-link"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    aria-label="View {{ $documentInfo['label'] }} for {{ $quotation->vendor?->company_name ?? 'vendor' }}"
                                                >
                                                    View PDF
                                                </a>
                                            @else
                                                <span class="vr-document-missing">Missing</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($isProposed)
                                <span class="vr-quotation-badge vr-proposed-badge">
                                    PTJ Proposed Vendor
                                </span>
                            @endif

                            @if($isAiRecommended)
                                <span class="vr-quotation-badge vr-ai-badge">
                                    AI Recommended Best Value
                                </span>
                            @endif

                        </div>

                    @empty

                        <div class="vr-info-notice">
                            No vendor quotations were found.
                        </div>

                    @endforelse

                </div>

            </div>

        </section>

        {{-- AI EVALUATION --}}

        <section class="vr-card">

            <div class="vr-card-header">
                <h2 class="vr-card-title">
                    AI Quotation Evaluation
                </h2>

                <p class="vr-card-subtitle">
                    AI-assisted Best Value for Money recommendation.
                </p>
            </div>

            <div class="vr-card-body">

                @if(
                    $aiRecommendation?->api_status === 'Completed'
                    && $recommendedQuotation
                )

                    <div class="vr-ai-panel">

                        <div class="vr-ai-heading">
                            AI Recommended Best Value
                        </div>

                        <div class="vr-ai-vendor">
                            {{ $recommendedQuotation->vendor?->company_name ?? 'Vendor' }}
                        </div>

                        <div class="vr-ai-price">
                            RM {{ number_format(
                                (float) $recommendedQuotation->total_amount,
                                2
                            ) }}
                        </div>

                        <div class="vr-ai-explanation">{{ $aiExplanation ?: 'No explanation was provided.' }}</div>

                    </div>

                @else

                    <div class="vr-info-notice">
                        AI Evaluation Status:
                        <strong>
                            {{ $aiRecommendation?->api_status ?? 'Not Available' }}
                        </strong>

                        The Verifier can continue checking the
                        procurement request and quotations manually.
                    </div>

                @endif

                <div
                    class="vr-info-notice"
                    style="margin-top:14px;"
                >
                    AI recommendations are advisory only.

                    PTJ proposes the vendor, the Verifier checks
                    the request, and KJ retains procurement
                    approval authority.
                </div>

            </div>

        </section>

    </div>

</div>

@endsection
