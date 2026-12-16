@extends('layouts.ucpms')

@section('title', 'Review Procurement Request - UCPMS')


@section('page-style')


    /* =========================================================
       HEADER
    ========================================================= */

    .review-header {
        margin-bottom: 24px;
        padding: 22px 24px;

        background: var(--surface);

        border: 1px solid var(--border);
        border-radius: 16px;

        box-shadow: var(--shadow);

        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 20px;
    }

    .review-header-left {
        flex: 1;
        min-width: 0;
    }

    .review-header-right {
        flex-shrink: 0;

        display: flex;
        align-items: flex-start;
        justify-content: flex-end;
    }

    .review-header-title {
        margin: 0;

        font-size: 23px;
        font-weight: 800;
        letter-spacing: -0.4px;

        color: var(--navy);
    }

    .review-header-meta {
        margin-top: 8px;

        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 10px;
    }

    .request-number {
        font-size: 12px;
        font-weight: 800;

        color: var(--primary);
    }

    .back-button {
        min-height: 42px;

        padding: 0 15px;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #ffffff;

        color: #59677c;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        font-size: 12px;
        font-weight: 700;

        transition: 0.2s ease;
    }

    .back-button:hover {
        background: var(--primary-soft);
        color: var(--primary);

        border-color: var(--primary-soft-strong);
    }

    .back-button svg {
        width: 17px;
        height: 17px;
    }


    /* =========================================================
       STATUS
    ========================================================= */

    .status-badge {
        padding: 7px 11px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border-radius: 999px;

        font-size: 11px;
        font-weight: 800;

        line-height: 1;
        white-space: nowrap;
    }

    .status-pending {
        background: var(--warning-soft);
        color: #a66a00;
    }

    .status-approved {
        background: var(--success-soft);
        color: var(--success);
    }

    .status-rejected {
        background: var(--danger-soft);
        color: var(--danger);
    }

    .status-returned {
        background: #fff0e5;
        color: #c86613;
    }


    /* =========================================================
       MAIN GRID
    ========================================================= */

    .review-grid {
        display: grid;

        grid-template-columns:
            minmax(0, 0.95fr)
            minmax(0, 1.35fr);

        gap: 22px;

        align-items: start;
    }

    .review-column {
        min-width: 0;

        display: flex;
        flex-direction: column;

        gap: 22px;
    }


    /* =========================================================
       COMMON CARD
    ========================================================= */

    .review-card {
        width: 100%;

        overflow: hidden;

        background: var(--surface);

        border: 1px solid var(--border);
        border-radius: 16px;

        box-shadow: var(--shadow);
    }

    .card-header {
        padding: 18px 20px;

        border-bottom: 1px solid var(--border);
    }

    .card-title {
        font-size: 16px;
        font-weight: 800;

        color: var(--navy);
    }

    .card-description {
        margin-top: 4px;

        font-size: 12px;
        line-height: 1.55;

        color: var(--muted);
    }

    .card-body {
        padding: 20px;
    }


    /* =========================================================
       REQUEST INFORMATION
    ========================================================= */

    .info-grid {
        display: grid;

        grid-template-columns:
            repeat(2, minmax(0, 1fr));

        gap: 18px;
    }

    .info-item {
        min-width: 0;
    }

    .info-item.full-width {
        grid-column: 1 / -1;
    }

    .info-label {
        margin-bottom: 5px;

        font-size: 11px;
        font-weight: 700;

        text-transform: uppercase;
        letter-spacing: 0.3px;

        color: var(--muted);
    }

    .info-value {
        font-size: 13px;
        font-weight: 650;

        line-height: 1.5;

        color: var(--text);

        word-break: break-word;
    }

    .description-box {
        padding: 13px 14px;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #fafbfd;

        font-size: 13px;
        line-height: 1.65;

        color: #536177;

        word-break: break-word;
    }


    /* =========================================================
       REQUEST ITEMS
    ========================================================= */

    .items-table-wrapper {
        overflow-x: auto;
    }

    .items-table {
        width: 100%;
        min-width: 560px;

        border-collapse: collapse;
    }

    .items-table th {
        padding: 11px 12px;

        background: #f8fafc;

        border-bottom: 1px solid var(--border);

        text-align: left;

        font-size: 10px;
        font-weight: 800;

        color: #768398;

        text-transform: uppercase;
    }

    .items-table td {
        padding: 12px;

        border-bottom: 1px solid #edf1f6;

        font-size: 12px;

        color: var(--text);
    }

    .items-table tbody tr:last-child td {
        border-bottom: none;
    }

    .text-right {
        text-align: right !important;
    }

    .items-total {
        padding: 15px 20px;

        background: #fafbfd;

        border-top: 1px solid var(--border);

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 15px;
    }

    .items-total-label {
        font-size: 12px;
        font-weight: 700;

        color: var(--muted);
    }

    .items-total-value {
        font-size: 15px;
        font-weight: 800;

        color: var(--navy);
    }


    /* =========================================================
       DECISION CARD
    ========================================================= */

    .decision-card .card-body {
        padding: 18px 20px;
    }

    .decision-notice {
        margin-bottom: 16px;

        padding: 12px 14px;

        border-radius: 10px;

        background: var(--primary-soft);

        color: #59677c;

        font-size: 12px;
        line-height: 1.6;
    }

    .decision-actions {
        display: grid;

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

        gap: 10px;
    }

    .decision-actions.two-actions {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .decision-button {
        width: 100%;
        min-height: 45px;

        border: none;
        border-radius: 10px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        cursor: pointer;

        font-size: 12px;
        font-weight: 800;

        transition: 0.2s ease;
    }

    .decision-button svg {
        width: 17px;
        height: 17px;
    }

    .approve-button {
        background: var(--success);
        color: #ffffff;
    }

    .approve-button:hover {
        filter: brightness(0.93);
        transform: translateY(-1px);
    }

    .reject-button {
        background: var(--danger);
        color: #ffffff;
    }

    .reject-button:hover {
        filter: brightness(0.93);
        transform: translateY(-1px);
    }

    .return-button {
        background: #667085;
        color: #ffffff;
    }

    .return-button:hover {
        background: #525d6e;
        transform: translateY(-1px);
    }


    /* =========================================================
       QUOTATIONS
    ========================================================= */

    .quotation-grid {
        display: grid;

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

        gap: 14px;
    }

    .quotation-card {
        min-width: 0;
        height: 100%;

        position: relative;

        padding: 18px;

        border: 1px solid var(--border);
        border-radius: 14px;

        background: #ffffff;

        display: flex;
        flex-direction: column;

        transition: 0.2s ease;
    }

    .quotation-card:hover {
        border-color: var(--primary-soft-strong);

        box-shadow:
            0 8px 24px rgba(31, 41, 55, 0.07);
    }

    .quotation-card.selected {
        border: 2px solid var(--primary);

        background: var(--primary-soft);
    }

    .quotation-select {
        position: absolute;

        top: 15px;
        right: 15px;
    }

    .quotation-radio {
        width: 18px;
        height: 18px;

        accent-color: var(--primary);

        cursor: pointer;
    }

    /* KJ can see, but not change, a PTJ-proposed quotation. */
    .quotation-radio:disabled {
        cursor: not-allowed;
        opacity: 0.85;
    }

    .vendor-name {
        padding-right: 28px;

        font-size: 14px;
        font-weight: 800;
        line-height: 1.4;

        color: var(--navy);

        word-break: break-word;
    }

    .quotation-reference {
        margin-top: 5px;

        font-size: 10px;
        line-height: 1.4;

        color: var(--muted);

        word-break: break-word;
    }

    .quotation-price {
        margin: 15px 0;

        font-size: 19px;
        font-weight: 850;

        color: var(--primary);
    }

    .quotation-details {
        display: flex;
        flex-direction: column;

        gap: 0;
    }

    .quotation-detail-row {
        padding: 8px 0;

        border-bottom: 1px solid #edf1f6;

        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 12px;

        font-size: 11px;
        line-height: 1.4;
    }

    .quotation-detail-row:last-child {
        border-bottom: none;
    }

    .quotation-detail-label {
        flex: 1;

        color: var(--muted);
    }

    .quotation-detail-value {
        max-width: 55%;

        text-align: right;

        font-weight: 700;

        color: var(--text);

        word-break: break-word;
    }

    .quotation-actions {
        margin-top: auto;
        padding-top: 15px;

        border-top: 1px solid var(--border);
    }

    .pdf-button {
        width: 100%;
        min-height: 39px;

        padding: 0 12px;

        border: 1px solid var(--border);
        border-radius: 9px;

        background: #f7f9fc;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        font-size: 11px;
        font-weight: 750;

        color: #526177;

        transition: 0.2s ease;
    }

    .pdf-button:hover {
        background: var(--primary-soft);
        color: var(--primary);
    }

    .pdf-button svg {
        width: 16px;
        height: 16px;
    }

    /* KJ supplier document review: reuse private document access route. */
    .kj-documents-panel {
        margin-top: 11px;
        padding: 11px;
        border: 1px solid #cbdcf5;
        border-radius: 10px;
        background: #f4f8fe;
    }

    .kj-documents-heading {
        margin-bottom: 5px;
        font-size: 11px;
        font-weight: 800;
        color: #183153;
    }

    .kj-documents-summary {
        margin-bottom: 9px;
        font-size: 10px;
        line-height: 1.55;
        color: #526579;
    }

    .kj-document-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 5px;
        padding: 8px;
        border: 1px solid #dbe5f3;
        border-radius: 7px;
        background: #ffffff;
    }

    .kj-document-label {
        flex: 1;
        min-width: 0;
        font-size: 10px;
        font-weight: 650;
        line-height: 1.45;
        color: #334155;
    }

    .kj-document-link {
        flex-shrink: 0;
        color: #1766c0;
        font-size: 10px;
        font-weight: 800;
        text-decoration: none;
    }

    .kj-document-link:hover {
        text-decoration: underline;
    }

    .kj-document-missing {
        flex-shrink: 0;
        font-size: 10px;
        font-weight: 800;
        color: #b42318;
    }

    .selected-label {
        margin-top: 12px;

        padding: 7px 10px;

        border-radius: 8px;

        background: var(--success-soft);

        color: var(--success);

        text-align: center;

        font-size: 10px;
        font-weight: 800;
    }


    /* =========================================================
       AI
    ========================================================= */

    .ai-state {
        padding: 19px;

        border: 1px dashed #d9e0ea;
        border-radius: 12px;

        background: #fafbfd;
    }

    .ai-state-title {
        display: flex;
        align-items: center;

        gap: 9px;

        font-size: 13px;
        font-weight: 800;

        color: var(--navy);
    }

    .ai-state-title svg {
        width: 20px;
        height: 20px;

        color: var(--primary);
    }

    .ai-state-description {
        margin-top: 8px;

        font-size: 12px;
        line-height: 1.6;

        color: var(--muted);
    }

    .ai-status-row {
        margin-bottom: 14px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 12px;
        flex-wrap: wrap;
    }

    .ai-status-label {
        font-size: 11px;
        font-weight: 700;

        color: var(--muted);
    }

    .ai-status-badge {
        padding: 7px 11px;

        border-radius: 999px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        font-size: 10px;
        font-weight: 800;

        line-height: 1;
    }

    .ai-status-pending {
        background: var(--warning-soft);
        color: #a66a00;
    }

    .ai-status-processing {
        background: var(--primary-soft);
        color: var(--primary);
    }

    .ai-status-completed {
        background: var(--success-soft);
        color: var(--success);
    }

    .ai-status-failed {
        background: var(--danger-soft);
        color: var(--danger);
    }

    .ai-status-timeout {
        background: #fff0e5;
        color: #c86613;
    }


    .ai-recommendation-box {
        padding: 17px;

        border: 1px solid #b9d9f5;
        border-radius: 12px;

        background: #f1f8fe;
    }

    .ai-recommendation-heading {
        margin-bottom: 12px;

        font-size: 11px;
        font-weight: 800;

        text-transform: uppercase;
        letter-spacing: 0.3px;

        color: #1976b9;
    }

    .ai-recommendation-vendor {
        font-size: 17px;
        font-weight: 850;

        color: #17324d;
    }

    .ai-recommendation-amount {
        margin-top: 4px;

        font-size: 13px;
        font-weight: 750;

        color: #1976b9;
    }

    .ai-recommendation-justification {
        margin-top: 14px;
        padding-top: 14px;

        border-top: 1px solid #cfe4f6;

        font-size: 12px;
        line-height: 1.7;

        color: #536177;
    }

    .ai-recommended-label {
        margin-top: 10px;

        padding: 7px 10px;

        border-radius: 8px;

        background: #e7f4fd;
        color: #1976b9;

        text-align: center;

        font-size: 10px;
        font-weight: 800;
    }

    .quotation-card.ai-recommended {
        border-color: #4b9bd3;
    }

    .ai-advisory-note {
        margin-top: 14px;

        padding: 11px 12px;

        border-radius: 9px;

        background: #ffffff;

        font-size: 11px;
        line-height: 1.6;

        color: var(--muted);
    }

    /* =========================================================
    AI RECOMMENDED QUOTATION
    ========================================================= */

    .quotation-card.ai-recommended {
        border-color: #4b9bd3;
    }

    .ai-recommended-label {
        margin-top: 10px;
        padding: 7px 10px;

        border-radius: 8px;

        background: #e7f4fd;
        color: #1976b9;

        text-align: center;

        font-size: 10px;
        font-weight: 800;
    }

    /* =========================================================
       PTJ PROPOSED VENDOR — KJ REVIEW
       Read-only: locks KJ selection when a PTJ proposal exists.
    ========================================================= */

    .ptj-proposal-card .card-description {
        line-height: 1.65;
    }

    .ptj-proposal-details {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .ptj-proposal-details .ptj-proposal-wide {
        grid-column: 1 / -1;
    }

    .ptj-proposal-label {
        display: block;
        margin-bottom: 6px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        color: var(--muted);
    }

    .ptj-proposal-value {
        font-size: 13px;
        font-weight: 750;
        line-height: 1.6;
        overflow-wrap: anywhere;
        color: var(--navy);
    }

    .ptj-proposal-amount {
        color: #087f69;
        font-size: 17px;
        font-weight: 850;
    }

    .ptj-proposal-justification {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        text-align: left;
        padding: 13px 15px;
        border: 1px solid #d9e9e5;
        border-radius: 10px;
        background: #f7fcfa;
        color: #425466;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.75;
    }

    .ptj-proposal-advisory {
        margin-top: 14px;
        padding: 11px 13px;
        border-radius: 9px;
        background: #eef8f5;
        color: #266857;
        font-size: 11px;
        line-height: 1.7;
    }

    .ptj-proposal-empty {
        padding: 13px 15px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #64748b;
        background: #f8fafc;
        font-size: 12px;
    }

    .quotation-card.ptj-proposed {
        outline: 2px solid #0d9488;
        outline-offset: -3px;
    }

    .quotation-card.ptj-proposed.selected {
        border-color: var(--primary);
    }

    .ptj-proposed-badge {
        margin-top: 10px;
        padding: 7px 10px;
        border-radius: 8px;
        background: #dcfce9;
        color: #047857;
        text-align: center;
        font-size: 10px;
        font-weight: 800;
    }

    @media (max-width: 520px) {
        .ptj-proposal-details {
            grid-template-columns: 1fr;
        }
        .ptj-proposal-details .ptj-proposal-wide {
            grid-column: auto;
        }
    }

    /* =========================================================
       HISTORY
    ========================================================= */

    .history-decision {
        padding: 17px;

        border: 1px solid var(--border);
        border-radius: 12px;

        background: #fafbfd;
    }

    .history-decision-row {
        margin-bottom: 13px;

        display: flex;
        justify-content: space-between;

        gap: 16px;
    }

    .history-decision-row:last-child {
        margin-bottom: 0;
    }

    .history-label {
        font-size: 11px;
        font-weight: 700;

        color: var(--muted);
    }

    .history-value {
        text-align: right;

        font-size: 12px;
        font-weight: 750;

        color: var(--text);
    }

    .history-remarks {
        margin-top: 14px;

        padding: 13px;

        border: 1px solid var(--border);
        border-radius: 9px;

        background: #ffffff;

        font-size: 12px;
        line-height: 1.6;

        color: #56647a;
    }


    /* =========================================================
       VALIDATION
    ========================================================= */

    .validation-error {
        margin-bottom: 20px;

        padding: 14px 16px;

        border: 1px solid rgba(220, 53, 69, 0.16);
        border-radius: 11px;

        background: var(--danger-soft);

        color: var(--danger);

        font-size: 12px;
        font-weight: 700;
    }


    /* =========================================================
       MODAL
    ========================================================= */

    .modal-backdrop {
        position: fixed;

        inset: 0;

        z-index: 5000;

        padding: 20px;

        background: rgba(15, 23, 42, 0.48);

        display: none;
        align-items: center;
        justify-content: center;
    }

    .modal-backdrop.open {
        display: flex;
    }

    .modal-box {
        width: 100%;
        max-width: 520px;

        overflow: hidden;

        background: #ffffff;

        border-radius: 16px;

        box-shadow:
            0 20px 60px rgba(15, 23, 42, 0.22);
    }

    .modal-header {
        padding: 20px;

        border-bottom: 1px solid var(--border);
    }

    .modal-title {
        font-size: 17px;
        font-weight: 800;

        color: var(--navy);
    }

    .modal-description {
        margin-top: 5px;

        font-size: 12px;

        color: var(--muted);
    }

    .modal-body {
        padding: 20px;
    }

    .modal-label {
        margin-bottom: 7px;

        display: block;

        font-size: 12px;
        font-weight: 750;

        color: var(--text);
    }

    .modal-textarea {
        width: 100%;
        min-height: 130px;

        padding: 12px 13px;

        border: 1px solid #dce3ed;
        border-radius: 10px;

        resize: vertical;

        outline: none;

        font-size: 13px;

        color: var(--text);
    }

    .modal-textarea:focus {
        border-color: var(--primary);

        box-shadow:
            0 0 0 3px var(--primary-soft);
    }

    .modal-footer {
        padding: 16px 20px;

        border-top: 1px solid var(--border);

        display: flex;
        justify-content: flex-end;

        gap: 9px;
    }

    .modal-button {
        min-height: 41px;

        padding: 0 15px;

        border: none;
        border-radius: 9px;

        cursor: pointer;

        font-size: 12px;
        font-weight: 800;
    }

    .modal-cancel {
        background: #f4f6f9;
        color: #667085;
    }

    .modal-reject {
        background: var(--danger);
        color: #ffffff;
    }

    .modal-return {
        background: #667085;
        color: #ffffff;
    }

    /* =========================================================
    HISTORY REMARK / REJECTION REASON
    ========================================================= */

    .history-reason-card {
        border-left: 4px solid var(--danger);
    }

    .history-reason-card.returned-reason {
        border-left-color: #d97706;
    }

    .history-reason-box {
        padding: 15px 16px;

        border: 1px solid var(--border);
        border-radius: 10px;

        background: #fafbfd;

        color: #536177;

        font-size: 13px;
        line-height: 1.7;
    }

    .history-reason-title {
        margin-bottom: 6px;

        font-size: 12px;
        font-weight: 800;

        color: var(--danger);
    }

    .returned-reason .history-reason-title {
        color: #c86613;
    }


    /* =========================================================
       RESPONSIVE
    ========================================================= */

    @media (max-width: 1250px) {

        .quotation-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 1100px) {

        .review-grid {
            grid-template-columns: 1fr;
        }

        .quotation-grid {
            grid-template-columns:
                repeat(3, minmax(0, 1fr));
        }

    }

    @media (max-width: 800px) {

        .quotation-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 700px) {

        .review-header {
            flex-direction: column;
        }

        .review-header-right {
            width: 100%;
        }

        .back-button {
            width: 100%;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .info-item.full-width {
            grid-column: auto;
        }

        .decision-actions,
        .decision-actions.two-actions {
            grid-template-columns: 1fr;
        }

        .quotation-grid {
            grid-template-columns: 1fr;
        }

    }

@endsection



@section('content')

@php

    $historyMode = $historyMode ?? false;
    $jkshBMode = $jkshBMode ?? false;
    $jkshBDecision = $jkshBDecision ?? null;

    $approvalRole = $approvalRole ?? 'kj';

    $isBendahari =
        $approvalRole === 'bendahari';

    /*
    | PTJ-proposed vendor is selected for departmental review.
    | On new requests it remains locked; historical requests may
    | retain the older manual-selection behavior.
    */
    $ptjProposedQuotation = null;

    if (!$isBendahari && $procurementRequest->proposed_quotation_id !== null) {
        $ptjProposedQuotation = $procurementRequest
            ->quotations
            ->firstWhere(
                'quotation_id',
                $procurementRequest->proposed_quotation_id
            );
    }

    $ptjProposalJustification = trim(
        (string) ($procurementRequest->selection_justification ?? '')
    );

    /*
    | If the PTJ submitted a valid proposal, KJ reviews it read-only.
    | Older pre-Verifier requests may have no proposal; retain their
    | existing manual selection behavior for compatibility.
    | Viewing the page never modifies the database.
    */
    $hasLockedPtjProposal = !$isBendahari && $ptjProposedQuotation !== null;

    $kjDefaultQuotationId = $hasLockedPtjProposal
        ? $ptjProposedQuotation->quotation_id
        : old('selected_quotation_id');


    $requestId = 'PR-' . str_pad(
        $procurementRequest->procurement_request_id,
        4,
        '0',
        STR_PAD_LEFT
    );


    $currentStatus =
        $procurementRequest->request_status;


    /*
    |--------------------------------------------------------------------------
    | Role-Based Routes
    |--------------------------------------------------------------------------
    */

    $backRoute = $historyMode
        ? (
            $isBendahari
                ? 'bendahari.approvals.history'
                : 'kj.approvals.history'
        )
        : (
            $isBendahari
                ? 'bendahari.approvals.index'
                : 'kj.approvals.index'
        );


    $approveRoute = $isBendahari
        ? 'bendahari.approvals.approve'
        : 'kj.approvals.approve';


    $rejectRoute = $isBendahari
        ? 'bendahari.approvals.reject'
        : 'kj.approvals.reject';


    /*
    |--------------------------------------------------------------------------
    | Base Status Style
    |--------------------------------------------------------------------------
    */

    $statusClass = match ($currentStatus) {

        'Approved_KJ',
        'Approved_Bendahari',
        'Approved_JKSH'
            => 'status-approved',

        'Rejected_KJ',
        'Rejected_Bendahari',
        'Rejected_JKSH'
            => 'status-rejected',

        'Pending_Edit',
        'Pending_JKSH_Correction'
            => 'status-returned',

        default
            => 'status-pending',
    };


    /*
    |--------------------------------------------------------------------------
    | User-Friendly Status Display
    |--------------------------------------------------------------------------
    */

    $displayStatusLabel =
        str_replace('_', ' ', $currentStatus);

    $displayStatusClass =
        $statusClass;


    /*
    |--------------------------------------------------------------------------
    | Bendahari Pending Status
    |--------------------------------------------------------------------------
    |
    | Approved_KJ remains the internal database status.
    | On the Bendahari review interface it means the request
    | is waiting for final Bendahari approval.
    |--------------------------------------------------------------------------
    */

    if (
        !$historyMode
        &&
        $isBendahari
        &&
        $currentStatus === 'Pending_JKSH_Verification'
    ) {

        $displayStatusLabel =
            'Pending JKSH B Verification';

        $displayStatusClass =
            'status-pending';
    }

@endphp



{{-- =========================================================
     HEADER
========================================================= --}}

<section class="review-header">

    <div class="review-header-left">

        <h1 class="review-header-title">

            {{ $historyMode
                ? 'Approval Details'
                : (
                    $isBendahari
                        ? 'JKSH B Decision Verification'
                        : 'Review Procurement Request'
                )
            }}

            — {{ $requestId }}

        </h1>


        <div class="review-header-meta">

            <span class="request-number">
                {{ $procurementRequest->request_title }}
            </span>


            <span class="status-badge {{ $displayStatusClass }}">
                {{ $displayStatusLabel }}
            </span>

        </div>

    </div>


    <div class="review-header-right">

        <a
            href="{{ route($backRoute) }}"
            class="back-button"
        >

            <svg viewBox="0 0 24 24" fill="none">

                <path
                    d="M15 6L9 12L15 18"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />

            </svg>


            {{ $historyMode
                ? 'Back to History'
                : 'Back to Pending List'
            }}

        </a>

    </div>

</section>



@if (!$isBendahari)
    @php
        $kjRoutingQuote = $procurementRequest->approved_amount
            ?? $ptjProposedQuotation?->total_amount;
        $kjRoutingCents = \App\Services\ProcurementValueClassifier::routingCents(
            $procurementRequest->estimated_amount,
            $kjRoutingQuote
        );
        $kjRoute = \App\Services\ProcurementValueClassifier::category(
            $procurementRequest->estimated_amount,
            $kjRoutingQuote
        );
    @endphp
    <div class="review-header" style="padding:14px 18px; margin-bottom:16px;" role="note">
        <div>
            <strong>System-determined procurement route:</strong>
            {{ $kjRoute === 'higher' ? 'Above RM20,000 — higher-value' : 'Up to RM20,000 — delegated' }}
            (RM {{ number_format($kjRoutingCents / 100, 2) }}).
            @if ($kjRoute === 'higher')
                KJ approval is for the departmental RQ only. Urus Setia Perolehan records the official JKSH B decision.
                Finance Officer Draft LO preparation is available only after an approved decision has been verified by Bendahari.
            @endif
        </div>
    </div>
@endif

{{-- =========================================================
     VALIDATION
========================================================= --}}

@if ($errors->any())

    <div class="validation-error">
        {{ $errors->first() }}
    </div>

@endif



{{-- =========================================================
     APPROVE FORM
========================================================= --}}

@if (!$historyMode && !$jkshBMode)

    <form
        id="approveForm"
        method="POST"
        action="{{ route(
            $approveRoute,
            $procurementRequest
        ) }}"
    >

        @csrf

        {{-- Disabled radio buttons are not submitted by browsers.
             Post the PTJ proposal as a hidden value; the controller
             independently enforces that the value cannot be changed. --}}
        @if ($hasLockedPtjProposal)
            <input
                type="hidden"
                name="selected_quotation_id"
                value="{{ $ptjProposedQuotation->quotation_id }}"
            >
        @endif

