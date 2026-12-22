@extends('layouts.ucpms')

@section('page-style')
/* FINANCE LO QUEUE STYLES */

.page-container > .py-4 {
    padding: 16px 0 44px;
}

.page-container > .py-4 > h2 {
    font-size: 30px;
    font-weight: 800;
    color: var(--navy);
    margin-bottom: 8px;
}

.page-container > .py-4 > p {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 26px;
}

.page-container .card {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: var(--shadow);
    margin-bottom: 24px;
    overflow: hidden;
}

.page-container .card-body {
    padding: 25px;
}

.page-container .card h2 {
    font-size: 32px;
    color: var(--primary);
    margin: 10px 0;
}

.page-container .card h5 {
    font-size: 17px;
    color: var(--navy);
}

.page-container .text-secondary {
    color: var(--muted);
}

.page-container .text-success {
    color: var(--primary);
}

.page-container .small {
    font-size: 12px;
}

.page-container .fw-bold {
    font-weight: 700;
}

.page-container .mb-0 {
    margin-bottom: 0;
}

.page-container .mb-1 {
    margin-bottom: 6px;
}

.page-container .mb-2 {
    margin-bottom: 10px;
}

.page-container .mb-4 {
    margin-bottom: 22px;
}

.page-container .d-flex {
    display: flex;
}

.page-container .justify-content-between {
    justify-content: space-between;
}

.page-container .align-items-center {
    align-items: center;
}

.page-container .flex-wrap {
    flex-wrap: wrap;
}

.page-container .gap-2 {
    gap: 8px;
}

.page-container .gap-3 {
    gap: 14px;
}

.page-container .form-control {
    border: 1px solid #dce4ef;
    border-radius: 9px;
    background: #fff;
    padding: 11px 14px;
    min-width: 200px;
    outline: none;
}

.page-container .form-control:focus {
    border-color: var(--primary);
}

.page-container .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 15px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    white-space: nowrap;
    text-decoration: none;
}

.page-container .btn-success {
    background: var(--primary);
    color: #fff;
}

.page-container .btn-success:hover {
    background: var(--primary-dark);
    color: #fff;
}

.page-container .btn-sm {
    padding: 9px 13px;
}

.page-container .table-responsive {
    overflow-x: auto;
    margin: 12px 0 20px;
}

.page-container .table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
    font-size: 13px;
}

.page-container .table th {
    text-align: left;
    background: #f5f8fc;
    color: #5b6b83;
    padding: 15px 12px;
    font-weight: 700;
}

.page-container .table td {
    padding: 16px 12px;
    border-top: 1px solid #e8edf5;
    vertical-align: middle;
    color: var(--text);
}

.page-container .table tbody tr:hover {
    background: #f7fafc;
}

.page-container .table td:nth-child(2) {
    min-width: 170px;
}

.page-container .text-center {
    text-align: center;
}

.page-container .py-5 {
    padding-top: 35px;
    padding-bottom: 35px;
}

