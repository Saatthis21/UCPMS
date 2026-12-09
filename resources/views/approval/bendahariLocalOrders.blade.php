@extends('layouts.ucpms')
@section('title', 'Higher-Value Local Order Approval - UCPMS')
@section('page-style')
.hv-wrap { padding:24px 0 40px; }
.hv-title { font-size:28px; font-weight:800; color:var(--navy); margin-bottom:6px; }
.hv-subtitle { color:var(--muted); font-size:13px; margin-bottom:25px; }
.hv-card { background:#fff; border:1px solid var(--border); border-radius:15px; padding:22px; box-shadow:var(--shadow); margin-bottom:18px; }
.hv-tag { display:inline-block; padding:5px 10px; border-radius:8px; background:#eaf7f0; color:#166747; font-size:11px; font-weight:700; }
.hv-table-wrap { overflow-x:auto; }
.hv-table { width:100%; border-collapse:collapse; min-width:800px; font-size:13px; }
.hv-table th { text-align:left; padding:12px; background:#f4f7fb; color:#5f6c80; }
.hv-table td { padding:13px 12px; border-top:1px solid #e7edf5; color:var(--text); }
.hv-btn { display:inline-block; background:var(--primary); border-radius:9px; padding:10px 14px; color:white!important; font-size:12px; font-weight:700; }
.hv-btn:hover { filter:brightness(.93); }
@endsection
@section('content')
<div class="hv-wrap">
    <h1 class="hv-title">Higher-Value Local Order Approval</h1>
    <p class="hv-subtitle">
        Bendahari authorizes Draft LOs for verified JKSH B requests classified on the higher-value path (above RM20,000 and up to RM50,000 based on procurement routing value).
        This decision is separate from JKSH B verification.
    </p>
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    <div class="hv-card">
        <div style="font-size:12px;color:var(--muted);">Awaiting separate LO authorization</div>
        <div style="font-size:27px;font-weight:800;color:var(--navy);">{{ $pendingLocalOrders->total() }}</div>
        <span class="hv-tag">Only verified, approved JKSH B requests</span>
    </div>
    <div class="hv-card">
        <h2 style="font-size:17px;font-weight:750;color:var(--navy);margin-bottom:16px;">Pending Draft LOs</h2>
        <div class="hv-table-wrap">
            <table class="hv-table">
                <thead><tr><th>LO / Request</th><th>PTJ</th><th>Vendor</th><th>Approved Amount</th><th>JKSH B Record</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($pendingLocalOrders as $lo)
                        <tr>
                            <td><strong>{{ $lo->lo_number }}</strong><div style="color:var(--muted);">REQ-{{ str_pad($lo->procurement_request_id, 4, '0', STR_PAD_LEFT) }}</div></td>
                            <td>{{ $lo->procurementRequest?->ptjDepartment?->department_name ?? '-' }}</td>
                            <td>{{ $lo->selectedQuotation?->vendor?->company_name ?? '-' }}</td>
                            <td><strong>RM {{ number_format((float) $lo->total_amount, 2) }}</strong></td>
                            <td>{{ $lo->procurementRequest?->jkshBDecision?->decision_reference ?? '-' }}<div class="hv-tag">Verified</div></td>
                            <td><a class="hv-btn" href="{{ route('bendahari.lo.show', $lo) }}">Review LO</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:35px;color:var(--muted);">No higher-value Draft LOs are awaiting approval.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $pendingLocalOrders->links() }}
    </div>
</div>
@endsection
