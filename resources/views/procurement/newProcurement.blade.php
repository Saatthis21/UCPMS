
@extends('layouts.ucpms')

@section('title', 'Initiate New Procurement Request - UCPMS')

@section('page-style')
<style>
    .page-heading { margin-bottom: 22px; }
    .breadcrumb {
        margin-bottom: 8px;
        color: var(--muted);
        font-size: 12px;
    }
    .breadcrumb a {
        color: var(--primary);
        font-weight: 600;
    }
    .page-title {
        margin: 0;
        color: var(--navy);
        font-size: 29px;
        line-height: 1.2;
        letter-spacing: -0.5px;
    }
    .page-description {
        margin-top: 7px;
        color: var(--muted);
        font-size: 13px;
    }
    .procurement-form-card {
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
    }
    .form-section {
        padding: 23px 24px;
        border-bottom: 1px solid var(--border);
    }
    .form-section:last-child { border-bottom: none; }
    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 18px;
    }
    .section-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .section-marker {
        width: 4px;
        height: 22px;
        border-radius: 999px;
        background: linear-gradient(
            180deg,
            var(--primary),
            var(--secondary)
        );
    }
    .section-title {
        color: var(--navy);
        font-size: 16px;
        font-weight: 750;
    }
    .section-subtitle {
        margin-top: 3px;
        color: var(--muted);
        font-size: 11px;
    }
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 17px;
    }
    .form-group { min-width: 0; }
    .form-group.full { grid-column: 1 / -1; }
    .form-label {
        display: block;
        margin-bottom: 7px;
        color: #42516a;
        font-size: 12px;
        font-weight: 700;
    }
    .required { color: var(--danger); }
    .form-control,
    .form-select,
    .form-textarea {
        width: 100%;
        border: 1px solid #dfe6ef;
        border-radius: 10px;
        background: #fff;
        color: var(--text);
        outline: none;
        font-size: 13px;
        transition: 0.2s ease;
    }
    .form-control,
    .form-select {
        height: 43px;
        padding: 0 13px;
    }
    .form-textarea {
        min-height: 100px;
        padding: 12px 13px;
        resize: vertical;
    }
    .form-control:focus,
    .form-select:focus,
    .form-textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(23,105,232,.08);
    }
    .form-control[readonly] {
        background: #f5f7fa;
        color: #536179;
    }
    .field-error {
        margin-top: 5px;
        color: var(--danger);
        font-size: 11px;
        font-weight: 600;
    }
    /* Persistent feedback for fields rejected before form submission. */
    #procurementForm .client-invalid {
        border-color: var(--danger, #dc2626);
    }
    #procurementForm .file-input.client-invalid + .file-label {
        border-color: var(--danger, #dc2626);
    }
    #procurementForm .client-field-error {
        display: block;
        color: var(--danger, #dc2626);
    }
    .field-note {
        margin-top: 5px;
        color: var(--muted);
        font-size: 10px;
    }
    .budget-grid {
        display: grid;
        grid-template-columns: repeat(3,1fr);
        gap: 14px;
        margin-top: 17px;
    }
    .budget-card {
        padding: 15px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f9fbfd;
    }
    .budget-label {
        margin-bottom: 5px;
        color: var(--muted);
        font-size: 10px;
        font-weight: 600;
    }
    .budget-value {
        color: var(--navy);
        font-size: 17px;
        font-weight: 800;
    }
    .budget-card.highlight {
        border-color: rgba(23,105,232,.25);
        background: var(--primary-soft);
    }
    .budget-card.limit {
        border-color: rgba(245,158,11,.3);
        background: var(--warning-soft);
    }
    .budget-message {
        display: none;
        margin-top: 12px;
        padding: 10px 12px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 700;
    }
    .budget-message.error {
        display: block;
        background: var(--danger-soft);
        color: var(--danger);
    }
    .budget-message.warning {
        display: block;
        background: var(--warning-soft);
        color: #925d10;
    }
    .budget-message.success {
        display: block;
        background: var(--success-soft);
        color: var(--success);
    }
    #provisionalRoutingInfo { display: block; background: var(--primary-soft); color: var(--primary); }
    /* Part 2A — supplier evidence (hidden for lower-value procurement) */
    .higher-value-documents {
        display: none;
        margin-top: 16px;
        padding: 14px;
        background: #f4f8ff;
        border: 1px solid #c9d8ee;
        border-radius: 10px;
    }
    .higher-value-documents.is-visible { display: block; }
    .higher-value-documents h4 { font-size: 12px; margin: 0 0 8px; color: #25446b; }
    .higher-value-documents p { font-size: 11px; color: #465a72; margin: 0 0 12px; }
    .higher-value-documents label { display: block; margin-top: 8px; font-size: 11px; font-weight: 700; }
    .higher-value-documents input[type=file] { display: block; margin-top: 4px; font-size: 11px; max-width: 100%; }
    .higher-value-documents a { display: inline-block; font-size: 11px; margin: 4px 0 6px; }
    .higher-doc-error { margin-top: 4px; color: #b91c1c; font-size: 11px; }

    .items-wrapper { overflow-x: auto; }
    .items-table {
        width: 100%;
        min-width: 1050px;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid #e3e9f1;
        border-radius: 12px;
        overflow: hidden;
    }
    .items-table th {
        padding: 11px 10px;
        background: #f5f7fa;
        border-bottom: 1px solid #e3e9f1;
        color: #5e6c82;
        text-align: left;
        font-size: 10px;
        font-weight: 750;
    }
    .items-table td {
        padding: 9px 8px;
        border-bottom: 1px solid #edf1f6;
        vertical-align: top;
    }
    .items-table tbody tr:last-child td {
        border-bottom: none;
    }
    .item-number {
        padding-top: 12px !important;
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
        text-align: center;
    }
    .item-input {
        width: 100%;
        height: 38px;
        padding: 0 10px;
        border: 1px solid #dfe6ef;
        border-radius: 8px;
        outline: none;
        font-size: 11px;
    }
    .item-input:focus { border-color: var(--primary); }
    .item-total {
        background: #f5f7fa;
        color: #536179;
    }
    .remove-item-button {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(239,68,68,.18);
        border-radius: 8px;
        background: var(--danger-soft);
        color: var(--danger);
        cursor: pointer;
    }
    .remove-item-button:disabled {
        opacity: .35;
        cursor: not-allowed;
    }
    .items-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 10px;
    }
    .add-item-button,
    .add-vendor-button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 12px;
        border: 1px solid rgba(23,105,232,.2);
        border-radius: 9px;
        background: var(--primary-soft);
        color: var(--primary);
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }
    .estimated-wrapper {
        display: grid;
        grid-template-columns: minmax(0,1fr) auto;
        gap: 14px;
        align-items: end;
        margin-top: 18px;
    }
    .estimated-limit {
        padding-bottom: 12px;
        color: var(--muted);
        font-size: 10px;
        white-space: nowrap;
    }
    .vendor-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .vendor-count {
        color: var(--muted);
        font-size: 11px;
        font-weight: 600;
    }
    .vendor-grid {
        display: grid;
        grid-template-columns: repeat(3,minmax(0,1fr));
        gap: 16px;
    }
    .vendor-card {
        position: relative;
        padding: 18px;
        border: 1px solid rgba(23,105,232,.2);
        border-radius: 14px;
        background: linear-gradient(
            180deg,
            rgba(23,105,232,.025),
            rgba(255,255,255,1)
        );
    }
    .vendor-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 15px;
    }
    .vendor-title {
        color: var(--navy);
        font-size: 14px;
        font-weight: 800;
    }
    .remove-vendor-button {
        border: none;
        background: transparent;
        color: var(--danger);
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }
    .vendor-field { margin-bottom: 12px; }
    .vendor-field:last-child { margin-bottom: 0; }
    .file-upload { position: relative; }
    .file-input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
    }
    .file-label {
        min-height: 72px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border: 1px dashed #b7c6d9;
        border-radius: 10px;
        background: #fafcff;
        color: var(--primary);
        text-align: center;
        cursor: pointer;
    }
    .file-label:hover {
        border-color: var(--primary);
        background: var(--primary-soft);
    }
    .file-title {
        font-size: 11px;
        font-weight: 750;
    }
    .file-name {
        max-width: 100%;
        margin-top: 5px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: var(--muted);
        font-size: 9px;
    }
    .form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 18px 24px;
        background: #fbfcfe;
    }
    .cancel-button,
    .submit-button {
        min-height: 43px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 750;
        cursor: pointer;
        transition: .2s ease;
    }
    .cancel-button {
        border: 1px solid #dfe6ef;
        background: #fff;
        color: #536179;
    }
    .cancel-button:hover {
        border-color: #bfc9d8;
        background: #f7f9fc;
    }
    .submit-button {
        border: none;
        background: linear-gradient(
            135deg,
            var(--primary),
            var(--secondary)
        );
        color: #fff;
        box-shadow: var(--shadow);
    }
    .submit-button:hover { transform: translateY(-1px); }
    .submit-button:disabled {
        opacity: .5;
        cursor: not-allowed;
        transform: none;
    }
    .alert {
        margin-bottom: 18px;
        padding: 13px 15px;
        border-radius: 11px;
        font-size: 12px;
        font-weight: 600;
    }
    .alert-error {
        background: var(--danger-soft);
        color: var(--danger);
    }
    @media(max-width:1100px) {
        .vendor-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    }
    @media(max-width:800px) {
        .form-grid,
        .budget-grid,
        .vendor-grid,
        .estimated-wrapper { grid-template-columns: 1fr; }
        .estimated-limit { padding-bottom: 0; }
        .section-header {
            align-items: flex-start;
            flex-direction: column;
        }
        .vendor-header-actions {
            width: 100%;
            justify-content: space-between;
        }
    }
    @media(max-width:600px) {
        .form-section { padding: 19px 16px; }
        .form-actions {
            padding: 16px;
            flex-direction: column-reverse;
        }
        .cancel-button,
        .submit-button { width: 100%; }
    }
