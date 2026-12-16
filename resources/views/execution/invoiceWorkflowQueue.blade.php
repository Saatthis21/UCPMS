@extends('layouts.ucpms')
@section('title', 'Invoice and Voucher Workflow - UCPMS')
@section('page-style')
.workflow-card {background:#fff;border:1px solid var(--border);border-radius:16px;padding:24px;box-shadow:var(--shadow);margin-top:20px;}
.workflow-table {width:100%;border-collapse:collapse;text-align:left;font-size:13px;}
.workflow-table th,.workflow-table td {padding:14px 12px;border-bottom:1px solid #e4e9ef;vertical-align:middle;}
.workflow-table th {background:#f2f6fa;color:#506079;font-size:12px;}
.workflow-link {display:inline-block;background:var(--primary);color:white;text-decoration:none;border-radius:8px;padding:9px 13px;font-weight:700;}
.workflow-link:hover {background:var(--primary-dark);color:white;}
.workflow-search {display:flex;gap:8px;flex-wrap:wrap;margin:16px 0;}
.workflow-search input {border:1px solid #d9e2eb;border-radius:8px;padding:10px;min-width:220px;}
.workflow-search button {border:0;cursor:pointer;}
.workflow-status {background:#f0f5fa;border-radius:8px;padding:5px 9px;display:inline-block;font-weight:600;}
.workflow-status.pending {background:#fff7db;color:#926500;}
.workflow-status.returned {background:#fff0f0;color:#b42318;}
.workflow-status.verified {background:var(--success-soft);color:var(--success);}
.workflow-status.historical {background:#f0f5fa;color:#59677e;}
@endsection
@section('content')
@php
    $role = auth()->user()->role;
    $title = match($role) {
        'kj' => 'Invoice Verification',
        'finance_officer' => 'Payment Vouchers',
        default => 'Invoice Status',
    };
@endphp
<h1 style="font-size:28px;font-weight:800;margin:0 0 8px;">{{ $title }}</h1>
<p style="color:#68778a;margin:0;">{{ auth()->user()->ptjDepartment?->department_name }} · {{ $role === 'kj' ? 'Verify supplier invoices or return them for correction.' : ($role === 'finance_officer' ? 'Prepare vouchers for KJ-verified invoices.' : 'Check supplier invoice progress and correct returned invoices.') }}</p>
<div class="workflow-card">
    <form class="workflow-search" method="GET" action="{{ route($prefix . '.index') }}">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search title, LO or DO">
        <button class="workflow-link" type="submit">Search</button>
    </form>
    <div style="overflow-x:auto;">
        <table class="workflow-table">
            <thead>
                <tr>
                    <th>Request / Local Order</th>
                    @if ($role !== 'ptj')
                        <th>Supplier</th><th>Delivery Order</th>
                    @endif
                    <th>Amount (RM)</th><th>Invoice Status</th><th>Payment Progress</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($records as $record)
                @php
                    $lo = $record->localOrder;
                    $request = $lo->procurementRequest;
                    $status = $record->invoice_verification_status ?? ($record->payment_status === 'Paid' ? 'Historical' : 'Pending');
                    $voucherReady = $status === 'Verified' && !empty($record->voucher_details['confirmed_at']) && $record->voucher_file_path && ($record->voucher_details['generation_mode'] ?? null) === 'finance_direct';
                    $paymentProgress = match (true) {
                        $record->payment_status === 'Paid' => 'Paid',
                        $status === 'Returned' => 'Awaiting invoice correction',
                        $status !== 'Verified' => 'Awaiting invoice verification',
                        $voucherReady => 'Awaiting Bendahari payment',
                        default => 'Awaiting voucher preparation',
                    };
                @endphp
                <tr>
                    <td><strong>REQ-{{ str_pad($request->getKey(),4,'0',STR_PAD_LEFT) }}</strong><div>{{ $lo->lo_number }}</div><small>{{ $request->request_title }}</small></td>
                    @if ($role !== 'ptj')
                        <td>{{ $lo->selectedQuotation?->vendor?->company_name ?? '—' }}</td>
                        <td>{{ $record->do_number }}</td>
                    @endif
                    <td>{{ number_format($lo->total_amount,2) }}</td>
                    <td><span class="workflow-status {{ strtolower($status) }}">{{ match ($status) { 'Pending' => 'Pending KJ Verification', 'Returned' => 'Correction Required', 'Historical' => 'Historical', default => $status } }}</span></td>
                    <td>{{ $paymentProgress }}</td>
                    <td><a class="workflow-link" href="{{ route($prefix . '.show', $record) }}">{{ $role === 'ptj' && $status === 'Returned' && $record->payment_status !== 'Paid' ? 'Correct Invoice' : 'View Details' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $role === 'ptj' ? 5 : 7 }}" style="text-align:center;padding:24px;">No records available for your department.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $records->links() }}</div>
</div>
@endsection