@endif



<div class="review-grid">


    {{-- =====================================================
         LEFT COLUMN
    ====================================================== --}}

    <div class="review-column">


        {{-- REQUEST INFORMATION --}}

        <section class="review-card">

            <div class="card-header">

                <div class="card-title">
                    Request Information
                </div>

                <div class="card-description">
                    Procurement request submitted by PTJ staff.
                </div>

            </div>


            <div class="card-body">

                <div class="info-grid">


                    <div class="info-item">

                        <div class="info-label">
                            Requester
                        </div>

                        <div class="info-value">
                            {{ $procurementRequest->user->user_name ?? '-' }}
                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-label">
                            Staff ID
                        </div>

                        <div class="info-value">
                            {{ $procurementRequest->user->staff_id ?? '-' }}
                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-label">
                            PTJ Department
                        </div>

                        <div class="info-value">

                            {{ $procurementRequest
                                ->ptjDepartment
                                ->department_name
                                ?? '-' }}

                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-label">
                            Date Submitted
                        </div>

                        <div class="info-value">

                            {{ optional(
                                $procurementRequest->created_at
                            )->format('d M Y, h:i A') ?? '-' }}

                        </div>

                    </div>


                    <div class="info-item full-width">

                        <div class="info-label">
                            Request Description
                        </div>

                        <div class="description-box">

                            {{ $procurementRequest->request_description
                                ?: 'No description provided.' }}

                        </div>

                    </div>


                </div>

            </div>

        </section>



        {{-- REQUEST ITEMS --}}

        <section class="review-card">

            <div class="card-header">

                <div class="card-title">
                    Request Items
                </div>

                <div class="card-description">
                    Itemized procurement details submitted by PTJ.
                </div>

            </div>


            <div class="items-table-wrapper">

                <table class="items-table">

                    <thead>

                        <tr>

                            <th>#</th>
                            <th>Item</th>

                            <th class="text-right">
                                Quantity
                            </th>

                            <th class="text-right">
                                Unit Price
                            </th>

                            <th class="text-right">
                                Subtotal
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($procurementRequest->items as $item)

                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    {{ $item->item_name }}
                                </td>

                                <td class="text-right">
                                    {{ $item->quantity }}
                                </td>

                                <td class="text-right">

                                    RM
                                    {{ number_format(
                                        (float) $item->unit_price,
                                        2
                                    ) }}

                                </td>

                                <td class="text-right">

                                    RM
                                    {{ number_format(
                                        (float) $item->total_price,
                                        2
                                    ) }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            <div class="items-total">

                <span class="items-total-label">
                    Estimated Amount
                </span>

                <span class="items-total-value">

                    RM
                    {{ number_format(
                        (float)
                        $procurementRequest->estimated_amount,
                        2
                    ) }}

                </span>

            </div>

        </section>



        {{-- =====================================================
             PTJ VENDOR PROPOSAL — KJ ONLY
             Displayed independently from Gemini and KJ decision.
        ====================================================== --}}

        @if (!$isBendahari)

            <section class="review-card ptj-proposal-card">

                <div class="card-header">
                    <div class="card-title">PTJ Vendor Proposal</div>
                    <div class="card-description">
                        Review the vendor proposed by PTJ and the written justification.
                        This is not the KJ's approval decision.
                    </div>
                </div>

                <div class="card-body">

                    @if ($ptjProposedQuotation)

                        <div class="ptj-proposal-details">

                            <div>
                                <span class="ptj-proposal-label">Proposed Vendor</span>
                                <div class="ptj-proposal-value">
                                    {{ $ptjProposedQuotation->vendor?->company_name ?? 'Vendor' }}
                                </div>
                            </div>

                            <div>
                                <span class="ptj-proposal-label">Quotation Amount</span>
                                <div class="ptj-proposal-amount">
                                    RM {{ number_format((float) $ptjProposedQuotation->total_amount, 2) }}
                                </div>
                            </div>

                            <div class="ptj-proposal-wide">
                                <span class="ptj-proposal-label">PTJ Selection Justification</span>
                                <div class="ptj-proposal-justification">{{ $ptjProposalJustification !== '' ? $ptjProposalJustification : 'No justification recorded.' }}</div>
                            </div>

                        </div>

                        @if (!$historyMode)
                            <div class="ptj-proposal-advisory">
                                PTJ's proposed quotation is fixed for this review.
                                Compare it with the other quotations and Gemini's
                                advisory recommendation. Approve it if acceptable;
                                otherwise return the request to PTJ for correction
                                or reject the request.
                            </div>
                        @endif

                    @else
                        <div class="ptj-proposal-empty">
                            No PTJ vendor proposal is recorded for this request.
                        </div>
                    @endif

                </div>

            </section>

        @endif

        {{-- JKSH B mode reuses this existing shared approvalDetails page.
             No direct Bendahari RQ approve/reject operation is available. --}}
        @if ($jkshBMode && $isBendahari && $jkshBDecision)
            <section class="review-card" id="jksh-decision">
                <div class="card-header">
                    <div class="card-title">Official JKSH B Committee Decision</div>
                    <div class="card-description">Recorded by Urus Setia Perolehan. Bendahari reviews evidence independently; this is not an LO approval.</div>
                </div>
                <div class="card-body">
                    <div class="history-decision">
                        <div class="history-decision-row"><span class="history-label">Committee Outcome</span><span class="history-value">{{ $jkshBDecision->committee_decision }}</span></div>
                        <div class="history-decision-row"><span class="history-label">Reference</span><span class="history-value">{{ $jkshBDecision->decision_reference }}</span></div>
                        <div class="history-decision-row"><span class="history-label">Decision Date</span><span class="history-value">{{ optional($jkshBDecision->decision_date)->format('d M Y') ?? '-' }}</span></div>
                        <div class="history-decision-row"><span class="history-label">Recorded By</span><span class="history-value">{{ $jkshBDecision->recorder?->user_name ?? '-' }}</span></div>
                        <div class="history-decision-row"><span class="history-label">{{ $jkshBDecision->verification_status === 'Verified' && $jkshBDecision->committee_decision === 'Approved' ? 'Final JKSH B-approved Vendor' : 'KJ-selected Vendor' }}</span><span class="history-value">{{ $procurementRequest->selectedQuotation?->vendor?->company_name ?? '-' }} (RM {{ number_format((float)$procurementRequest->approved_amount, 2) }})</span></div>
                        <div class="history-decision-row"><span class="history-label">Official Committee-selected Vendor</span><span class="history-value">{{ $jkshBDecision->selectedQuotation?->vendor?->company_name ?? 'Not applicable' }} @if($jkshBDecision->selectedQuotation) (RM {{ number_format((float)$jkshBDecision->selectedQuotation->total_amount, 2) }}) @endif</span></div>
                        @if($jkshBDecision->verification_status === 'Verified' && $jkshBDecision->committee_decision === 'Approved')
                            <p style="font-size:12px;color:#64748b;">The earlier KJ selection remains recorded in the procurement audit history. The final quotation shown above is the verified committee choice.</p>
                        @endif
                        <div class="history-decision-row"><span class="history-label">Verification Status</span><span class="history-value">{{ $jkshBDecision->verification_status }}</span></div>
                    </div>
                    <p style="margin-top:14px; margin-bottom:12px"><strong>Recorded justification/notes:</strong> {{ $jkshBDecision->decision_remarks }}</p>
                    <a class="back-button" target="_blank" rel="noopener noreferrer" href="{{ route('jksh-b.documents.evidence', $procurementRequest) }}">Open Official JKSH B Evidence (PDF)</a>
                    @if($jkshBDecision->verification_remarks)
                        <p style="margin-top:12px"><strong>Verification/return remarks:</strong> {{ $jkshBDecision->verification_remarks }}</p>
                    @endif
                    @if ($historyMode)
                        <p style="margin-top:14px">Verified by {{ $jkshBDecision->verifier?->user_name ?? 'Bendahari' }} on {{ optional($jkshBDecision->verified_at)->format('d M Y, h:i A') ?? '-' }}. Read-only history.</p>
                    @else
                        <p style="margin-top:14px"><strong>Verification rule:</strong> Review the committee reference, selected quotation and signed supporting PDF before choosing an action.</p>
                        <form method="POST" action="{{ route('bendahari.approvals.jksh.verify', $procurementRequest) }}" onsubmit="return confirm('Verify the official JKSH B record? This does not approve an LO.')" style="margin-top:16px">
                            @csrf
                            <button type="submit" class="decision-button approve-button">Verify JKSH B Decision</button>
                        </form>
                        <form method="POST" action="{{ route('bendahari.approvals.jksh.return', $procurementRequest) }}" style="margin-top:22px">
                            @csrf
                            <label for="jkshCorrectionReason" class="modal-label">Return to Urus Setia for correction</label>
                            <textarea id="jkshCorrectionReason" name="verification_remarks" class="modal-textarea" minlength="5" maxlength="5000" required placeholder="Describe the discrepancy in the JKSH B record or evidence...">{{ old('verification_remarks') }}</textarea>
                            <button type="submit" class="decision-button return-button" onclick="return confirm('Return this JKSH B record to Urus Setia for correction?')">Return for Correction</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        {{-- DECISION --}}

        @if (!$jkshBMode)
        <section class="review-card decision-card">

            <div class="card-header">

                <div class="card-title">

                    @if ($historyMode)

                        {{ $isBendahari
                            ? 'Bendahari Decision Record'
                            : 'KJ Decision Record'
                        }}

                    @else

                        {{ $isBendahari
                            ? 'Submit Bendahari Decision'
                            : 'Submit KJ Decision'
                        }}

                    @endif

                </div>


                <div class="card-description">

                    @if ($historyMode)

                        Recorded decision made for this procurement request.

                    @elseif ($isBendahari)

                        Review the quotation selected by KJ and submit the final Bendahari decision.

                    @else

                        @if ($hasLockedPtjProposal)
                            PTJ's proposed vendor is shown for review only.
                            KJ can approve, reject, or return the request for correction,
                            but cannot change the proposed quotation.
                        @else
                            Select a quotation to approve this earlier request.
                        @endif

                    @endif

                </div>

            </div>


            <div class="card-body">

                {{-- =====================================================
                    HISTORY MODE - READ ONLY
                ====================================================== --}}

                @if ($historyMode)

                    <div class="history-decision">

                        <div class="history-decision-row">

                            <span class="history-label">
                                Decision
                            </span>

                            <span class="history-value">
                                {{ $approvalRecord->decision }}
                            </span>

                        </div>


                        <div class="history-decision-row">

                            <span class="history-label">
                                Approval Stage
                            </span>

                            <span class="history-value">
                                {{ $approvalRecord->approval_stage }}
                            </span>

                        </div>


                        <div class="history-decision-row">

                            <span class="history-label">
                                Decision Date
                            </span>

                            <span class="history-value">

                                {{ optional(
                                    $approvalRecord->created_at
                                )->format('d M Y, h:i A') ?? '-' }}

                            </span>

                        </div>

                    </div>


                {{-- =====================================================
                    ACTIVE APPROVAL MODE
                ====================================================== --}}

                @else

                    <div class="decision-notice">

                        @if ($isBendahari)

                            KJ has already selected the winning quotation.
                            Approving this request will provide final
                            Bendahari approval and confirm the procurement
                            for the next Active Order stage.

                        @else

                            @if ($hasLockedPtjProposal)
                                
                            Approving this request confirms the PTJ-proposed quotation for departmental RQ approval.

                            For a routing amount up to RM20,000, the request can proceed to Finance Officer Draft LO preparation.

                            For a routing amount above RM20,000, Urus Setia Perolehan records the official JKSH B decision. Draft LO preparation requires an approved decision verified by Bendahari.

                            To request a different vendor, return the request to PTJ for correction.

                            @else
                                Approving this request confirms the selected quotation.
                                The procurement route is determined by the higher of the estimated amount and the selected quotation amount.
                                Eligible lower-value requests proceed to Finance Officer Draft LO preparation; higher-value requests require the official JKSH B decision recorded by Urus Setia Perolehan and verified by Bendahari before Draft LO preparation.
                            @endif

                        @endif

                    </div>


                    <div
                        class="
                            decision-actions
                            {{ $isBendahari ? 'two-actions' : '' }}
                        "
                    >

                        {{-- KJ ONLY: RETURN FOR EDIT --}}
                        @if (!$isBendahari)

                            <button
                                type="button"
                                class="decision-button return-button"
                                onclick="openReturnModal()"
                            >

                                <svg viewBox="0 0 24 24" fill="none">

                                    <path
                                        d="M9 7L4 12L9 17"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                    />

                                    <path
                                        d="M5 12H14C17 12 19 14 19 17"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                    />

                                </svg>

                                Return for Edit

                            </button>

                        @endif


                        {{-- REJECT --}}
                        <button
                            type="button"
                            class="decision-button reject-button"
                            onclick="openRejectModal()"
                        >

                            <svg viewBox="0 0 24 24" fill="none">

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                />

                                <path
                                    d="M9 9L15 15M15 9L9 15"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                />

                            </svg>

                            Reject

                        </button>


                        {{-- APPROVE --}}
                        <button
                            type="submit"
                            class="decision-button approve-button"
                            onclick="return confirmApproval(event)"
                        >

                            <svg viewBox="0 0 24 24" fill="none">

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                />

                                <path
                                    d="M8 12L11 15L16 9"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                            </svg>


                            {{ $isBendahari
                                ? 'Approve Request'
                                : ($hasLockedPtjProposal ? 'Approve PTJ Proposal' : 'Approve Selected')
                            }}

                        </button>

                    </div>

                @endif

            </div>

        </section>
        @endif


    </div>



    {{-- =====================================================
         RIGHT COLUMN
    ====================================================== --}}

    <div class="review-column">


        {{-- VENDOR QUOTATIONS --}}

        <section class="review-card">

            <div class="card-header">

                <div class="card-title">
                    Vendor Quotation Comparison
                </div>


                <div class="card-description">

                    @if ($jkshBMode && $isBendahari && $jkshBDecision)

                        Review all submitted quotations. For a verified Approved decision,
                        the highlighted quotation is the final JKSH B-approved selection,
                        which may differ from KJ's earlier selection.

                    @elseif ($historyMode)

                        Quotations submitted for this procurement request.

                    @elseif ($isBendahari)

                        Review all submitted quotations.
                        The quotation selected by KJ is highlighted.

                    @else

                        @if ($hasLockedPtjProposal)
                            The PTJ-proposed quotation is marked read-only.
                            Compare all quotations and Gemini's advisory recommendation.
                            If the proposal is unsuitable, return the request for correction.
                        @else
                            Review all quotations and select one for this earlier request.
                        @endif

                    @endif

                </div>

            </div>


            <div class="card-body">

                <div class="quotation-grid">


                    @forelse (
                        $procurementRequest->quotations
                        as $quotation
                    )


                        @php

                            /*
                            |--------------------------------------------------------------------------
                            | KJ / Bendahari Selected Quotation
                            |--------------------------------------------------------------------------
                            */

                            $isSelected =
                                (int)
                                $procurementRequest
                                    ->selected_quotation_id
                                ===
                                (int)
                                $quotation->quotation_id;


                            /*
                            |--------------------------------------------------------------------------
                            | AI Recommended Quotation
                            |--------------------------------------------------------------------------
                            |
                            | This ONLY highlights the AI recommendation visually.
                            |
                            | It does NOT:
                            | - select the KJ radio button
                            | - update selected_quotation_id
                            | - approve the request
                            |
                            */

                            $aiRecommendation =
                                $procurementRequest->aiRecommendation;


                            $isAiRecommended =
                                $aiRecommendation
                                &&
                                $aiRecommendation->api_status === 'Completed'
                                &&
                                $aiRecommendation->recommended_quotation_id !== null
                                &&
                                (int) $aiRecommendation->recommended_quotation_id
                                    === (int) $quotation->quotation_id;

                            $isPtjProposed =
                                !$isBendahari
                                && $procurementRequest->proposed_quotation_id !== null
                                && (int) $procurementRequest->proposed_quotation_id
                                    === (int) $quotation->quotation_id;

                            $isKjDefaultSelected =
                                !$historyMode
                                && !$isBendahari
                                && $kjDefaultQuotationId !== null
                                && (int) $kjDefaultQuotationId
                                    === (int) $quotation->quotation_id;

                        @endphp


                        <div
                            id="quotation-card-{{ $quotation->quotation_id }}"
                            class="
                                quotation-card
                                {{ ($isBendahari || $historyMode) ? ($isSelected ? 'selected' : '') : ($isKjDefaultSelected ? 'selected' : '') }}
                                {{ $isAiRecommended ? 'ai-recommended' : '' }}
                                {{ $isPtjProposed ? 'ptj-proposed' : '' }}
                            "
                        >


                            @if (
                                !$historyMode
                                &&
                                !$isBendahari
                            )

                                <div class="quotation-select">

                                    <input
                                        type="radio"
                                        name="selected_quotation_id"
                                        value="{{ $quotation->quotation_id }}"
                                        class="quotation-radio"
                                        id="quotation-{{ $quotation->quotation_id }}"
                                        {{ $isKjDefaultSelected ? 'checked' : '' }}
                                        {{ $hasLockedPtjProposal ? 'disabled' : '' }}
                                        @if (!$hasLockedPtjProposal)
                                            onchange="selectQuotation({{ $quotation->quotation_id }})"
                                        @endif
                                    >

                                </div>

                            @endif


                            <div class="vendor-name">

                                {{ $quotation
                                    ->vendor
                                    ->company_name
                                    ?? 'Vendor'
                                }}

                            </div>


                            <div class="quotation-reference">

                                Ref:
                                {{ $quotation
                                    ->quotation_reference_number
                                    ?? '-'
                                }}

                            </div>


                            <div class="quotation-price">

                                RM
                                {{ number_format(
                                    (float)
                                    $quotation->total_amount,
                                    2
                                ) }}

                            </div>


                            <div class="quotation-details">


                                <div class="quotation-detail-row">

                                    <span class="quotation-detail-label">
                                        Quotation Date
                                    </span>

                                    <span class="quotation-detail-value">

                                        {{ optional(
                                            $quotation->quotation_date
                                        )->format('d M Y') ?? '-' }}

                                    </span>

                                </div>


                                <div class="quotation-detail-row">

                                    <span class="quotation-detail-label">
                                        Warranty
                                    </span>

                                    <span class="quotation-detail-value">

                                        {{ $quotation->warranty_period !== null
                                            ? $quotation->warranty_period . ' months'
                                            : '-'
                                        }}

                                    </span>

                                </div>


                                <div class="quotation-detail-row">

                                    <span class="quotation-detail-label">
                                        Delivery
                                    </span>

                                    <span class="quotation-detail-value">

                                        {{ $quotation->delivery_lead_time !== null
                                            ? $quotation->delivery_lead_time . ' days'
                                            : '-'
                                        }}

                                    </span>

                                </div>


                                <div class="quotation-detail-row">

                                    <span class="quotation-detail-label">
                                        Payment Terms
                                    </span>

                                    <span class="quotation-detail-value">

                                        {{ $quotation->payment_terms ?: '-' }}

                                    </span>

                                </div>


                            </div>


                            <div class="quotation-actions">

                                <a
                                    href="{{ asset(
                                        'storage/'
                                        .
                                        $quotation->quotation_file_path
                                    ) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="pdf-button"
                                >

                                    <svg viewBox="0 0 24 24" fill="none">

                                        <path
                                            d="M7 3H14L19 8V21H7V3Z"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                        />

                                        <path
                                            d="M14 3V8H19"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                        />

                                        <path
                                            d="M9 14H17M9 17H15"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                        />

                                    </svg>

                                    View Quotation PDF

                                </a>

                            </div>

                            {{-- KJ document review: only show links to authorized KJ users.
                                 Bendahari uses this shared view but is not authorized
                                 by SupportingDocumentController for these private files. --}}
                            @if (!$isBendahari)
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

                                @if ($kjRoute === 'higher' || $uploadedDocumentCount > 0)
                                    <div class="kj-documents-panel">
                                        <div class="kj-documents-heading">
                                            Supplier Supporting Documents
                                        </div>
                                        <div class="kj-documents-summary">
                                            {{ $uploadedDocumentCount }} of 3 PDF paths recorded.
                                            Review each available document before making the KJ decision.
                                        </div>

                                        @foreach ($supplierDocuments as $documentType => $documentInfo)
                                            <div class="kj-document-row">
                                                <span class="kj-document-label">
                                                    {{ $documentInfo['label'] }}
                                                </span>

                                                @if (filled($documentInfo['path']))
                                                    <a
                                                        href="{{ route('procurement.supporting-document.show', [
                                                            'vendorQuotation' => $quotation->quotation_id,
                                                            'document' => $documentType,
                                                        ]) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="kj-document-link"
                                                        aria-label="View {{ $documentInfo['label'] }} for {{ $quotation->vendor?->company_name ?? 'vendor' }}"
                                                    >
                                                        View PDF
                                                    </a>
                                                @else
                                                    <span class="kj-document-missing">Missing</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endif

                            @if ($isPtjProposed)

                                <div class="ptj-proposed-badge">
                                    PTJ Proposed Vendor
                                </div>

                            @endif


                            @if ($isAiRecommended)

                                <div class="ai-recommended-label">
                                    AI Recommended Best Value
                                </div>

                            @endif


                            @if ($isSelected)

                                <div class="selected-label">

                                    @if ($jkshBMode && $jkshBDecision)
                                        {{ $jkshBDecision->committee_decision === 'Approved'
                                            && $jkshBDecision->verification_status === 'Verified'
                                            ? 'Final Selection — Approved by JKSH B'
                                            : 'KJ-Selected Quotation' }}
                                    @elseif ($isBendahari)
                                        Selected & Approved by KJ
                                    @else
                                        Selected Quotation
                                    @endif

                                </div>

                            @endif


                        </div>


                    @empty


                        <div class="ai-state">

                            <div class="ai-state-title">
                                No quotations found
                            </div>

                            <div class="ai-state-description">
                                This request does not contain vendor quotations.
                            </div>

                        </div>


                    @endforelse


                </div>

            </div>

        </section>



        {{-- =========================================================
            AI EVALUATION
        ========================================================= --}}

        <section class="review-card">

            <div class="card-header">

                <div class="card-title">
                    AI Quotation Evaluation
                </div>

                <div class="card-description">
                    AI-assisted Best Value for Money recommendation
                    to support the approval review.
                </div>

            </div>


            <div class="card-body">

                @php

                    /*
                    |--------------------------------------------------------------------------
                    | Current AI Evaluation
                    |--------------------------------------------------------------------------
                    */

                    $aiRecommendation =
                        $procurementRequest->aiRecommendation;


                    /*
                    |--------------------------------------------------------------------------
                    | Resolve Recommended Quotation Locally
                    |--------------------------------------------------------------------------
                    |
                    | Gemini only receives anonymous Vendor A / B / C...
                    |
                    | recommended_quotation_id is mapped back to the actual
                    | quotation inside UCPMS. Therefore, the real vendor name
                    | shown below never needs to be sent to Gemini.
                    |
                    */

                    $recommendedQuotation = null;


                    if (
                        $aiRecommendation
                        &&
                        $aiRecommendation->recommended_quotation_id
                    ) {

                        $recommendedQuotation =
                            $procurementRequest
                                ->quotations
                                ->firstWhere(
                                    'quotation_id',
                                    $aiRecommendation
                                        ->recommended_quotation_id
                                );
                    }


                    $aiStatus =
                        $aiRecommendation?->api_status;

                    
                    /*
                    |--------------------------------------------------------------------------
                    | Convert Anonymous AI Vendor Codes to Local Vendor Names
                    |--------------------------------------------------------------------------
                    |
                    | Gemini receives:
                    | Vendor A, Vendor B, Vendor C...
                    |
                    | The KJ should see:
                    | Actual vendor company names.
                    |
                    | The mapping follows the SAME quotation_id order used by
                    | AiEvaluationService when anonymising vendors.
                    |
                    */

                    $displayJustification =
                        $aiRecommendation?->justification_text;


                    /*
                    | Convert index:
                    | 0 -> A
                    | 1 -> B
                    | ...
                    | 25 -> Z
                    | 26 -> AA
                    */
                    $indexToLetters = function (int $index): string {

                        $letters = '';

                        $index++;

                        while ($index > 0) {

                            $index--;

                            $letters =
                                chr(65 + ($index % 26))
                                . $letters;

                            $index =
                                intdiv($index, 26);
                        }

                        return $letters;
                    };


                    /*
                    | Build the exact same anonymous mapping used by Gemini.
                    */
                    $vendorDisplayMap = [];

                    $quotationsForAiMapping =
                        $procurementRequest
                            ->quotations
                            ->sortBy('quotation_id')
                            ->values();


                    foreach (
                        $quotationsForAiMapping
                        as $index => $quotation
                    ) {

                        $vendorCode =
                            'Vendor '
                            . $indexToLetters($index);

                        $vendorDisplayMap[$vendorCode] =
                            $quotation->vendor?->company_name
                            ?? $vendorCode;
                    }


                    /*
                    | Replace only the user-facing copy.
                    |
                    | Example:
                    | Vendor C -> Smart Vision Enterprise
                    |
                    | Raw database justification remains unchanged.
                    */
                    if ($displayJustification) {

                        $displayJustification =
                            preg_replace_callback(
                                '/\bVendor [A-Z]+\b/',
                                function ($matches) use ($vendorDisplayMap) {

                                    return $vendorDisplayMap[$matches[0]]
                                        ?? $matches[0];
                                },
                                $displayJustification
                            );
                    }

                @endphp



                {{-- =====================================================
                    NO AI RECORD
                ====================================================== --}}

                @if (!$aiRecommendation)

                    <div class="ai-state">

                        <div class="ai-state-title">

                            <svg viewBox="0 0 24 24" fill="none">

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="9"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                />

                                <path
                                    d="M12 8V12M12 16H12.01"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                />

                            </svg>

                            AI Evaluation Not Available

                        </div>


                        <div class="ai-state-description">

                            No AI evaluation record is currently available
                            for this procurement request.

                            Manual quotation review and approval remain available.

                        </div>

                    </div>



                {{-- =====================================================
                    PENDING
                ====================================================== --}}

                @elseif ($aiStatus === 'Pending')

                    <div class="ai-status-row">

                        <span class="ai-status-label">
                            Evaluation Status
                        </span>

                        <span class="ai-status-badge ai-status-pending">
                            Pending Evaluation
                        </span>

                    </div>


                    <div class="ai-state">

                        <div class="ai-state-title">
                            AI Evaluation Pending
                        </div>

                        <div class="ai-state-description">

                            The quotation evaluation has been queued
                            and is waiting to be processed.

                            You may continue reviewing the quotations manually
                            or refresh this page later to view the recommendation.

                        </div>

                    </div>



                {{-- =====================================================
                    PROCESSING
                ====================================================== --}}

                @elseif ($aiStatus === 'Processing')

                    <div class="ai-status-row">

                        <span class="ai-status-label">
                            Evaluation Status
                        </span>

                        <span class="ai-status-badge ai-status-processing">
                            AI Evaluation in Progress
                        </span>

                    </div>


                    <div class="ai-state">

                        <div class="ai-state-title">
                            Evaluating Quotations
                        </div>

                        <div class="ai-state-description">

                            UCPMS is currently evaluating the submitted
                            quotations using the AI-assisted Best Value process.

                            Manual review remains available while the
                            evaluation is processing.

                        </div>

                    </div>



                {{-- =====================================================
                    COMPLETED
                ====================================================== --}}

                @elseif ($aiStatus === 'Completed')

                    <div class="ai-status-row">

                        <span class="ai-status-label">
                            Evaluation Status
                        </span>

                        <span class="ai-status-badge ai-status-completed">
                            Evaluation Completed
                        </span>

                    </div>


                    @if ($recommendedQuotation)

                        <div class="ai-recommendation-box">

                            <div class="ai-recommendation-heading">
                                Recommended Best Value Quotation
                            </div>


                            <div class="ai-recommendation-vendor">

                                {{ $recommendedQuotation
                                    ->vendor
                                    ->company_name
                                    ?? 'Vendor'
                                }}

                            </div>


                            <div class="ai-recommendation-amount">

                                RM
                                {{ number_format(
                                    (float)
                                    $recommendedQuotation->total_amount,
                                    2
                                ) }}

                            </div>


                            <div class="ai-recommendation-justification">

                                {{ $displayJustification
                                    ?: 'No recommendation explanation was provided.'
                                }}

                            </div>


                            <div class="ai-advisory-note">

                                This recommendation is advisory only.
                                @if ($jkshBMode && $isBendahari)
                                    KJ reviews the departmental proposal; JKSH B makes
                                    the official committee decision for this higher-value
                                    request. AI does not approve or select the vendor.
                                @elseif ($isBendahari)
                                    The designated approving officer makes the procurement
                                    decision; AI does not authorize a request.
                                @else
                                    Ketua Jabatan is responsible for the departmental
                                    procurement approval decision. AI does not approve the request.
                                @endif

                            </div>

                        </div>


                    @else

                        <div class="ai-state">

                            <div class="ai-state-title">
                                Recommendation Record Unavailable
                            </div>

                            <div class="ai-state-description">

                                The AI evaluation is marked as completed,
                                but the recommended quotation could not
                                be matched to the current quotation records.

                                Please continue with manual review.

                            </div>

                        </div>

                    @endif



                {{-- =====================================================
                    FAILED
                ====================================================== --}}

                @elseif ($aiStatus === 'Failed')

                    <div class="ai-status-row">

                        <span class="ai-status-label">
                            Evaluation Status
                        </span>

                        <span class="ai-status-badge ai-status-failed">
                            AI Evaluation Failed
                        </span>

                    </div>


                    <div class="ai-state">

                        <div class="ai-state-title">
                            AI Recommendation Unavailable
                        </div>

                        <div class="ai-state-description">

                            The AI evaluation could not be completed.

                            This does not block the approval process.
                            Please review all submitted quotations manually
                            and proceed with your decision.

                        </div>

                    </div>



                {{-- =====================================================
                    TIMEOUT
                ====================================================== --}}

                @elseif ($aiStatus === 'Timeout')

                    <div class="ai-status-row">

                        <span class="ai-status-label">
                            Evaluation Status
                        </span>

                        <span class="ai-status-badge ai-status-timeout">
                            AI Evaluation Timeout
                        </span>

                    </div>


                    <div class="ai-state">

                        <div class="ai-state-title">
                            AI Evaluation Timed Out
                        </div>

                        <div class="ai-state-description">

                            The external AI service did not respond within
                            the configured evaluation time.

                            Manual quotation review remains fully available
                            and the approval process can continue normally.

                        </div>

                    </div>



                {{-- =====================================================
                    UNKNOWN STATUS SAFEGUARD
                ====================================================== --}}

                @else

                    <div class="ai-state">

                        <div class="ai-state-title">
                            AI Evaluation Status Unavailable
                        </div>

                        <div class="ai-state-description">

                            The current AI evaluation status could not
                            be displayed.

                            Please continue with manual quotation review.

                        </div>

                    </div>

                @endif

            </div>

        </section>

        {{-- =================================================
                HISTORY REJECTION / RETURN REASON
            ================================================== --}}

            @if (
                $historyMode
                && !$jkshBMode
                &&
                !empty($approvalRecord->remarks)
                &&
                in_array(
                    $approvalRecord->decision,
                    ['Rejected', 'Returned'],
                    true
                )
            )

                @php

                    $isReturnedDecision =
                        $approvalRecord->decision === 'Returned';

                @endphp


                <section
                    class="
                        review-card
                        history-reason-card
                        {{ $isReturnedDecision ? 'returned-reason' : '' }}
                    "
                >

                    <div class="card-header">

                        <div class="card-title">

                            {{ $isReturnedDecision
                                ? 'Required Amendment'
                                : 'Rejection Reason'
                            }}

                        </div>


                        <div class="card-description">

                            @if ($isReturnedDecision)

                                Changes requested from the PTJ staff before
                                this procurement request can be resubmitted.

                            @else

                                Reason provided when this procurement request
                                was rejected at the
                                {{ $approvalRecord->approval_stage }} approval stage.

                            @endif

                        </div>

                    </div>


                    <div class="card-body">

                        <div class="history-reason-box">

                            <div class="history-reason-title">

                                {{ $isReturnedDecision
                                    ? 'Amendment Required'
                                    : 'Reason for Rejection'
                                }}

                            </div>


                            {{ $approvalRecord->remarks }}

                        </div>

                    </div>

                </section>

            @endif


    </div>


