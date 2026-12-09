<div class="hv-panel">
    <h2 style="font-size:18px;color:var(--navy);font-weight:750;margin-bottom:12px;">Authorization Signature</h2>
    @if($errors->any())
        <div role="alert" style="background:#fff0f1;color:#a82937;border-radius:9px;padding:12px;margin-bottom:14px;">
            @foreach($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif
    @if(!empty($legacyBlocked))
        <div class="hv-warning">This earlier draft has no stored itemization to safely regenerate the signed LO. Contact the Finance Officer to review and re-prepare it. The existing document has not been changed.</div>
    @elseif(!$signatureToken)
        <div class="hv-warning">
            A registered signature and an available draft PDF are required.
            <a class="hv-back" href="{{ route('profile.show') }}">Go to My Profile to register your signature</a>, then return to review this LO.
        </div>
    @else
        <p>Review the draft PDF and verify its order details before applying your personal electronic signature.</p>
        <div style="margin:14px 0;padding:16px;border:1px solid var(--border);border-radius:12px;max-width:390px;background:#fff;text-align:center;">
            <img src="{{ route('profile.signature.show') }}" alt="Your saved electronic signature" style="max-width:100%;height:85px;object-fit:contain;">
            <div style="font-size:14px;font-weight:750;color:var(--navy);margin-top:8px;">{{ auth()->user()->user_name }}</div>
            <div style="font-size:12px;color:var(--muted);">{{ auth()->user()->role === 'kj' ? 'Ketua Jabatan (KJ)' : 'Bendahari' }}</div>
        </div>
        <form method="POST" action="{{ $approvalAction }}">
            @csrf
            <input type="hidden" name="signature_token" value="{{ $signatureToken }}">
            <label style="display:flex;align-items:flex-start;gap:10px;margin:15px 0;font-size:13px;color:var(--navy);">
                <input type="checkbox" name="confirm_signature" value="1" required style="margin-top:3px;flex-shrink:0;">
                <span>I have reviewed the draft Local Order and authorize the use of my electronic signature on this document.</span>
            </label>
            <label for="lo-current-password" style="display:block;font-weight:700;font-size:12px;margin:10px 0 5px;">Confirm your current password</label>
            <input id="lo-current-password" type="password" name="current_password" autocomplete="current-password" required
                   style="display:block;width:100%;max-width:390px;padding:11px;border:1px solid var(--border);border-radius:9px;margin-bottom:16px;">
            <button class="hv-action" type="submit">Approve &amp; Sign Local Order</button>
        </form>
        <p style="font-size:11px;margin-top:10px;">Your approval and signing time will be recorded. The signed LO will be finalized and cannot be edited through UCPMS.</p>
    @endif
</div>
