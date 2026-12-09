@php
    $signatureBytes = \App\Services\LocalOrderSignature::bytes($user);
    $hasSignature = $signatureBytes !== null && \App\Services\LocalOrderSignature::validPng($signatureBytes);
@endphp
<div class="profile-card" style="margin-top:24px;">
    <div class="profile-card-header">
        <h2>My Electronic Signature</h2>
        <p>Register your personal signature for Local Order authorization.</p>
    </div>
    <div class="profile-content">
        @if(session('signature_success'))
            <div class="profile-status">{{ session('signature_success') }}</div>
        @endif
        @if($errors->getBag('signature')->any())
            <div role="alert" style="background:#fff0f1;color:#a82937;padding:12px;border-radius:9px;margin-bottom:15px;">
                @foreach($errors->getBag('signature')->all() as $message)
                    <p style="margin:3px 0;">{{ $message }}</p>
                @endforeach
            </div>
        @endif
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <strong style="font-size:14px;color:var(--navy);">Current signature</strong>
            <span style="font-size:12px;font-weight:700;color:{{ $hasSignature ? '#08764f' : '#a16207' }};">{{ $hasSignature ? 'Registered' : 'Not registered' }}</span>
        </div>
        <div style="border:1px solid var(--border);border-radius:10px;margin:12px 0 20px;min-height:100px;text-align:center;padding:15px;background:#fff;">
            @if($hasSignature)
                <img src="{{ route('profile.signature.show') }}" alt="Your current signature" style="width:100%;max-width:320px;height:92px;object-fit:contain;">
            @else
                <p style="font-size:13px;color:var(--muted);padding:25px 0;">No signature registered.</p>
            @endif
        </div>
        <form id="signature-registration" method="POST" enctype="multipart/form-data" action="{{ route('profile.signature.store') }}">
            @csrf
            <div style="display:flex;flex-wrap:wrap;gap:20px;margin-bottom:15px;font-size:13px;">
                <label><input type="radio" name="signature_mode" value="upload" checked> Upload PNG</label>
                <label><input type="radio" name="signature_mode" value="draw"> Draw signature</label>
            </div>
            <div id="signature-upload-panel">
                <label class="profile-label" for="signature-file">Signature image (PNG)</label>
                <input id="signature-file" type="file" name="signature_file" accept="image/png,.png" required style="width:100%;font-size:13px;">
                <p style="font-size:12px;color:var(--muted);margin-top:8px;">Maximum 1 MB, 1800 × 1000 pixels. Use your own signature with a white or transparent background.</p>
            </div>
            <div id="signature-draw-panel" hidden>
                <label class="profile-label" for="signature-canvas">Draw your signature below</label>
                <canvas id="signature-canvas" width="720" height="240" style="display:block;width:100%;max-width:720px;background:#fff;border:1px solid var(--border);border-radius:9px;touch-action:none;"></canvas>
                <button type="button" id="signature-clear" style="margin-top:8px;padding:7px 12px;border:1px solid var(--border);border-radius:8px;background:white;cursor:pointer;">Clear drawing</button>
                <input type="hidden" id="drawn-signature" name="drawn_signature" disabled>
                <p id="signature-draw-error" role="alert" style="font-size:12px;color:#a82937;margin-top:8px;"></p>
            </div>
            <label for="signature-password" class="profile-label" style="margin-top:16px;">Confirm current password</label>
            <input id="signature-password" type="password" name="current_password" autocomplete="current-password" required
                   style="width:100%;max-width:380px;display:block;padding:11px;border:1px solid var(--border);border-radius:9px;">
            <button type="submit" class="edit-profile-btn" style="display:inline-block;border:0;cursor:pointer;margin-top:14px;">{{ $hasSignature ? 'Replace Signature' : 'Save Signature' }}</button>
            <p style="font-size:12px;color:var(--muted);margin-top:12px;">Only you can access your saved signature. Replacing it does not change documents you already signed.</p>
        </form>
    </div>
</div>