</div>



@if (!$historyMode && !$jkshBMode)

    </form>

@endif



{{-- =========================================================
     MODALS
========================================================= --}}

@if (!$historyMode && !$jkshBMode)


    {{-- REJECT MODAL --}}

    <div
        class="modal-backdrop"
        id="rejectModal"
    >

        <div class="modal-box">

            <div class="modal-header">

                <div class="modal-title">
                    Reject Procurement Request
                </div>

                <div class="modal-description">
                    Please provide the reason for rejecting this request.
                </div>

            </div>


            <form
                method="POST"
                action="{{ route(
                    $rejectRoute,
                    $procurementRequest
                ) }}"
            >

                @csrf


                <div class="modal-body">

                    <label
                        for="rejectRemarks"
                        class="modal-label"
                    >
                        Rejection Reason
                    </label>


                    <textarea
                        id="rejectRemarks"
                        name="remarks"
                        class="modal-textarea"
                        maxlength="2000"
                        required
                        placeholder="Enter the reason for rejection..."
                    ></textarea>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="modal-button modal-cancel"
                        onclick="closeRejectModal()"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        class="modal-button modal-reject"
                    >
                        Confirm Reject
                    </button>

                </div>

            </form>

        </div>

    </div>



    {{-- RETURN FOR EDIT MODAL - KJ ONLY --}}

    @if (!$isBendahari)

        <div
            class="modal-backdrop"
            id="returnModal"
        >

            <div class="modal-box">

                <div class="modal-header">

                    <div class="modal-title">
                        Return Request for Amendment
                    </div>

                    <div class="modal-description">
                        Describe the changes required from the PTJ staff.
                    </div>

                </div>


                <form
                    method="POST"
                    action="{{ route(
                        'kj.approvals.return-edit',
                        $procurementRequest
                    ) }}"
                >

                    @csrf


                    <div class="modal-body">

                        <label
                            for="returnRemarks"
                            class="modal-label"
                        >
                            Required Amendment
                        </label>


                        <textarea
                            id="returnRemarks"
                            name="remarks"
                            class="modal-textarea"
                            maxlength="2000"
                            required
                            placeholder="Enter the corrections or amendments required..."
                        ></textarea>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="modal-button modal-cancel"
                            onclick="closeReturnModal()"
                        >
                            Cancel
                        </button>


                        <button
                            type="submit"
                            class="modal-button modal-return"
                        >
                            Return to PTJ
                        </button>

                    </div>

                </form>

            </div>

        </div>

    @endif