</style>
@endsection

@section('content')

@php
    $oldItems = old('items');

    if (!is_array($oldItems) || count($oldItems) === 0) {
        $oldItems = [[
            'item_name' => '',
            'item_description' => '',
            'quantity' => 1,
            'unit_price' => '',
        ]];
    }

    $oldQuotations = old('quotations');

    if (!is_array($oldQuotations)) {
        $oldQuotations = [];
    }

    while (count($oldQuotations) < 3) {
        $oldQuotations[] = [
            'vendor_id' => '',
            'quotation_reference_number' => '',
            'quotation_date' => '',
            'total_amount' => '',
            'warranty_period' => '',
            'delivery_lead_time' => '',
            'payment_terms' => '',
        ];
    }

    $department = auth()->user()->ptjDepartment;

    $departmentName =
        optional($department)->department_name
        ?? optional($department)->ptj_name
        ?? 'Department not assigned';
@endphp

<div class="page-heading">
    <div class="breadcrumb">
        <a href="{{ route('ptj.dashboard') }}">Dashboard</a>
        &nbsp;›&nbsp;
        <a href="{{ route('ptj.procurement.index') }}">
            Procurement Request
        </a>
        &nbsp;›&nbsp; New Request
    </div>

    <h1 class="page-title">
        Initiate New Procurement Request
    </h1>

    <div class="page-description">
        Enter request details and vendor quotations, then save as Draft.
        AI evaluation will start after saving.
    </div>
