<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('signature-registration');
    if (!form) return;
    const canvas = document.getElementById('signature-canvas');
    const ctx = canvas.getContext('2d');
    const upload = document.getElementById('signature-upload-panel');
    const draw = document.getElementById('signature-draw-panel');
    const file = document.getElementById('signature-file');
    const encoded = document.getElementById('drawn-signature');
    const error = document.getElementById('signature-draw-error');
    let active = false;
    let hasInk = false;
    let pointerId = null;
    ctx.lineWidth = 3.1;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#17233c';

    function mode() {
        return form.querySelector('input[name="signature_mode"]:checked').value;
    }
    function switchMode() {
        const drawing = mode() === 'draw';
        upload.hidden = drawing;
        draw.hidden = !drawing;
        file.disabled = drawing;
        file.required = !drawing;
        encoded.disabled = !drawing;
        error.textContent = '';
    }
    form.querySelectorAll('input[name="signature_mode"]').forEach(radio => radio.addEventListener('change', switchMode));
    function point(e) {
        const rect = canvas.getBoundingClientRect();
        return [(e.clientX - rect.left) * canvas.width / rect.width, (e.clientY - rect.top) * canvas.height / rect.height];
    }
    canvas.addEventListener('pointerdown', e => {
        if (active || (e.pointerType === 'mouse' && e.button !== 0)) return;
        e.preventDefault();
        pointerId = e.pointerId;
        canvas.setPointerCapture(pointerId);
        active = true;
        const [x, y] = point(e);
        ctx.beginPath();
        ctx.moveTo(x, y);
    });
    canvas.addEventListener('pointermove', e => {
        if (!active || e.pointerId !== pointerId) return;
        const [x, y] = point(e);
        ctx.lineTo(x, y);
        ctx.stroke();
        hasInk = true;
        error.textContent = '';
    });
    function stop(e) {
        if (e.pointerId === pointerId) {
            active = false;
            pointerId = null;
        }
    }
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    canvas.addEventListener('lostpointercapture', stop);
    document.getElementById('signature-clear').addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasInk = false;
        encoded.value = '';
        error.textContent = '';
    });
    form.addEventListener('submit', e => {
        if (mode() === 'draw') {
            if (!hasInk) {
                e.preventDefault();
                error.textContent = 'Please draw your signature before saving.';
                return;
            }
            encoded.value = canvas.toDataURL('image/png');
        }
    });
    switchMode();
});
</script>