@endif


@endsection



@section('page-script')

@if (!$historyMode && !$jkshBMode)

<script>

    function selectQuotation(quotationId) {

        document
            .querySelectorAll('.quotation-card')
            .forEach(function (card) {

                card.classList.remove('selected');

            });


        const selectedCard =
            document.getElementById(
                'quotation-card-' + quotationId
            );


        if (selectedCard) {

            selectedCard.classList.add('selected');

        }

    }


    function confirmApproval(event) {

        const isBendahari =
            @json($isBendahari);


        if (!isBendahari) {

            const proposalLocked = @json($hasLockedPtjProposal);

            const selectedQuotation = proposalLocked
                ? document.querySelector('input[type="hidden"][name="selected_quotation_id"]')
                : document.querySelector('input[type="radio"][name="selected_quotation_id"]:checked');


            if (!selectedQuotation) {

                event.preventDefault();

                alert(
                    'Please select a vendor quotation before approving.'
                );

                return false;

            }


            return confirm(
                proposalLocked
                    ? 'Approve the PTJ-proposed quotation for departmental RQ approval?'
                    : 'Approve this procurement request using the selected vendor quotation?'
            );

        }


        return confirm(
            'Give final Bendahari approval for this procurement request?'
        );

    }


    function openRejectModal() {

        document
            .getElementById('rejectModal')
            ?.classList
            .add('open');

    }


    function closeRejectModal() {

        document
            .getElementById('rejectModal')
            ?.classList
            .remove('open');

    }


    function openReturnModal() {

        document
            .getElementById('returnModal')
            ?.classList
            .add('open');

    }


    function closeReturnModal() {

        document
            .getElementById('returnModal')
            ?.classList
            .remove('open');

    }


    document
        .getElementById('rejectModal')
        ?.addEventListener(
            'click',
            function (event) {

                if (event.target === this) {

                    closeRejectModal();

                }

            }
        );


    document
        .getElementById('returnModal')
        ?.addEventListener(
            'click',
            function (event) {

                if (event.target === this) {

                    closeReturnModal();

                }

            }
        );


    document.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                closeRejectModal();
                closeReturnModal();

            }

        }
    );

</script>

@endif

@endsection