</div>

@if(session('error'))
    <div class="alert alert-error">
        {{ session('error') }}
    </div>
@endif

<form
    method="POST"
    action="{{ route('ptj.procurement.store') }}"
    enctype="multipart/form-data"
    id="procurementForm"
>
    @csrf

    <div class="procurement-form-card">

        {{-- General Request Details --}}
        <section class="form-section">
            <div class="section-header">
                <div class="section-title-wrap">
                    <div class="section-marker"></div>
                    <div>
                        <div class="section-title">
                            General Request Details
                        </div>
                        <div class="section-subtitle">
                            Provide the basic information for this procurement request.
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="request_title">
                        Request Title <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="request_title"
                        id="request_title"
                        class="form-control"
                        value="{{ old('request_title') }}"
                        maxlength="100"
                        placeholder="e.g., Office Laptops"
                        required
                    >
                    @error('request_title')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ $departmentName }}"
                        readonly
                    >
                    <div class="field-note">
                        Automatically assigned from your PTJ account.
                    </div>
                </div>

                <div class="form-group full">
                    <label class="form-label" for="request_description">
                        Request Description <span class="required">*</span>
                    </label>
                    <textarea
                        name="request_description"
                        id="request_description"
                        class="form-textarea"
                        placeholder="Provide a detailed description of the procurement request..."
                        required
                    >{{ old('request_description') }}</textarea>
                    @error('request_description')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Request Items --}}
        <section class="form-section">
            <div class="section-header">
                <div class="section-title-wrap">
                    <div class="section-marker"></div>
                    <div>
                        <div class="section-title">Request Items</div>
                        <div class="section-subtitle">
                            Add all items required for this procurement.
                        </div>
                    </div>
                </div>
            </div>

            <div class="items-wrapper">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width:45px;">#</th>
                            <th style="width:180px;">
                                Item Name <span class="required">*</span>
                            </th>
                            <th>
                                Description <span class="required">*</span>
                            </th>
                            <th style="width:100px;">
                                Quantity <span class="required">*</span>
                            </th>
                            <th style="width:140px;">
                                Unit Price (RM) <span class="required">*</span>
                            </th>
                            <th style="width:140px;">Total Price (RM)</th>
                            <th style="width:70px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        @foreach($oldItems as $index => $item)
                            <tr class="item-row">
                                <td class="item-number">
                                    {{ $loop->iteration }}
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][item_name]"
                                        class="item-input"
                                        value="{{ $item['item_name'] ?? '' }}"
                                        placeholder="e.g., Laptop"
                                        required
                                    >
                                    @error("items.$index.item_name")
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][item_description]"
                                        class="item-input"
                                        value="{{ $item['item_description'] ?? '' }}"
                                        placeholder="e.g., Dell Latitude 5440"
                                        required
                                    >
                                    @error("items.$index.item_description")
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        class="item-input item-quantity"
                                        value="{{ $item['quantity'] ?? 1 }}"
                                        min="1"
                                        step="1"
                                        required
                                    >
                                    @error("items.$index.quantity")
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][unit_price]"
                                        class="item-input item-unit-price"
                                        value="{{ $item['unit_price'] ?? '' }}"
                                        min="0.01"
                                        step="0.01"
                                        placeholder="0.00"
                                        required
                                    >
                                    @error("items.$index.unit_price")
                                        <div class="field-error">{{ $message }}</div>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        class="item-input item-total"
                                        value="0.00"
                                        readonly
                                        tabindex="-1"
                                    >
                                </td>
                                <td style="text-align:center;">
                                    <button
                                        type="button"
                                        class="remove-item-button"
                                        title="Remove item"
                                    >×</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @error('items')
                <div class="field-error">{{ $message }}</div>
            @enderror

            <div class="items-actions">
                <button
                    type="button"
                    class="add-item-button"
                    id="addItemButton"
                >+ Add Item</button>
            </div>

            <div class="estimated-wrapper">
                <div class="form-group">
                    <label class="form-label" for="estimatedAmount">
                        Estimated Amount (RM)
                    </label>
                    <input
                        type="text"
                        id="estimatedAmount"
                        class="form-control"
                        value="0.00"
                        readonly
                    >
                    @error('estimated_amount')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="estimated-limit">
                    Maximum RM 50,000 for Direct Purchase
                </div>
            </div>

            <div id="provisionalRoutingInfo" class="budget-message" role="status" aria-live="polite">
                The procurement value category will appear here as you enter items.
                The final route will be recalculated after you select a quotation.
            </div>

            {{-- Existing budget information preserved --}}
            <div class="budget-grid">
                <div class="budget-card">
                    <div class="budget-label">Allocated Budget</div>
                    <div class="budget-value">
                        RM {{ number_format((float) $budget->allocated_amount, 2) }}
                    </div>
                </div>
                <div class="budget-card highlight">
                    <div class="budget-label">Available Budget</div>
                    <div class="budget-value">
                        RM {{ number_format((float) $availableBudget, 2) }}
                    </div>
                </div>
                <div class="budget-card limit">
                    <div class="budget-label">Direct Purchase Limit</div>
                    <div class="budget-value">RM 50,000.00</div>
                </div>
            </div>

            <div id="budgetMessage" class="budget-message"></div>
        </section>

        {{-- Vendor Quotations --}}
        <section class="form-section">
            <div class="section-header">
                <div class="section-title-wrap">
                    <div class="section-marker"></div>
                    <div>
                        <div class="section-title">Vendor Quotations</div>
                        <div class="section-subtitle">
                            Minimum three different vendor quotations are required.
                        </div>
                    </div>
                </div>
                <div class="vendor-header-actions">
                    <span class="vendor-count" id="vendorCount">
                        {{ count($oldQuotations) }} vendor(s)
                    </span>
                    <button
                        type="button"
                        class="add-vendor-button"
                        id="addVendorButton"
                    >+ Add Vendor</button>
                </div>
            </div>

            @error('quotations')
                <div class="field-error" style="margin-bottom:12px;">
                    {{ $message }}
                </div>
            @enderror

            <div class="vendor-grid" id="vendorGrid">
                @foreach($oldQuotations as $index => $quotation)
                    <div class="vendor-card" data-vendor-card>
                        <div class="vendor-card-header">
                            <div class="vendor-title">
                                Vendor {{ $loop->iteration }}
                            </div>
                            <button
                                type="button"
                                class="remove-vendor-button"
                            >Remove</button>
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Select Vendor <span class="required">*</span>
                            </label>
                            <select
                                name="quotations[{{ $index }}][vendor_id]"
                                class="form-select vendor-select"
                                required
                            >
                                <option value="">Choose vendor</option>
                                @foreach($vendors as $vendor)
                                    <option
                                        value="{{ $vendor->vendor_id }}"
                                        @selected(
                                            (string) ($quotation['vendor_id'] ?? '')
                                            === (string) $vendor->vendor_id
                                        )
                                    >
                                        {{ $vendor->company_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error("quotations.$index.vendor_id")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Quotation Reference Number
                                <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                name="quotations[{{ $index }}][quotation_reference_number]"
                                class="form-control"
                                value="{{ $quotation['quotation_reference_number'] ?? '' }}"
                                placeholder="e.g., QT-2026-001"
                                maxlength="100"
                                required
                            >
                            @error("quotations.$index.quotation_reference_number")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Quotation Date <span class="required">*</span>
                            </label>
                            <input
                                type="date"
                                name="quotations[{{ $index }}][quotation_date]"
                                class="form-control"
                                max="{{ now()->format('Y-m-d') }}"
                                value="{{ $quotation['quotation_date'] ?? '' }}"
                                required
                            >
                            @error("quotations.$index.quotation_date")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Quoted Amount (RM)
                                <span class="required">*</span>
                            </label>
                            <input
                                type="number"
                                name="quotations[{{ $index }}][total_amount]"
                                class="form-control"
                                value="{{ $quotation['total_amount'] ?? '' }}"
                                min="0.01"
                                step="0.01"
                                placeholder="0.00"
                                required
                            >
                            @error("quotations.$index.total_amount")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Warranty Period (Months)
                                <span class="required">*</span>
                            </label>
                            <input
                                type="number"
                                name="quotations[{{ $index }}][warranty_period]"
                                class="form-control"
                                value="{{ $quotation['warranty_period'] ?? '' }}"
                                min="0"
                                step="1"
                                placeholder="e.g., 24"
                                required
                            >
                            @error("quotations.$index.warranty_period")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Delivery Lead Time (Days)
                                <span class="required">*</span>
                            </label>
                            <input
                                type="number"
                                name="quotations[{{ $index }}][delivery_lead_time]"
                                class="form-control"
                                value="{{ $quotation['delivery_lead_time'] ?? '' }}"
                                min="0"
                                step="1"
                                placeholder="e.g., 7"
                                required
                            >
                            @error("quotations.$index.delivery_lead_time")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Payment Terms <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                name="quotations[{{ $index }}][payment_terms]"
                                class="form-control"
                                value="{{ $quotation['payment_terms'] ?? '' }}"
                                placeholder="e.g., 30 days"
                                maxlength="255"
                                required
                            >
                            @error("quotations.$index.payment_terms")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="vendor-field">
                            <label class="form-label">
                                Quotation PDF <span class="required">*</span>
                            </label>
                            <div class="file-upload">
                                <input
                                    type="file"
                                    name="quotations[{{ $index }}][quotation_file]"
                                    id="quotationFile{{ $index }}"
                                    class="file-input quotation-file-input"
                                    accept="application/pdf,.pdf"
                                    required
                                >
                                <label
                                    for="quotationFile{{ $index }}"
                                    class="file-label"
                                >
                                    <span class="file-title">
                                        Upload Quotation PDF
                                    </span>
                                    <span class="file-name">
                                        PDF only · Maximum 5 MB
                                    </span>
                                </label>
                            </div>
                            @error("quotations.$index.quotation_file")
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="higher-value-documents" data-higher-documents>
                            <h4>Additional Supplier Documents (above RM20,000)</h4>
                            <p>PDF only, maximum 5 MB per file. You can save an incomplete Draft, but all three documents for every vendor are required before submission to the Verifier.</p>
                            <label for="doc{{ $index }}_ssm_certificate">SSM Registration Certificate</label>
                            <input type="file" id="doc{{ $index }}_ssm_certificate" name="quotations[{{ $index }}][ssm_certificate]" accept="application/pdf,.pdf">
                            @error("quotations.$index.ssm_certificate")<div class="higher-doc-error">{{ $message }}</div>@enderror
                            <label for="doc{{ $index }}_mof_certificate">MOF Registration Certificate</label>
                            <input type="file" id="doc{{ $index }}_mof_certificate" name="quotations[{{ $index }}][mof_certificate]" accept="application/pdf,.pdf">
                            @error("quotations.$index.mof_certificate")<div class="higher-doc-error">{{ $message }}</div>@enderror
                            <label for="doc{{ $index }}_bank_statement">Recent Bank Statement (at least one month)</label>
                            <input type="file" id="doc{{ $index }}_bank_statement" name="quotations[{{ $index }}][bank_statement]" accept="application/pdf,.pdf">
                            @error("quotations.$index.bank_statement")<div class="higher-doc-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Save Draft --}}
        <div class="form-actions">
            <button
                type="button"
                class="cancel-button"
                id="cancelButton"
            >Cancel</button>

            <button
                type="submit"
                class="submit-button"
                id="submitButton"
            >Save as Draft</button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const itemsBody = document.getElementById('itemsBody');
    const addItemButton = document.getElementById('addItemButton');

    const vendorGrid = document.getElementById('vendorGrid');
    const addVendorButton = document.getElementById('addVendorButton');
    const vendorCount = document.getElementById('vendorCount');

    const estimatedAmount = document.getElementById('estimatedAmount');
    const budgetMessage = document.getElementById('budgetMessage');
    const provisionalRoutingInfo = document.getElementById('provisionalRoutingInfo');
    const procurementForm = document.getElementById('procurementForm');
    const submitButton = document.getElementById('submitButton');
    const cancelButton = document.getElementById('cancelButton');

    const availableBudget = @json((float) $availableBudget);
    const directPurchaseLimit = {{ \App\Services\ProcurementValueClassifier::DIRECT_PURCHASE_LIMIT_CENTS / 100 }};
    const delegatedLimitCents = {{ \App\Services\ProcurementValueClassifier::DELEGATED_LIMIT_CENTS }};

    /*
    |--------------------------------------------------------------------------
    | Native field validation feedback (DEF-001)
    |--------------------------------------------------------------------------
    | Invalid controls prevent the browser from firing the submit event.
    | Capture their invalid events and display persistent inline feedback.
    | Native HTML constraints and Laravel server validation remain active.
    */
    const validationFeedback = new WeakMap();
    let validationFeedbackIndex = 0;

    const requiredMessages = {
        request_title: 'Please enter the request title.',
        request_description: 'Please enter the request description.',
        item_name: 'Please enter the item name.',
        item_description: 'Please enter the item description.',
        quantity: 'Please enter the quantity.',
        unit_price: 'Please enter the unit price.',
        vendor_id: 'Please select a vendor.',
        quotation_reference_number: 'Please enter the quotation reference number.',
        quotation_date: 'Please select the quotation date.',
        total_amount: 'Please enter the quoted amount.',
        warranty_period: 'Please enter the warranty period.',
        delivery_lead_time: 'Please enter the delivery lead time.',
        payment_terms: 'Please enter the payment terms.',
        quotation_file: 'Please upload the quotation PDF.'
    };

    function showFieldValidation(field) {
        if (!field.willValidate || field.validity.valid) {
            return;
        }

        let feedback = validationFeedback.get(field);
        if (!feedback) {
            const message = document.createElement('div');
            message.className = 'field-error client-field-error';
            message.id = 'procurement-client-error-' + (++validationFeedbackIndex);
            const anchor = field.closest('.file-upload') || field;
            anchor.insertAdjacentElement('afterend', message);

            feedback = {
                message,
                describedBy: field.getAttribute('aria-describedby'),
                invalid: field.getAttribute('aria-invalid')
            };
            validationFeedback.set(field, feedback);

            field.setAttribute('aria-describedby',
                [feedback.describedBy, message.id].filter(Boolean).join(' '));
        }

        // Resolve both top-level and repeatable item/quotation field names.
        const fieldName = field.name.split('[').pop().replace(/\]$/, '');
        feedback.message.textContent = field.validity.valueMissing
            ? (requiredMessages[fieldName] || 'Please complete this required field.')
            : (field.validationMessage || 'Please enter a valid value.');
        field.setAttribute('aria-invalid', 'true');
        field.classList.add('client-invalid');
    }

    function updateFieldValidation(event) {
        const field = event.target;
        const feedback = validationFeedback.get(field);
        if (!feedback) {
            return;
        }

        if (!field.validity.valid) {
            showFieldValidation(field);
            return;
        }

        feedback.message.remove();
        field.classList.remove('client-invalid');
        if (feedback.describedBy === null) {
            field.removeAttribute('aria-describedby');
        } else {
            field.setAttribute('aria-describedby', feedback.describedBy);
        }
        if (feedback.invalid === null) {
            field.removeAttribute('aria-invalid');
        } else {
            field.setAttribute('aria-invalid', feedback.invalid);
        }
        validationFeedback.delete(field);
    }

    // The invalid event does not bubble; use capture so dynamically added
    // item and vendor fields receive the same feedback as existing fields.
    procurementForm.addEventListener('invalid', function (event) {
        showFieldValidation(event.target);
    }, true);
    procurementForm.addEventListener('input', updateFieldValidation);
    procurementForm.addEventListener('change', updateFieldValidation);


    let itemIndex = {{ count($oldItems) }};
    let quotationIndex = {{ count($oldQuotations) }};

    /*
    |--------------------------------------------------------------------------
    | Request Item Calculations
    |--------------------------------------------------------------------------
    */

    function calculateTotals() {
        let grandTotal = 0;

        document.querySelectorAll('.item-row').forEach(function (row) {
            const quantityInput = row.querySelector('.item-quantity');
            const unitPriceInput = row.querySelector('.item-unit-price');
            const totalInput = row.querySelector('.item-total');

            const quantity = parseFloat(quantityInput.value) || 0;
            const unitPrice = parseFloat(unitPriceInput.value) || 0;

            const rowTotal = quantity * unitPrice;
            totalInput.value = rowTotal.toFixed(2);
            grandTotal += rowTotal;
        });

        estimatedAmount.value = grandTotal.toFixed(2);
        const estimateCents = Math.round(grandTotal * 100);
        if (estimateCents <= 0) {
            provisionalRoutingInfo.textContent = 'Enter request items to preview the procurement category.';
        } else if (estimateCents > directPurchaseLimit * 100) {
            provisionalRoutingInfo.textContent = 'Outside current scope: the estimate exceeds RM50,000.';
        } else if (estimateCents > delegatedLimitCents) {
            provisionalRoutingInfo.textContent = 'Provisional route: higher-value procurement. The system will recheck after PTJ quotation selection.';
        } else {
            provisionalRoutingInfo.textContent = 'Provisional route: up to RM20,000. A higher selected quotation may change this route.';
        }
        const showHigher = estimateCents > delegatedLimitCents
            && estimateCents <= Math.round(directPurchaseLimit * 100);
        document.querySelectorAll('[data-higher-documents]').forEach(section => {
            section.classList.toggle('is-visible', showHigher);
        });
        validateBudgetPreview(grandTotal);
    }

    function validateBudgetPreview(total) {
        budgetMessage.className = 'budget-message';
        budgetMessage.textContent = '';
        submitButton.disabled = false;

        if (total > directPurchaseLimit) {
            budgetMessage.classList.add('error');
            budgetMessage.textContent =
                'Amount exceeds the RM 50,000 Direct Purchase limit.';
            submitButton.disabled = true;
            return;
        }

        if (total > availableBudget) {
            budgetMessage.classList.add('warning');
            budgetMessage.textContent =
                'The estimated amount exceeds the currently available budget. '
                + 'You may save a Draft, but sufficient budget will be required '
                + 'before submission to the Verifier.';
            return;
        }

        if (total > 0) {
            budgetMessage.classList.add('success');
            budgetMessage.textContent =
                'Estimated amount is within the available budget and Direct Purchase limit.';
        }
    }

    function refreshItemNumbers() {
        const rows = document.querySelectorAll('.item-row');

        rows.forEach(function (row, index) {
            row.querySelector('.item-number').textContent = index + 1;
        });

        document.querySelectorAll('.remove-item-button')
            .forEach(function (button) {
                button.disabled = rows.length <= 1;
            });
    }

    function bindItemRow(row) {
        row.querySelector('.item-quantity')
            .addEventListener('input', calculateTotals);

        row.querySelector('.item-unit-price')
            .addEventListener('input', calculateTotals);

        row.querySelector('.remove-item-button')
            .addEventListener('click', function () {
                if (document.querySelectorAll('.item-row').length <= 1) {
                    return;
                }

                row.remove();
                refreshItemNumbers();
                calculateTotals();
            });
    }

    document.querySelectorAll('.item-row').forEach(bindItemRow);

    addItemButton.addEventListener('click', function () {
        const row = document.createElement('tr');
        row.className = 'item-row';

        row.innerHTML = `
            <td class="item-number"></td>
            <td>
                <input type="text"
                    name="items[${itemIndex}][item_name]"
                    class="item-input"
                    placeholder="e.g., Laptop" required>
            </td>
            <td>
                <input type="text"
                    name="items[${itemIndex}][item_description]"
                    class="item-input"
                    placeholder="e.g., Dell Latitude 5440" required>
            </td>
            <td>
                <input type="number"
                    name="items[${itemIndex}][quantity]"
                    class="item-input item-quantity"
                    value="1" min="1" step="1" required>
            </td>
            <td>
                <input type="number"
                    name="items[${itemIndex}][unit_price]"
                    class="item-input item-unit-price"
                    min="0.01" step="0.01"
                    placeholder="0.00" required>
            </td>
            <td>
                <input type="text"
                    class="item-input item-total"
                    value="0.00" readonly tabindex="-1">
            </td>
            <td style="text-align:center;">
                <button type="button"
                    class="remove-item-button"
                    title="Remove item">×</button>
            </td>
        `;

        itemsBody.appendChild(row);
        bindItemRow(row);

        itemIndex++;
        refreshItemNumbers();
        calculateTotals();
    });

    /*
    |--------------------------------------------------------------------------
    | Vendor Quotation Management
    |--------------------------------------------------------------------------
    */

    function refreshVendorCards() {
        const cards = document.querySelectorAll('[data-vendor-card]');

        cards.forEach(function (card, index) {
            card.querySelector('.vendor-title').textContent =
                'Vendor ' + (index + 1);

            const removeButton = card.querySelector('.remove-vendor-button');

            if (removeButton) {
                removeButton.style.display =
                    cards.length > 3 ? 'inline' : 'none';
            }
        });

        vendorCount.textContent = cards.length + ' vendor(s)';
        updateVendorOptions();
    }

    function updateVendorOptions() {
        const selects = Array.from(
            document.querySelectorAll('.vendor-select')
        );

        const selectedValues = selects
            .map(select => select.value)
            .filter(value => value !== '');

        selects.forEach(function (select) {
            const ownValue = select.value;

            Array.from(select.options).forEach(function (option) {
                if (option.value === '') {
                    return;
                }

                option.disabled =
                    selectedValues.includes(option.value)
                    && option.value !== ownValue;
            });
        });
    }

    function bindVendorCard(card) {
        const vendorSelect = card.querySelector('.vendor-select');

        vendorSelect.addEventListener(
            'change',
            updateVendorOptions
        );

        card.querySelector('.remove-vendor-button')
            .addEventListener('click', function () {
                const cards = document.querySelectorAll(
                    '[data-vendor-card]'
                );

                if (cards.length <= 3) {
                    alert('At least three vendor quotations are required.');
                    return;
                }

                card.remove();
                refreshVendorCards();
            });

        const fileInput = card.querySelector('.quotation-file-input');

        fileInput.addEventListener('change', function () {
            const label = card.querySelector('.file-name');

            if (this.files && this.files.length > 0) {
                label.textContent = this.files[0].name;
            } else {
                label.textContent = 'PDF only · Maximum 5 MB';
            }
        });
    }

    document.querySelectorAll('[data-vendor-card]')
        .forEach(bindVendorCard);

    const vendorOptions = @json(
        $vendors->map(fn ($vendor) => [
            'id' => $vendor->vendor_id,
            'name' => $vendor->company_name,
        ])->values()
    );

    addVendorButton.addEventListener('click', function () {
        const card = document.createElement('div');
        card.className = 'vendor-card';
        card.setAttribute('data-vendor-card', '');

        card.innerHTML = `
            <div class="vendor-card-header">
                <div class="vendor-title"></div>
                <button type="button"
                    class="remove-vendor-button">Remove</button>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Select Vendor <span class="required">*</span>
                </label>
                <select
                    name="quotations[${quotationIndex}][vendor_id]"
                    class="form-select vendor-select"
                    required
                >
                    <option value="">Choose vendor</option>
                </select>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Quotation Reference Number
                    <span class="required">*</span>
                </label>
                <input type="text"
                    name="quotations[${quotationIndex}][quotation_reference_number]"
                    class="form-control"
                    maxlength="100"
                    placeholder="e.g., QT-2026-001" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Quotation Date <span class="required">*</span>
                </label>
                <input type="date"
                    name="quotations[${quotationIndex}][quotation_date]"
                    class="form-control" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Quoted Amount (RM)
                    <span class="required">*</span>
                </label>
                <input type="number"
                    name="quotations[${quotationIndex}][total_amount]"
                    class="form-control"
                    min="0.01" step="0.01"
                    placeholder="0.00" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Warranty Period (Months)
                    <span class="required">*</span>
                </label>
                <input type="number"
                    name="quotations[${quotationIndex}][warranty_period]"
                    class="form-control"
                    min="0" step="1"
                    placeholder="e.g., 24" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Delivery Lead Time (Days)
                    <span class="required">*</span>
                </label>
                <input type="number"
                    name="quotations[${quotationIndex}][delivery_lead_time]"
                    class="form-control"
                    min="0" step="1"
                    placeholder="e.g., 7" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Payment Terms <span class="required">*</span>
                </label>
                <input type="text"
                    name="quotations[${quotationIndex}][payment_terms]"
                    class="form-control"
                    maxlength="255"
                    placeholder="e.g., 30 days" required>
            </div>

            <div class="vendor-field">
                <label class="form-label">
                    Quotation PDF <span class="required">*</span>
                </label>
                <div class="file-upload">
                    <input type="file"
                        name="quotations[${quotationIndex}][quotation_file]"
                        id="quotationFile${quotationIndex}"
                        class="file-input quotation-file-input"
                        accept="application/pdf,.pdf" required>
                    <label for="quotationFile${quotationIndex}"
                        class="file-label">
                        <span class="file-title">
                            Upload Quotation PDF
                        </span>
                        <span class="file-name">
                            PDF only · Maximum 5 MB
                        </span>
                    </label>
                </div>
                <div class="higher-value-documents" data-higher-documents>
                    <h4>Additional Supplier Documents (above RM20,000)</h4>
                    <p>PDF only (max 5 MB each). Required for submission; optional while saving Draft.</p>
                    <label>SSM Registration Certificate
                        <input type="file" name="quotations[${quotationIndex}][ssm_certificate]" accept="application/pdf,.pdf">
                    </label>
                    <label>MOF Registration Certificate
                        <input type="file" name="quotations[${quotationIndex}][mof_certificate]" accept="application/pdf,.pdf">
                    </label>
                    <label>Recent Bank Statement (at least one month)
                        <input type="file" name="quotations[${quotationIndex}][bank_statement]" accept="application/pdf,.pdf">
                    </label>
                </div>
            </div>
        `;

        const select = card.querySelector('.vendor-select');

        vendorOptions.forEach(function (vendor) {
            const option = document.createElement('option');
            option.value = vendor.id;
            option.textContent = vendor.name;
            select.appendChild(option);
        });

        vendorGrid.appendChild(card);
        bindVendorCard(card);

        quotationIndex++;
        refreshVendorCards();
        calculateTotals();
    });

    /*
    |--------------------------------------------------------------------------
    | Cancel and Save Draft
    |--------------------------------------------------------------------------
    */

    cancelButton.addEventListener('click', function () {
        const confirmed = confirm(
            'Are you sure you want to cancel? '
            + 'All entered data will be discarded.'
        );

        if (confirmed) {
            window.location.href =
                "{{ route('ptj.procurement.index') }}";
        }
    });

    refreshItemNumbers();
    refreshVendorCards();
    calculateTotals();

    procurementForm.addEventListener('submit', function (event) {
        const vendorCards = document.querySelectorAll(
            '[data-vendor-card]'
        );

        if (vendorCards.length < 3) {
            event.preventDefault();
            alert('At least three vendor quotations are required.');
            return;
        }

        const total = parseFloat(estimatedAmount.value) || 0;

        if (total <= 0) {
            event.preventDefault();
            alert('Please add valid request item amounts.');
            return;
        }

        if (total > directPurchaseLimit) {
            event.preventDefault();
            alert('Amount exceeds the RM 50,000 Direct Purchase limit.');
            return;
        }

        // A Draft may be saved even if current budget is insufficient.
        // Mandatory budget checking occurs at Submit to Verifier.

        submitButton.disabled = true;
        submitButton.textContent = 'Saving Draft...';
    });
});
</script>

@endsection
