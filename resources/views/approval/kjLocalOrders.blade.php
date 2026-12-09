
@extends('layouts.ucpms')

@section('title', 'Pending Local Order Approvals - UCPMS')

@section('page-style')

    /* ==========================================
       KJ LOCAL ORDER APPROVAL PAGE
    ========================================== */

    .kjlo-page {
        width: 100%;
        padding-bottom: 40px;
    }

    .kjlo-header {
        margin-bottom: 26px;
    }

    .kjlo-breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 12px;
        color: var(--muted);
        font-size: 12px;
    }

    .kjlo-breadcrumb a {
        color: var(--primary);
        font-weight: 600;
    }

    .kjlo-title {
        color: var(--navy);
        font-size: 29px;
        font-weight: 800;
        letter-spacing: -0.5px;
        line-height: 1.3;
    }

    .kjlo-description {
        margin-top: 7px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.6;
    }

    /* ==========================================
       SUCCESS AND ERROR MESSAGES
    ========================================== */

    .kjlo-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 15px 18px;
        margin-bottom: 22px;
        border-radius: 11px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.5;
    }

    .kjlo-alert-success {
        background: var(--success-soft);
        color: #08764f;
    }

    .kjlo-alert-danger {
        background: var(--danger-soft);
        color: #b42335;
    }

    .kjlo-alert-info {
        background: var(--primary-soft);
        color: var(--primary);
    }

    /* ==========================================
       SUMMARY CARD
    ========================================== */

    .kjlo-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;

        padding: 22px 25px;
        margin-bottom: 22px;

        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: var(--shadow);
    }

    .kjlo-summary-label {
        color: var(--muted);
        font-size: 12px;
        font-weight: 500;
    }

    .kjlo-summary-number {
        margin-top: 8px;
        color: var(--primary);
        font-size: 31px;
        font-weight: 800;
    }

    .kjlo-summary-note {
        margin-top: 5px;
        color: var(--muted);
        font-size: 11px;
    }

    .kjlo-summary-icon {
        width: 52px;
        height: 52px;

        display: flex;
        align-items: center;
        justify-content: center;

        background: var(--primary-soft);
        border-radius: 14px;
        color: var(--primary);
        flex-shrink: 0;
    }

    .kjlo-summary-icon svg {
        width: 27px;
        height: 27px;
    }

    /* ==========================================
       APPROVAL TABLE PANEL
    ========================================== */

    .kjlo-panel {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 17px;
        box-shadow: var(--shadow);
        overflow: hidden;
    }

    .kjlo-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;

        padding: 23px 24px;
        border-bottom: 1px solid var(--border);
    }

    .kjlo-panel-title {
        color: var(--navy);
        font-size: 16px;
        font-weight: 800;
    }

    .kjlo-panel-subtitle {
        margin-top: 5px;
        color: var(--muted);
        font-size: 11px;
    }

    .kjlo-count {
        padding: 7px 12px;
        border-radius: 999px;
        background: var(--primary-soft);
        color: var(--primary);
        font-size: 11px;
        font-weight: 750;
        white-space: nowrap;
    }

    /* ==========================================
       TABLE
    ========================================== */

    .kjlo-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .kjlo-table {
        width: 100%;
        min-width: 940px;
        border-collapse: collapse;
    }

    .kjlo-table thead {
        background: #f8fafc;
    }

    .kjlo-table th {
        padding: 15px 17px;
        color: #59677e;
        font-size: 11px;
        font-weight: 750;
        text-align: left;
        white-space: nowrap;
        border-bottom: 1px solid var(--border);
    }

    .kjlo-table td {
        padding: 17px;
        font-size: 12px;
        color: var(--text);
        vertical-align: middle;
        border-bottom: 1px solid #edf1f6;
    }

    .kjlo-table tbody tr:last-child td {
        border-bottom: none;
    }

    .kjlo-table tbody tr:hover {
        background: #fcfdff;
    }

    .kjlo-lo-number {
        color: var(--primary);
        font-weight: 800;
        white-space: nowrap;
    }

    .kjlo-request-number {
        color: var(--navy);
        font-weight: 750;
    }

    .kjlo-request-title {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .kjlo-vendor {
        max-width: 220px;
        color: var(--navy);
        font-weight: 650;
        line-height: 1.5;
    }

    .kjlo-amount {
        color: var(--navy);
        font-weight: 800;
        white-space: nowrap;
    }

    /* ==========================================
       STATUS
    ========================================== */

    .kjlo-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;

        padding: 8px 11px;
        border-radius: 999px;

        background: #fff4df;
        color: #ab6900;

        font-size: 10px;
        font-weight: 750;
        white-space: nowrap;
    }

    .kjlo-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #f0a320;
    }

    /* ==========================================
       ACTION BUTTONS
    ========================================== */

    .kjlo-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .kjlo-actions form {
        margin: 0;
    }

    .kjlo-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 7px;

        min-height: 38px;
        padding: 0 12px;

        border-radius: 9px;
        font-size: 11px;
        font-weight: 750;
        white-space: nowrap;

        text-decoration: none;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .kjlo-btn svg {
        width: 15px;
        height: 15px;
    }

    .kjlo-btn-review {
        background: #ffffff;
        border: 1px solid #dfe6ef;
        color: var(--primary);
    }

    .kjlo-btn-review:hover {
        background: var(--primary-soft);
        border-color: var(--primary);
    }

    .kjlo-btn-approve {
        border: 1px solid var(--primary);
        background: var(--primary);
        color: #ffffff;
    }

    .kjlo-btn-approve:hover {
        background: var(--primary-dark);
        border-color: var(--primary-dark);
    }

    /* ==========================================
       EMPTY STATE
    ========================================== */

    .kjlo-empty {
        padding: 55px 20px;
        text-align: center;
    }

    .kjlo-empty-icon {
        width: 64px;
        height: 64px;

        margin: 0 auto 15px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 18px;
        background: var(--success-soft);
        color: var(--success);
    }

    .kjlo-empty-icon svg {
        width: 31px;
        height: 31px;
    }

    .kjlo-empty-title {
        color: var(--navy);
        font-size: 15px;
        font-weight: 800;
    }

    .kjlo-empty-text {
        margin-top: 7px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .kjlo-pagination {
        padding: 16px 24px;
        border-top: 1px solid var(--border);
    }

    .kjlo-pagination svg {
        max-width: 20px;
    }

    @media (max-width: 768px) {
        .kjlo-title {
            font-size: 24px;
        }

        .kjlo-summary {
            padding: 20px;
        }

        .kjlo-panel-header {
            padding: 18px;
            align-items: flex-start;
            flex-direction: column;
        }
    }

@endsection


@section('content')

@php
    $pendingCount = method_exists(
        $pendingLocalOrders,
        'total'
    )
        ? $pendingLocalOrders->total()
        : $pendingLocalOrders->count();
@endphp

<div class="kjlo-page">

    {{-- PAGE HEADER --}}
    <div class="kjlo-header">

        <div class="kjlo-breadcrumb">
            <a href="{{ route('kj.dashboard') }}">
                Dashboard
            </a>
            <span>›</span>
            <span>Pending LO Approvals</span>
        </div>

        <h1 class="kjlo-title">
            Pending Local Order Approvals
        </h1>

        <p class="kjlo-description">
            Review and approve Local Orders prepared by
            authorized Financial Officers.
            This approval is separate from Procurement
            Request approval.
        </p>

    </div>


    {{-- FEEDBACK MESSAGES --}}
    @if (session('success'))
        <div class="kjlo-alert kjlo-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="kjlo-alert kjlo-alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if (session('info'))
        <div class="kjlo-alert kjlo-alert-info">
            {{ session('info') }}
        </div>
    @endif


    {{-- PENDING SUMMARY --}}
    <div class="kjlo-summary">

        <div>
            <div class="kjlo-summary-label">
                Local Orders Awaiting My Approval
            </div>

            <div class="kjlo-summary-number">
                {{ $pendingCount }}
            </div>

            <div class="kjlo-summary-note">
                Finance-prepared Local Orders
                pending KJ review
            </div>
        </div>

        <div class="kjlo-summary-icon">
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M8 3H16L20 7V21H4V3H8Z"/>
                <path d="M16 3V8H20"/>
                <path d="M8 12H16"/>
                <path d="M8 16H13"/>
            </svg>
        </div>

    </div>


    {{-- APPROVAL LIST --}}
    <div class="kjlo-panel">

        <div class="kjlo-panel-header">

            <div>
                <h2 class="kjlo-panel-title">
                    Local Orders Pending Review
                </h2>

                <p class="kjlo-panel-subtitle">
                    Review the LO PDF before
                    recording an approval decision.
                </p>
            </div>

            <span class="kjlo-count">
                {{ $pendingCount }}
                Pending
            </span>

        </div>


        @if ($pendingCount > 0)

            <div class="kjlo-table-wrapper">

                <table class="kjlo-table">

                    <thead>
                        <tr>
                            <th>LO Number</th>
                            <th>Procurement Request</th>
                            <th>Approved Vendor</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($pendingLocalOrders as $lo)

                            <tr>

                                {{-- LO NUMBER --}}
                                <td>
                                    <span class="kjlo-lo-number">
                                        {{ $lo->lo_number }}
                                    </span>
                                </td>


                                {{-- REQUEST --}}
                                <td>

                                    <span class="kjlo-request-number">
                                        REQ-{{
                                            str_pad(
                                                $lo->procurementRequest
                                                    ?->procurement_request_id ?? 0,
                                                4,
                                                '0',
                                                STR_PAD_LEFT
                                            )
                                        }}
                                    </span>

                                    <span class="kjlo-request-title">
                                        {{
                                            $lo->procurementRequest
                                                ?->request_title ?? '-'
                                        }}
                                    </span>

                                </td>


                                {{-- VENDOR --}}
                                <td>
                                    <div class="kjlo-vendor">
                                        {{
                                            $lo->selectedQuotation
                                                ?->vendor
                                                ?->company_name ?? '-'
                                        }}
                                    </div>
                                </td>


                                {{-- TOTAL --}}
                                <td>
                                    <span class="kjlo-amount">
                                        RM {{
                                            number_format(
                                                (float) $lo->total_amount,
                                                2
                                            )
                                        }}
                                    </span>
                                </td>


                                {{-- STATUS --}}
                                <td>
                                    <span class="kjlo-status">
                                        <span class="kjlo-status-dot"></span>
                                        Pending KJ LO Approval
                                    </span>
                                </td>


                                {{-- ACTIONS --}}
                                <td>

                                    <div class="kjlo-actions">

                                        <a
                                            href="{{ route('kj.lo.pdf', $lo) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="kjlo-btn kjlo-btn-review"
                                        >
                                            <svg viewBox="0 0 24 24"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="1.8"
                                                 stroke-linecap="round"
                                                 stroke-linejoin="round">
                                                <path d="M2 12C5 7 8 5 12 5S19 7 22 12C19 17 16 19 12 19S5 17 2 12Z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>

                                            Review LO PDF
                                        </a>


                                        <a href="{{ route('kj.lo.show', $lo) }}" class="kjlo-btn kjlo-btn-approve">
                                            Review &amp; Sign
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @if (
                method_exists($pendingLocalOrders, 'hasPages')
                && $pendingLocalOrders->hasPages()
            )
                <div class="kjlo-pagination">
                    {{ $pendingLocalOrders->links() }}
                </div>
            @endif

        @else

            {{-- NO PENDING LOs --}}
            <div class="kjlo-empty">

                <div class="kjlo-empty-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M8 12L11 15L16 9"/>
                    </svg>

                </div>

                <div class="kjlo-empty-title">
                    All Local Orders Reviewed
                </div>

                <div class="kjlo-empty-text">
                    No Local Orders are currently
                    waiting for your approval.
                    New Finance-prepared Local Orders
                    will appear here.
                </div>

            </div>

        @endif

    </div>

</div>

@endsection