.page-container .alert {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.page-container .alert-success {
    background: #e7f8f1;
    color: #11694b;
}

.lo-pagination .pagination {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    list-style: none;
    padding: 0;
    margin: 0;
}

.lo-pagination .page-link {
    display: inline-block;
    padding: 8px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fff;
    color: var(--primary);
    font-size: 13px;
    text-decoration: none;
}

.lo-pagination .page-item.active .page-link {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
}

.lo-pagination .page-item.disabled .page-link {
    color: var(--muted);
    opacity: 0.5;
    pointer-events: none;
}

.lo-pagination .page-item:not(.disabled):not(.active) .page-link:hover {
    background: var(--primary-soft);
}

@media (max-width: 760px) {
    .page-container > .py-4 > h2 {
        font-size: 24px;
    }

    .page-container .card-body {
        padding: 18px;
    }
}
@endsection

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h2 class="fw-bold">Local Order Management</h2>
        <p class="text-secondary">
            Module 5 — Manage Order Execution.
            Prepare Draft LOs for KJ-approved lower-value and verified JKSH B higher-value requests.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="text-secondary small mb-2">
                Requests Awaiting LO Preparation
            </div>

            <h2 class="fw-bold text-success mb-1">
                {{ $pendingCount }}
            </h2>

            <small class="text-secondary">
                Eligible requests across both Direct Purchase approval branches
            </small>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('finance.lo.index', ['tab' => 'pending']) }}"
           class="btn {{ $tab === 'pending' ? 'btn-success' : 'btn-outline-success' }}">Pending Preparation ({{ $pendingCount }})</a>
        <a href="{{ route('finance.lo.index', ['tab' => 'prepared']) }}"
           class="btn {{ $tab === 'prepared' ? 'btn-success' : 'btn-outline-success' }}">Prepared Local Orders ({{ $preparedCount }})</a>
    </div>

    @if($tab === 'prepared')
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <h5 class="fw-bold mb-0">Prepared Local Orders</h5>
                <form method="GET" action="{{ route('finance.lo.index') }}" class="d-flex gap-2">
                    <input type="hidden" name="tab" value="prepared">
                    <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Search LO or request">
                    <button type="submit" class="btn btn-success">Search</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>LO Number</th><th>Request</th><th>Department</th><th>Vendor</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($preparedOrders as $lo)
                        <tr>
                            <td class="fw-bold">{{ $lo->lo_number }}</td>
                            <td>{{ $lo->procurementRequest?->request_title }}</td>
                            <td>{{ $lo->procurementRequest?->ptjDepartment?->department_name }}</td>
                            <td>{{ $lo->procurementRequest?->selectedQuotation?->vendor?->company_name }}</td>
                            <td>RM {{ number_format((float) $lo->total_amount, 2) }}</td>
                            <td>
                                @if($lo->lo_status === 'Draft')
                                    <span class="badge bg-warning text-dark">Pending {{ $lo->procurementRequest?->request_status === 'Approved_JKSH' ? 'Bendahari' : 'KJ' }} Approval</span>
                                @else
                                    <span class="badge bg-success">{{ $lo->lo_status === 'Generated' ? 'Authorized' : $lo->lo_status }}</span>
                                @endif
                            </td>
                            <td><a class="btn btn-outline-success btn-sm" href="{{ route('finance.lo.pdf', $lo) }}" target="_blank" rel="noopener">{{ $lo->lo_status === 'Draft' ? 'View Draft' : 'View LO' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">No prepared Local Orders found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="lo-pagination">
                {{ $preparedOrders->withQueryString()->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
    @else
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-3 mb-4">

                <h5 class="fw-bold mb-0">
                    Approved Procurement Requests
                </h5>

                <form method="GET"
                      action="{{ route('finance.lo.index') }}"
                      class="d-flex gap-2">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Search request">

                    <button type="submit"
                            class="btn btn-success">
                        Search
                    </button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Request ID</th>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Approved Vendor</th>
                            <th>Amount</th>
                            <th>Approval Path</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pendingRequests as $item)
                            <tr>
                                <td class="fw-bold">
                                    REQ-{{ str_pad(
                                        $item->procurement_request_id,
                                        4,
                                        '0',
                                        STR_PAD_LEFT
                                    ) }}
                                </td>

                                <td>{{ $item->request_title }}</td>

                                <td>
                                    {{ $item->ptjDepartment?->department_name }}
                                </td>

                                <td>
                                    {{ $item->selectedQuotation?->vendor?->company_name }}
                                </td>

                                <td class="fw-bold">
                                    RM {{ number_format(
                                        (float) $item->approved_amount,
                                        2
                                    ) }}
                                </td>

                                <td>
                                    @if($item->request_status === 'Approved_JKSH')
                                        <span style="font-weight:700;color:#18754d;">Verified JKSH B → Bendahari LO approval</span>
                                    @else
                                        <span style="font-weight:700;color:#315bb5;">KJ LO approval (≤ RM20,000)</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('finance.lo.draft', $item) }}"
                                       class="btn btn-success btn-sm">
                                        Prepare LO
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    class="text-center text-secondary py-5">
                                    No requests are awaiting
                                    Local Order preparation.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="lo-pagination">
                {{ $pendingRequests->withQueryString()->links('pagination::bootstrap-4') }}
            </div>

        </div>
    </div>
    @endif
</div>
@endsection
