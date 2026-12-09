@extends('layouts.ucpms')

@section('title', 'JKSH B - Urus Setia Perolehan')

@section('page-style')
.jksh-page { max-width: 1200px; margin: 0 auto; }
.jksh-head { margin-bottom: 22px; }
.jksh-head h1 { color: var(--navy); margin: 0 0 8px; font-size: 26px; font-weight: 800; }
.jksh-head p { color: var(--muted); font-size: 13px; line-height: 1.7; }
.jksh-panel { background: #fff; border: 1px solid #e5e9ef; border-radius: 16px; padding: 20px; margin-bottom: 18px; overflow-x: auto; }
.jksh-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.jksh-table th { text-align: left; padding: 13px 12px; background: #f5f7fb; color: #43516a; }
.jksh-table td { padding: 13px 12px; border-bottom: 1px solid #edf0f4; vertical-align: top; }
.jksh-link { color: var(--primary); font-weight: 750; text-decoration: none; }
.jksh-chip { background: #f4ecfb; padding: 5px 8px; border-radius: 8px; font-size: 11px; display: inline-block; }
.jksh-empty { color: #697386; padding: 24px; text-align: center; }
@endsection

@section('content')
<div class="jksh-page">
    <header class="jksh-head">
        <h1>JKSH B — Urus Setia Perolehan</h1>
        <p>Receive KJ-approved Direct Purchase requests above RM20,000 and up to RM50,000.
           Record the committee's official decision and supporting evidence.
           Submission is <strong>not</strong> Bendahari verification or LO authorization.</p>
    </header>

    @if(session('success'))
        <div class="jksh-panel" role="status" style="color:#176b43;">{{ session('success') }}</div>
    @endif
    <div class="jksh-panel">
        <h2 style="font-size:17px;margin:0 0 14px;color:var(--navy);">Awaiting recording / returned for correction</h2>
        <table class="jksh-table">
            <thead><tr><th>Request</th><th>PTJ</th><th>Estimated</th><th>KJ-approved</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($requests as $requestItem)
                <tr>
                    <td><strong>REQ-{{ str_pad($requestItem->procurement_request_id, 4, '0', STR_PAD_LEFT) }}</strong>
                        <div>{{ $requestItem->request_title }}</div></td>
                    <td>{{ $requestItem->ptjDepartment?->department_name ?? '—' }}</td>
                    <td>RM {{ number_format((float) $requestItem->estimated_amount, 2) }}</td>
                    <td>RM {{ number_format((float) $requestItem->approved_amount, 2) }}
                        <div>{{ $requestItem->selectedQuotation?->vendor?->company_name ?? '—' }}</div></td>
                    <td><span class="jksh-chip">{{ $requestItem->request_status === 'Pending_JKSH_Correction' ? 'Returned by Bendahari' : 'Awaiting JKSH B record' }}</span></td>
                    <td><a class="jksh-link" href="{{ route('urus_setia.jksh-b.show', $requestItem) }}">Review / Record</a></td>
                </tr>
            @empty
                <tr><td class="jksh-empty" colspan="6">No higher-value requests currently need recording or correction.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px;">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
