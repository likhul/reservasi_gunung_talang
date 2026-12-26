document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-sos-pendaki');
    if (!form) return;

    const btnGps = document.getElementById('btn-ambil-gps');
    const statusGps = document.getElementById('gps-status');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const akurasiInput = document.getElementById('akurasi');
    const posisiManual = document.getElementById('posisi_manual');

    function tampilkanLoadingGps() {
        const pill = document.createElement('span');
        pill.className = 'gt-skeleton gt-skeleton-pill me-2';
        pill.setAttribute('aria-hidden', 'true');
        const label = document.createElement('span');
        label.textContent = 'Mengambil koordinat GPS...';
        statusGps.replaceChildren(pill, label);
    }

    function ambilLokasi() {
        if (!navigator.geolocation) {
            statusGps.textContent = 'Perangkat tidak mendukung GPS; silakan isi posisi manual.';
            return;
        }

        if (btnGps) {
            btnGps.disabled = true;
            btnGps.classList.add('is-loading');
        }
        tampilkanLoadingGps();

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latInput.value = pos.coords.latitude.toFixed(7);
                lngInput.value = pos.coords.longitude.toFixed(7);
                akurasiInput.value = pos.coords.accuracy ? pos.coords.accuracy.toFixed(1) : '';
                statusGps.textContent = `GPS siap (${latInput.value}, ${lngInput.value})`;
                if (btnGps) {
                    btnGps.disabled = false;
                    btnGps.classList.remove('is-loading');
                }
            },
            () => {
                statusGps.textContent = 'GPS gagal/ditolak. Silakan isi posisi manual.';
                if (btnGps) {
                    btnGps.disabled = false;
                    btnGps.classList.remove('is-loading');
                }
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }

    if (btnGps) {
        btnGps.addEventListener('click', ambilLokasi);
    }

    let sudahKonfirmasiSos = false;

    form.addEventListener('submit', (e) => {
        if (sudahKonfirmasiSos) return;

        const adaGps = latInput.value.trim() !== '' && lngInput.value.trim() !== '';
        const adaManual = posisiManual.value.trim() !== '';

        if (!adaGps && !adaManual) {
            e.preventDefault();
            statusGps.textContent = 'Koordinat GPS belum tersedia. Harap isi posisi manual terlebih dahulu.';
            posisiManual.focus();
            return;
        }

        e.preventDefault();
        if (typeof window.gtConfirm === 'function') {
            window.gtConfirm({
                judul: 'Konfirmasi Kirim Laporan SOS',
                pesan: 'Apakah Anda yakin ingin mengirim laporan darurat (SOS) ke petugas kedua basecamp sekarang?',
                tombol: 'Ya, Kirim Laporan SOS',
                varian: 'danger',
                onConfirm: () => {
                    sudahKonfirmasiSos = true;
                    form.submit();
                },
            });
        } else if (window.confirm('Konfirmasi: apakah Anda yakin ingin mengirim laporan darurat (SOS) ke petugas basecamp?')) {
            sudahKonfirmasiSos = true;
            form.submit();
        }
    });
});
