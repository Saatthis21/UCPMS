@extends('layouts.ucpms')

@section('title', 'JKSH B Decision Review')

@section('page-style')
.jksh-wrap { max-width: 1050px; margin: 0 auto 30px; }
.jksh-heading { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:20px; }
.jksh-heading h1 { font-size:25px; font-weight:800; margin:0; color:var(--navy); }
.jksh-panel { border:1px solid #e5e9f0; background:#fff; border-radius:16px; padding:22px; margin-bottom:18px; }
.jksh-panel h2 { font-size:17px; font-weight:800; color:var(--navy); margin:0 0 16px; }
.jksh-details { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:15px; font-size:13px; }
.jksh-field small { display:block; color:#64748b; margin-bottom:5px; }
.jksh-field strong { color:#22324a; overflow-wrap:anywhere; }
.jksh-table { border-collapse:collapse; width:100%; font-size:13px; }
.jksh-table th,.jksh-table td { padding:10px; border-bottom:1px solid #e7ecf2; text-align:left; }
.jksh-table th { background:#f4f7fb; }
.jksh-link { color:var(--primary); font-weight:700; text-decoration:none; }
.jksh-input { width:100%; padding:11px 12px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; font:inherit; }
.jksh-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.jksh-group { margin-bottom:15px; }
.jksh-group label { display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:#334155; }
.jksh-action { cursor:pointer; display:inline-block; border:0; border-radius:9px; padding:12px 18px; background:var(--primary); color:white; font-weight:750; }
.jksh-action.secondary { background:#a04235; }
.jksh-note { border-left:4px solid #648ec7; padding:12px 15px; background:#f0f6ff; border-radius:8px; font-size:13px; color:#35496a; margin-bottom:16px; }
.jksh-error { color:#b42318; font-size:12px; margin-top:6px; }
@media(max-width:640px){.jksh-form-grid{grid-template-columns:1fr}.jksh-panel{padding:15px}}
@endsection

@section('content')
@php
    $record = $procurementRequest->jkshBDecision;
    $canRecord = in_array($procurementRequest->request_status, ['Approved_KJ', 'Pending_JKSH_Correction'], true);
    // On a returned record, restore the appropriate of the three form actions.
    // The DB stores both approval choices as the existing 'Approved' value.
    $recordedOutcome = match ($record?->committee_decision) {
        'Approved' => (int) $record->selected_quotation_id === (int) $procurementRequest->selected_quotation_id
            ? 'Approved' : 'Approved_Alternative',
        'Rejected' => 'Rejected',
        default => '',
    };
@endphp
<div class="jksh-wrap">
    <header class="jksh-heading">
        <div>
            <h1>JKSH B — REQ-{{ str_pad($procurementRequest->procurement_request_id, 4, '0', STR_PAD_LEFT) }}</h1>
            <p style="font-size:13px;color:var(--muted);margin:7px 0 0;">{{ $procurementRequest->request_title }}</p>
        </div>
        <a class="jksh-link" href="{{ route('urus_setia.jksh-b.index') }}">Back to JKSH B queue</a>
    </header>

    @if($errors->any())
        <div class="jksh-panel" role="alert" style="border-color:#d66262;color:#b42318;">
            <strong>Please correct the following:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="jksh-panel">
        <h2>Approved request details</h2>
        <div class="jksh-details">
            <div class="jksh-field"><small>Request status</small><strong>{{ str_replace('_', ' ', $procurementRequest->request_status) }}</strong></div>
            <div class="jksh-field"><small>Department</small><strong>{{ $procurementRequest->ptjDepartment?->department_name ?? '—' }}</strong></div>
            <div class="jksh-field"><small>PTJ requester</small><strong>{{ $procurementRequest->user?->user_name ?? '—' }}</strong></div>
            <div class="jksh-field"><small>Estimated amount</small><strong>RM {{ number_format((float) $procurementRequest->estimated_amount, 2) }}</strong></div>
            <div class="jksh-field"><small>{{ $procurementRequest->request_status === 'Approved_JKSH' ? 'Final JKSH B-approved vendor' : 'KJ-approved vendor' }}</small><strong>{{ $procurementRequest->selectedQuotation?->vendor?->company_name ?? '—' }}</strong></div>
            <div class="jksh-field"><small>{{ $procurementRequest->request_status === 'Approved_JKSH' ? 'Final JKSH B-approved amount' : 'KJ-approved amount' }}</small><strong>RM {{ number_format((float) $procurementRequest->approved_amount, 2) }}</strong></div>
        </div>
        <p style="font-size:13px;color:#526079;margin:15px 0 0;">{{ $procurementRequest->request_description }}</p>
    </div>

    <div class="jksh-panel">
        <h2>Submitted vendor quotations and compliance evidence</h2>
        <div style="overflow-x:auto;">
            <table class="jksh-table">
                <thead><tr><th>Vendor</th><th>Quotation amount</th><th>Quotation PDF</th><th>SSM / MOF / Bank PDFs</th></tr></thead>
                <tbody>
                @foreach($procurementRequest->quotations as $quotation)
                    <tr>
                        <td>{{ $quotation->vendor?->company_name ?? 'Unknown vendor' }}
                            @if((int)$quotation->quotation_id === (int)$procurementRequest->selected_quotation_id)
                                <strong style="display:block;color:#176b43;">{{ $procurementRequest->request_status === 'Approved_JKSH' ? 'Final approved selection' : 'KJ selected' }}</strong>
                            @endif
                        </td>
                        <td>RM {{ number_format((float)$quotation->total_amount,2) }}</td>
                        <td><a class="jksh-link" target="_blank" rel="noopener noreferrer"
                            href="{{ route('jksh-b.documents.quotation', [$procurementRequest, $quotation]) }}">View PDF</a></td>
                        <td>
                            @foreach(['ssm_certificate' => 'SSM', 'mof_certificate' => 'MOF', 'bank_statement' => 'Bank'] as $type => $label)
                                @php $column = $type . '_path'; @endphp
                                @if($quotation->{$column})
                                    <a style="margin-right:10px;" class="jksh-link" target="_blank" rel="noopener noreferrer"
                                       href="{{ route('procurement.supporting-document.show', ['vendorQuotation' => $quotation->quotation_id, 'document' => $type]) }}">{{ $label }}</a>
                                @else
                                    <span style="margin-right:6px;color:#9a5c30;">{{ $label }} missing</span>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($record)
        <div class="jksh-panel">
            <h2>Official JKSH B record</h2>
            <div class="jksh-details">
                <div class="jksh-field"><small>Committee decision</small><strong>{{ $record->committee_decision }}</strong></div>
                <div class="jksh-field"><small>Official committee-selected vendor</small><strong>{{ $record->selectedQuotation?->vendor?->company_name ?? 'Not applicable' }}</strong></div>
                <div class="jksh-field"><small>Reference</small><strong>{{ $record->decision_reference }}</strong></div>
                <div class="jksh-field"><small>Decision date</small><strong>{{ $record->decision_date?->format('d M Y') }}</strong></div>
                <div class="jksh-field"><small>Recorded by</small><strong>{{ $record->recorder?->user_name }}</strong></div>
                <div class="jksh-field"><small>Verification status</small><strong>{{ $record->verification_status }}</strong></div>
                <div class="jksh-field"><small>Verified / returned by</small><strong>{{ $record->verifier?->user_name ?? '—' }}</strong></div>
            </div>
            <p style="margin-top:15px;font-size:13px;white-space:pre-wrap;">{{ $record->decision_remarks }}</p>
            <p><a class="jksh-link" target="_blank" rel="noopener noreferrer"
                  href="{{ route('jksh-b.documents.evidence', $procurementRequest) }}">View official supporting PDF</a></p>
            @if($record->verification_remarks)
                <div class="jksh-note" style="border-left-color:#b66e32;">
                    <strong>Bendahari return reason:</strong> {{ $record->verification_remarks }}
                </div>
            @endif
        </div>
    @endif

    @if($canRecord)
        <div class="jksh-panel">
            <h2>{{ $record ? 'Correct and resubmit JKSH B record' : 'Record official JKSH B decision' }}</h2>
            <div class="jksh-note">
                Urus Setia records the committee's actual decision; the system does not conduct a committee vote.
                <strong>Approved — KJ Selection:</strong> accept KJ's quotation without choosing again.
                <strong>Approved — Committee-Selected Alternative:</strong> select a different submitted quotation.
                <strong>Rejected:</strong> reject the procurement without selecting a quotation.
                Bendahari independently verifies the record before any Local Order preparation.
            </div>
            <form action="{{ route('urus_setia.jksh-b.record', $procurementRequest) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="jksh-form-grid">
                    <div class="jksh-group">
                        <label for="committee_decision">Official committee outcome *</label>
                        <select id="committee_decision" name="committee_decision" required class="jksh-input">
                            <option value="">Select official outcome</option>
                            <option value="Approved" @selected(old('committee_decision', $recordedOutcome) === 'Approved')>Approved — KJ Selection</option>
                            <option value="Approved_Alternative" @selected(old('committee_decision', $recordedOutcome) === 'Approved_Alternative')>Approved — Committee-Selected Alternative</option>
                            <option value="Rejected" @selected(old('committee_decision', $recordedOutcome) === 'Rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="jksh-group">
                        <label for="decision_date">Decision date *</label>
                        <input id="decision_date" class="jksh-input" type="date" name="decision_date"
                               max="{{ now()->toDateString() }}"
                               value="{{ old('decision_date', $record?->decision_date?->format('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="jksh-group" id="jksh-alternative-group" hidden>
                    <label for="selected_quotation_id">Committee's alternative quotation *</label>
                    <select class="jksh-input" id="selected_quotation_id" name="selected_quotation_id" disabled>
                        <option value="">Select a different submitted quotation</option>
                        @foreach($procurementRequest->quotations as $quotation)
                            @continue((int) $quotation->quotation_id === (int) $procurementRequest->selected_quotation_id)
                            <option value="{{ $quotation->quotation_id }}"
                                @selected((string) old('selected_quotation_id', $recordedOutcome === 'Approved_Alternative' ? $record?->selected_quotation_id : '') === (string) $quotation->quotation_id)>
                                {{ $quotation->vendor?->company_name ?? 'Unknown vendor' }} — RM {{ number_format((float)$quotation->total_amount, 2) }}
                            </option>
                        @endforeach
                    </select>
                    <small style="color:#64748b;">Only quotations other than the KJ-selected quotation appear here. Record the committee's justification and attach signed evidence.</small>
                </div>
                <div class="jksh-group" id="jksh-rejected-note" hidden>
                    <div class="jksh-note" style="margin-bottom:0;">Rejected — no vendor will be selected. The reservation is released only after Bendahari verifies this rejection.</div>
                </div>
                <div class="jksh-group">
                    <label for="decision_reference">Official meeting / decision reference *</label>
                    <input id="decision_reference" class="jksh-input" name="decision_reference" maxlength="100"
                           value="{{ old('decision_reference', $record?->decision_reference) }}" required>
                </div>
                <div class="jksh-group">
                    <label for="decision_remarks">Official decision notes / justification *</label>
                    <textarea id="decision_remarks" class="jksh-input" name="decision_remarks" rows="4" maxlength="5000" required>{{ old('decision_remarks', $record?->decision_remarks) }}</textarea>
                </div>
                <div class="jksh-group">
                    <label for="supporting_pdf">Signed minutes / official supporting evidence (PDF, max 10 MB) *</label>
                    <input id="supporting_pdf" class="jksh-input" type="file" name="supporting_pdf"
                           accept="application/pdf,.pdf" required>
                    <small style="color:#64748b;">Stored privately; a new file is required on resubmission. Previous versions remain retained for audit.</small>
                </div>
                <button class="jksh-action" type="submit">Submit Decision to Jabatan Bendahari</button>
            </form>
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const outcome = document.getElementById('committee_decision');
                    const selected = document.getElementById('selected_quotation_id');
                    const alternativeGroup = document.getElementById('jksh-alternative-group');
                    const rejectedNote = document.getElementById('jksh-rejected-note');
                    if (!outcome || !selected || !alternativeGroup || !rejectedNote) return;

                    const updateChoice = () => {
                        const selectingAlternative = outcome.value === 'Approved_Alternative';
                        alternativeGroup.hidden = !selectingAlternative;
                        selected.disabled = !selectingAlternative;
                        selected.required = selectingAlternative;
                        rejectedNote.hidden = outcome.value !== 'Rejected';
                        if (!selectingAlternative) selected.value = '';
                    };
                    outcome.addEventListener('change', updateChoice);
                    updateChoice();
                });
            </script>
        </div>
    @endif
</div>
@endsection
