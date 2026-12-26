document.addEventListener('DOMContentLoaded', () => {
    const video = document.getElementById('qr-video');
    const canvas = document.getElementById('qr-canvas');
    const btnMulai = document.getElementById('btn-mulai-scan');
    const btnBerhenti = document.getElementById('btn-berhenti-scan');
    const statusEl = document.getElementById('qr-status');
    const inputKode = document.getElementById('kode_pemesanan');
    const form = document.getElementById('form-scan-qr');
    const placeholder = document.getElementById('qr-placeholder');

    if (!video || !canvas || !btnMulai || !form || !inputKode) return;

    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let timerId = null;
    let sudahTerbaca = false;

    function hentikanKamera(pesan) {
        if (timerId) {
            clearInterval(timerId);
            timerId = null;
        }
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        video.srcObject = null;
        video.classList.add('d-none');
        if (placeholder) placeholder.classList.remove('d-none');
        btnMulai.classList.remove('d-none');
        if (btnBerhenti) btnBerhenti.classList.add('d-none');
        if (pesan && statusEl) statusEl.textContent = pesan;
    }

    function pindaiFrame() {
        if (sudahTerbaca || video.readyState !== video.HAVE_ENOUGH_DATA) return;
        if (typeof window.jsQR !== 'function') return;

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        if (!canvas.width || !canvas.height) return;

        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const hasil = window.jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: 'dontInvert',
        });

        if (hasil && hasil.data) {
            const mentah = hasil.data.trim();
            const cocok = mentah.match(/PMS-[A-Z0-9]+/i);
            const kode = (cocok ? cocok[0] : mentah).toUpperCase();
            if (kode) {
                sudahTerbaca = true;
                inputKode.value = kode;
                hentikanKamera(`QR terdeteksi: ${kode}. Membuka halaman operasional...`);
                form.submit();
            }
        }
    }

    async function mulaiKamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (statusEl) {
                statusEl.textContent = 'Kamera tidak didukung di browser ini (atau halaman bukan localhost/HTTPS). Gunakan input manual kode pemesanan di samping.';
            }
            inputKode.focus();
            return;
        }

        sudahTerbaca = false;
        if (statusEl) statusEl.textContent = 'Meminta izin akses kamera...';

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();

            video.classList.remove('d-none');
            if (placeholder) placeholder.classList.add('d-none');
            btnMulai.classList.add('d-none');
            if (btnBerhenti) btnBerhenti.classList.remove('d-none');
            if (statusEl) statusEl.textContent = 'Arahkan kamera ke Kode QR Pemesanan pendaki (PMS-...).';

            timerId = setInterval(pindaiFrame, 220);
        } catch {
            hentikanKamera('Izin kamera ditolak atau perangkat tidak memiliki kamera. Silakan ketik Kode Pemesanan secara manual.');
            inputKode.focus();
        }
    }

    btnMulai.addEventListener('click', mulaiKamera);
    if (btnBerhenti) {
        btnBerhenti.addEventListener('click', () => hentikanKamera('Kamera dihentikan. Anda dapat memulai ulang atau mengetik kode manual.'));
    }

    window.addEventListener('beforeunload', () => hentikanKamera());
});
