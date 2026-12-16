@extends('layouts.ucpms')

@section('title', 'Finance Officer Dashboard - UCPMS')

@section('page-style')
/* Module 5 — Finance Officer dashboard. The shared layout already provides <style>. */
.fo-dashboard {
    max-width: 1200px;
    margin: 0 auto;
}
.fo-header {
    margin-bottom: 24px;
}
.fo-header h1 {
    margin: 0 0 8px;
    font-size: 28px;
    font-weight: 800;
    color: var(--navy);
}
.fo-header p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}
.fo-panel {
    padding: 25px;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--surface);
    box-shadow: var(--shadow);
}
.fo-panel + .fo-panel {
    margin-top: 18px;
}
.fo-label {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 999px;
    background: #e7f6ed;
    color: #166534;
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 13px;
}
.fo-panel h2 {
    margin: 0 0 8px;
    font-size: 19px;
    font-weight: 800;
    color: var(--navy);
}
.fo-panel p, .fo-panel li {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}
.fo-panel p {
    margin: 0 0 16px;
}
.fo-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 18px;
    border-radius: 10px;
    background: #178053;
    color: #ffffff;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
}
.fo-action:hover {
    background: #126640;
    color: #ffffff;
}
.fo-steps {
    margin: 0;
    padding-left: 21px;
}
.fo-note {
    padding: 12px 14px;
    border-radius: 10px;
    background: #f0f6ff;
    color: #385474;
    font-size: 12px;
    line-height: 1.7;
}
@endsection

@section('content')
<div class="fo-dashboard">
    <header class="fo-header">
        <h1>Finance Officer Dashboard</h1>
        <p>Welcome, {{ auth()->user()->user_name }}. Prepare Local Orders and payment vouchers for your assigned PTJ.</p>
        <p><strong>Assigned PTJ:</strong> {{ auth()->user()->ptjDepartment?->department_name ?? 'Unassigned' }}</p>
    </header>

    <section class="fo-panel">
        <span class="fo-label">Finance Officer · Order Execution</span>
        <h2>Local Order Preparation</h2>
        <p>Prepare Draft Local Orders for KJ-approved lower-value requests and for higher-value requests with a verified Approved JKSH B decision.</p>
        @if (auth()->user()->ptj_id !== null)
            <a href="{{ route('finance.lo.index') }}" class="fo-action">
                Open Local Order Preparation
            </a>
        @else
            <div class="fo-note">No PTJ department assigned. Please contact your system administrator to enable Local Order Preparation.</div>
        @endif
    </section>

    
    @if (auth()->user()->ptj_id !== null)
    <section class="fo-panel">
        <span class="fo-label">Finance Officer · Payment Preparation</span>
        <h2>Payment Vouchers</h2>
        <p>Review KJ-verified invoices from your assigned PTJ and generate payment vouchers for Bendahari.</p>
        <a href="{{ route('finance.vouchers.index') }}" class="fo-action">Open Payment Vouchers</a>
    </section>
    @endif
    <section class="fo-panel">
        <h2>How your workflow works</h2>
        <h3 style="margin:0 0 8px;font-size:14px;color:var(--navy);">Local Order Preparation</h3>
        <ol class="fo-steps">
            <li>Review an eligible lower-value KJ-approved request or higher-value verified JKSH B approval.</li>
            <li>Prepare the Draft Local Order using the final approved vendor, quotation and amount.</li>
            <li>Send the Draft LO to KJ for lower-value approval or to Bendahari for higher-value authorization.</li>
            <li>PTJ can view the finalized Local Order only after the appropriate officer authorizes it.</li>
        </ol>
        <div class="fo-note" style="margin-top:16px;">
            Higher-value requests are eligible only after JKSH B approval has been verified by Bendahari. Routing remains higher-value when the original procurement value exceeds RM20,000, even if the final selected quotation is RM20,000 or less.
        </div>
        <h3 style="margin:22px 0 8px;font-size:14px;color:var(--navy);">Payment Voucher Preparation</h3>
        <ol class="fo-steps">
            <li>Open a KJ-verified invoice from your assigned PTJ.</li>
            <li>Review the Local Order, Delivery Order, supplier invoice and approved amount.</li>
            <li>Enter the supplier invoice reference and generate the payment voucher.</li>
            <li>Bendahari reviews the prepared voucher and records simulated payment. The Finance Officer does not execute payment.</li>
        </ol>
    </section>
</div>
@endsection
