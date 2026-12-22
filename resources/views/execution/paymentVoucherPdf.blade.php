<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $voucher['number'] }}</title>
<style>
    @page { margin: 42px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #172536; }
    .header { text-align: center; padding-bottom: 10px; border-bottom: 2px solid #183a50; }
    .demo { color: #9c293c; font-size: 10px; font-weight: bold; letter-spacing: 1px; }
    h1 { font-size: 18px; margin: 10px 0 5px; }
    .sub { font-size: 10px; color: #526174; }
    h2 { font-size: 12px; margin: 15px 0 7px; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 6px 4px; border-bottom: 1px solid #e0e5ea; vertical-align: top; }
    .info td:first-child { color: #526174; width: 34%; }
    .items td, .items th { border: 1px solid #ccd4df; padding: 8px; vertical-align: top; }
    .items th { background: #edf2f6; text-align: left; }
    .items tr { page-break-inside: avoid; }
    .total { background: #edf2f6; font-weight: bold; }
    .right { text-align: right; }
    .center { text-align: center; }
    .note { margin-top: 14px; padding: 10px; border: 1px solid #ccd4df; page-break-inside: avoid; }
    .footer { font-size: 9px; color: #526174; margin-top: 12px; }
</style>
</head>
<body>
<div class="header">
    <div class="demo">DEMONSTRATION ONLY</div>
    <h1>UCPMS</h1>
    <div class="sub">University Centralised Procurement Management System</div>
    <h1>PAYMENT VOUCHER / BAUCAR BAYARAN</h1>
    <div class="sub">{{ !empty($voucher['approved_at']) ? 'Approved for simulated payment' : 'Awaiting Finance Officer approval — not eligible for payment' }}</div>
</div>
<table class="info">
    <tr><td>Voucher No.</td><td><strong>{{ $voucher['number'] }}</strong></td></tr>
    <tr><td>Voucher Date</td><td>{{ \Illuminate\Support\Carbon::parse($voucher['confirmed_at'])->format('d/m/Y') }}</td></tr>
    <tr><td>Procurement Request No.</td><td>{{ $voucher['request_reference'] ?? '—' }}</td></tr>
    <tr><td>Local Order No.</td><td>{{ $voucher['lo_number'] }}</td></tr>
    <tr><td>Delivery Order No.</td><td>{{ $voucher['do_number'] }}</td></tr>
    <tr><td>Invoice Registration (IR)</td><td>{{ $voucher['ir_number'] ?? 'Not recorded' }}</td></tr>
    <tr><td>Supplier Invoice No.</td><td>{{ $voucher['invoice_reference'] }}</td></tr>
    <tr><td>Payee</td><td>{{ $voucher['payee'] }}</td></tr>
    <tr><td>Supplier SSM No.</td><td>{{ $voucher['vendor_ssm'] ?? '—' }}</td></tr>
    <tr><td>Department</td><td>{{ $voucher['department'] }}</td></tr>
    <tr><td>Payment Method</td><td>{{ $voucher['method'] }}</td></tr>
</table>
<h2>Payment Details</h2>
<table class="items">
    <thead><tr><th>Description</th><th style="width:10%;text-align:center;">Qty</th><th style="width:22%;text-align:right;">Unit Price (RM)</th><th style="width:23%;text-align:right;">Amount (RM)</th></tr></thead>
    <tbody>
        @foreach ($items as $item)
            <tr><td>{{ $item['item_name'] }}</td><td class="center">{{ $item['quantity'] ?? '—' }}</td><td class="right">{{ isset($item['unit_price']) ? number_format((float) $item['unit_price'], 2) : '—' }}</td><td class="right">{{ number_format((float) $item['line_total'], 2) }}</td></tr>
        @endforeach
        <tr class="total"><td colspan="3">Total Payable</td><td class="right">RM {{ number_format($voucher['amount_cents'] / 100, 2) }}</td></tr>
    </tbody>
</table>
@if (count($items) === 1 && $items[0]['quantity'] === null)
    <div class="sub" style="margin-top:6px;">Historical LO: original itemization was not stored separately. See the attached Local Order for details.</div>
@endif
<h2>Supporting Documents</h2>
<ul><li>Local Order</li><li>Delivery Order</li><li>Supplier Invoice</li></ul>
<div class="note">
    <strong>Prepared by:</strong> {{ $voucher['drafted_by'] }} — {{ $voucher['reviewed_role'] }}<br>
    <strong>Preparation date and time:</strong> {{ \Illuminate\Support\Carbon::parse($voucher['confirmed_at'])->format('d/m/Y H:i') }}<br>
    <strong>Approved by:</strong> {{ $voucher['approved_by'] ?? 'Awaiting approval' }}<br>
    <strong>Approval date and time:</strong> {{ !empty($voucher['approved_at']) ? \Illuminate\Support\Carbon::parse($voucher['approved_at'])->format('d/m/Y H:i') : '—' }}
</div>
<div class="footer">System-generated demonstration voucher. Not valid for actual financial transactions. This document records voucher preparation and approval status, not proof that payment has occurred.</div>
</body>
</html>
