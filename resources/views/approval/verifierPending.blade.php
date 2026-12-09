@extends('layouts.ucpms')

@section('title', 'Pending Verification - UCPMS')

@section('page-style')
<style>
    .verification-page-header {
        margin-bottom: 24px;
    }

    .verification-page-title {
        margin: 0 0 7px;
        font-size: 24px;
        font-weight: 800;
        color: var(--navy);
    }

    .verification-page-description {
        font-size: 12px;
        color: var(--muted);
        line-height: 1.7;
    }

    .verification-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: var(--shadow);
        overflow: hidden;
        margin-bottom: 20px;
    }

    .verification-summary {
        padding: 20px 24px;
    }

    .verification-summary-label {
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
    }

    .verification-summary-number {
        margin-top: 5px;
        font-size: 27px;
        font-weight: 800;
        color: var(--navy);
    }

    .verification-card-header {
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    .verification-card-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--navy);
    }

    .verification-search {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .verification-search input {
        min-width: 220px;
        min-height: 40px;
        padding: 10px 12px;
        border: 1px solid var(--border);
        border-radius: 9px;
        font-size: 12px;
        background: #fff;
    }

    .verification-search button,
    .verification-clear {
        min-height: 40px;
        padding: 10px 15px;
        border: none;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 750;
        cursor: pointer;
        text-decoration: none;
    }

    .verification-search button {
        background: var(--primary);
        color: white;
    }

    .verification-clear {
        background: #eef2f7;
        color: #475569;
    }

    .verification-table-wrapper {
        overflow-x: auto;
    }

    .verification-table {
        width: 100%;
        min-width: 820px;
        border-collapse: collapse;
    }

    .verification-table th {
        padding: 14px;
        text-align: left;
        background: #f8fafc;
        border-bottom: 1px solid var(--border);
        color: var(--muted);
        font-size: 11px;
        font-weight: 800;
    }

    .verification-table td {
        padding: 15px 14px;
        border-bottom: 1px solid #edf1f6;
        color: var(--text);
        font-size: 12px;
        vertical-align: middle;
    }

    .verification-table tbody tr:last-child td {
        border-bottom: none;
    }

    .verification-request-id {
        color: var(--primary);
        font-weight: 800;
    }

    .verification-request-title {
        color: var(--navy);
        font-weight: 750;
    }

    .verification-badge {
        padding: 7px 10px;
        display: inline-block;
        background: var(--warning-soft);
        color: #986300;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }

    .verification-review-button {
        display: inline-block;
        padding: 10px 13px;
        background: var(--primary);
        color: white;
        border-radius: 9px;
        text-decoration: none;
        font-size: 11px;
        font-weight: 750;
        white-space: nowrap;
    }

    .verification-review-button:hover {
        filter: brightness(.94);
        color: white;
    }

    .verification-empty {
        padding: 35px 20px;
        text-align: center;
        color: var(--muted);
        font-size: 13px;
    }

    .verification-pagination {
        padding: 15px 20px;
        border-top: 1px solid var(--border);
    }

    .verification-success {
        padding: 14px 16px;
        margin-bottom: 20px;
        background: var(--success-soft);
        color: var(--success);
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
    }

    @media(max-width: 700px) {
        .verification-search,
        .verification-search input {
            width: 100%;
        }
    }
</style>
@endsection

@section('content')

<section class="verification-page-header">

    <h1 class="verification-page-title">
        Pending Request Verification
    </h1>

    <div class="verification-page-description">
        Module 4 — Manage Approval

        <br>

        Review procurement requests submitted by PTJ staff
        before forwarding them to Ketua Jabatan.
    </div>

</section>

@if(session('success'))
    <div class="verification-success">
        {{ session('success') }}
    </div>
@endif

<section class="verification-card verification-summary">

    <div class="verification-summary-label">
        Requests Awaiting Verification
    </div>

    <div class="verification-summary-number">
        {{ $pendingCount }}
    </div>

</section>

<section class="verification-card">

    <div class="verification-card-header">

        <div class="verification-card-title">
            Pending Verification Queue
        </div>

        <form
            method="GET"
            action="{{ route('verifier.approvals.index') }}"
            class="verification-search"
        >
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search request ID, title or staff"
            >

            <button type="submit">
                Search
            </button>

            @if($search !== '')
                <a
                    href="{{ route('verifier.approvals.index') }}"
                    class="verification-clear"
                >
                    Clear
                </a>
            @endif
        </form>

    </div>

    <div class="verification-table-wrapper">

        <table class="verification-table">

            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Request Title</th>
                    <th>Requester</th>
                    <th>Estimated Amount</th>
                    <th>Proposed Vendor</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                @forelse($pendingRequests as $procurementRequest)

                    <tr>

                        <td>
                            <span class="verification-request-id">
                                REQ-{{ str_pad(
                                    $procurementRequest->procurement_request_id,
                                    4,
                                    '0',
                                    STR_PAD_LEFT
                                ) }}
                            </span>
                        </td>

                        <td>
                            <span class="verification-request-title">
                                {{ $procurementRequest->request_title }}
                            </span>
                        </td>

                        <td>
                            {{ $procurementRequest->user?->user_name ?? '-' }}
                        </td>

                        <td>
                            RM {{ number_format(
                                (float) $procurementRequest->estimated_amount,
                                2
                            ) }}
                        </td>

                        <td>
                            {{ $procurementRequest->proposedQuotation?->vendor?->company_name ?? '-' }}
                        </td>

                        <td>
                            <span class="verification-badge">
                                Pending Verification
                            </span>
                        </td>

                        <td>
                            <a
                                href="{{ route(
                                    'verifier.approvals.show',
                                    $procurementRequest
                                ) }}"
                                class="verification-review-button"
                            >
                                Review Request
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7">
                            <div class="verification-empty">
                                No procurement requests are currently
                                awaiting verification.
                            </div>
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($pendingRequests->hasPages())
        <div class="verification-pagination">
            {{ $pendingRequests->links() }}
        </div>
    @endif

</section>

@endsection
