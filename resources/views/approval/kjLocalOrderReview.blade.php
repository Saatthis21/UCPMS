@extends('layouts.ucpms')
@section('title', 'Review Local Order - UCPMS')
@section('page-style')
.hv-review { padding:25px 0 40px; }
.hv-review h1 { font-size:28px; font-weight:800; color:var(--navy); margin:10px 0 6px; }
.hv-review p { font-size:13px; color:var(--muted); line-height:1.6; }
.hv-panel { padding:22px; border:1px solid var(--border); border-radius:14px; background:white; box-shadow:var(--shadow); margin:20px 0; }
.hv-details { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.hv-field { padding:12px; border-radius:9px; background:#f5f8fc; }
.hv-field .k { display:block; color:#63748a; font-size:11px; margin-bottom:4px; }
.hv-field .v { display:block; color:var(--navy); font-size:14px; font-weight:700; word-break:break-word; }
.hv-action { display:inline-block; padding:12px 18px; border-radius:9px; background:var(--primary); color:#fff!important; font-weight:700; font-size:13px; border:0; cursor:pointer; }
.hv-back { color:var(--primary); font-size:13px; font-weight:700; }
.hv-warning { padding:14px; background:#fff7e5; border:1px solid #e7c679; color:#654a10; border-radius:10px; font-size:12px; margin:15px 0; }
@media(max-width:700px){.hv-details{grid-template-columns:1fr;}}
@endsection
@section('content')
<div class="hv-review">
    <a class="hv-back" href="{{ route('kj.lo.index') }}">← Pending LO approvals</a>
    <h1>Review {{ $localOrder->lo_number }}</h1>
    <p>Review the finance-prepared order before authorizing it. This is separate from procurement request approval.</p>
    <div class="hv-panel">
        <h2 style="font-size:18px;color:var(--navy);font-weight:750;margin-bottom:17px;">Procurement and Local Order</h2>
        <div class="hv-details">
            <div class="hv-field"><span class="k">Request</span><span class="v">REQ-{{ str_pad($procurement->procurement_request_id, 4, '0', STR_PAD_LEFT) }} — {{ $procurement->request_title }}</span></div>
            <div class="hv-field"><span class="k">Department</span><span class="v">{{ $procurement->ptjDepartment?->department_name }}</span></div>
            <div class="hv-field"><span class="k">Selected vendor</span><span class="v">{{ $localOrder->selectedQuotation?->vendor?->company_name }}</span></div>
            <div class="hv-field"><span class="k">Approved quotation reference</span><span class="v">{{ $localOrder->selectedQuotation?->quotation_reference_number }}</span></div>
            <div class="hv-field"><span class="k">Prepared by</span><span class="v">{{ $reviewDetails['prepared_by_name'] ?? 'Not recorded' }}</span></div>
            <div class="hv-field"><span class="k">Draft LO total</span><span class="v">RM {{ number_format((float) $localOrder->total_amount, 2) }}</span></div>
            <div class="hv-field"><span class="k">Required delivery date</span><span class="v">{{ $localOrder->required_delivery_date?->format('d M Y') ?? 'Not recorded' }}</span></div>
            <div class="hv-field"><span class="k">LO status</span><span class="v">Draft — not authorized</span></div>
        </div>
        <p style="margin-top:15px;"><a class="hv-action" target="_blank" rel="noopener" href="{{ route('kj.lo.pdf', $localOrder) }}">View Draft LO PDF</a></p>
    </div>
    <div class="hv-warning">Authorization converts the existing budget reservation to used budget once and makes the signed LO available to PTJ.</div>
    @include('approval.partials.sign-local-order', ['approvalAction' => route('kj.lo.approve', $localOrder), 'legacyBlocked' => $localOrder->document_details === null])
</div>
@endsection
