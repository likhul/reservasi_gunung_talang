document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.qrcode !== 'function') return;

    document.querySelectorAll('[data-qr-code]').forEach((el) => {
        const nilai = (el.dataset.qrCode || '').trim();
        if (!nilai) return;

        try {
            const qr = window.qrcode(0, 'M');
            qr.addData(nilai);
            qr.make();
            el.innerHTML = qr.createSvgTag({ scalable: true, margin: 2 });
            const svg = el.querySelector('svg');
            if (svg) {
                svg.setAttribute('role', 'img');
                svg.setAttribute('aria-label', `Kode QR ${nilai}`);
            }
        } catch {
            el.textContent = nilai;
        }
    });
});
