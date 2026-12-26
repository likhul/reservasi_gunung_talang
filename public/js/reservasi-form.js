document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-reservasi');
    if (!form) return;

    const lookupUrl = form.dataset.lookupUrl;
    const kuotaUrl = form.dataset.kuotaUrl || '';
    const ketuaNama = form.dataset.ketuaNama || 'Ketua';
    const ketuaKode = (form.dataset.ketuaKode || '').toUpperCase();
    const ketuaJk = form.dataset.ketuaJk || '';
    const inputKode = document.getElementById('input-kode-unik');
    const btnTambah = document.getElementById('btn-tambah-anggota');
    const tbody = document.getElementById('daftar-anggota');
    const hiddenWrap = document.getElementById('hidden-anggota-inputs');
    const pesan = document.getElementById('lookup-pesan');
    const totalEl = document.getElementById('total-pendaki');
    const blokAkta = document.getElementById('blok-akta-nikah');
    const inputAkta = document.getElementById('file_akta_nikah');

    const modalEl = document.getElementById('modal-konfirmasi-reservasi');
    const btnKonfKirim = document.getElementById('btn-konfirmasi-kirim-reservasi');
    const selectNaik = document.getElementById('jalur_naik_id');
    const selectTurun = document.getElementById('jalur_turun_id');
    const inputTanggal = document.getElementById('tanggal_pendakian');

    const ringkasanRute = document.getElementById('ringkasan-rute');
    const ringkasanTanggal = document.getElementById('ringkasan-tanggal');
    const ringkasanKuota = document.getElementById('ringkasan-kuota');
    const ringkasanJumlah = document.getElementById('ringkasan-jumlah');
    const ringkasanAkta = document.getElementById('ringkasan-akta');
    const ringkasanDaftar = document.getElementById('ringkasan-daftar-anggota');
    const ringkasanMinimal = document.getElementById('ringkasan-minimal-warning');

    const anggota = [];
    let sudahDikonfirmasi = false;
    let kuotaTerakhir = null;

    function wajibAktaNikah() {
        return (1 + anggota.length) === 2 && anggota[0].jenis_kelamin !== ketuaJk;
    }

    function teksRute() {
        const naik = selectNaik && selectNaik.value ? selectNaik.selectedOptions[0].textContent.trim() : null;
        const turun = selectTurun && selectTurun.value ? selectTurun.selectedOptions[0].textContent.trim() : null;
        if (naik && turun) return `${naik} -> ${turun}`;
        if (naik) return `${naik} -> (pilih turun)`;
        if (turun) return `(pilih naik) -> ${turun}`;
        return 'Belum dipilih';
    }

    function isiDaftarUl(ul) {
        if (!ul) return;
        ul.replaceChildren();
        const liKetua = document.createElement('li');
        liKetua.textContent = `${ketuaNama} (${ketuaKode}), Ketua`;
        ul.appendChild(liKetua);
        anggota.forEach((a) => {
            const li = document.createElement('li');
            li.textContent = `${a.nama} (${a.kode_unik}), Anggota`;
            ul.appendChild(li);
        });
    }

    function renderKuota() {
        if (!ringkasanKuota) return;
        if (!kuotaTerakhir) {
            ringkasanKuota.innerHTML = '<span class="text-muted">Pilih jalur &amp; tanggal</span>';
            return;
        }
        const total = 1 + anggota.length;
        const { sisa, efektif } = kuotaTerakhir;
        const badge = document.createElement('span');
        if (sisa <= 0) {
            badge.className = 'gt-badge gt-badge-kritis';
            badge.textContent = `Penuh (0 / ${efektif})`;
        } else if (sisa < total) {
            badge.className = 'gt-badge gt-badge-kritis';
            badge.textContent = `Kurang (sisa ${sisa} / ${efektif})`;
        } else {
            badge.className = 'gt-badge gt-badge-positif';
            badge.textContent = `Sisa ${sisa} / ${efektif}`;
        }
        ringkasanKuota.replaceChildren(badge);
    }

    async function muatKuota() {
        if (!kuotaUrl || !ringkasanKuota) return;
        const jalurId = selectNaik ? selectNaik.value : '';
        const tanggal = inputTanggal ? inputTanggal.value : '';
        if (!jalurId || !tanggal) {
            kuotaTerakhir = null;
            renderKuota();
            return;
        }

        const pill = document.createElement('span');
        pill.className = 'gt-skeleton gt-skeleton-pill';
        ringkasanKuota.replaceChildren(pill);

        try {
            const res = await fetch(`${kuotaUrl}?jalur_id=${encodeURIComponent(jalurId)}&tanggal=${encodeURIComponent(tanggal)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                kuotaTerakhir = null;
                renderKuota();
                return;
            }
            kuotaTerakhir = await res.json();
            renderKuota();
        } catch {
            kuotaTerakhir = null;
            renderKuota();
        }
    }

    function perbaruiRingkasan() {
        const total = 1 + anggota.length;
        const wajib = wajibAktaNikah();
        totalEl.textContent = String(total);
        blokAkta.classList.toggle('d-none', !wajib);
        inputAkta.required = wajib;

        if (ringkasanRute) ringkasanRute.textContent = teksRute();
        if (ringkasanTanggal) ringkasanTanggal.textContent = inputTanggal && inputTanggal.value ? inputTanggal.value : 'Belum dipilih';
        if (ringkasanJumlah) ringkasanJumlah.textContent = `${total} orang`;
        if (ringkasanAkta) ringkasanAkta.textContent = wajib ? 'Wajib (2 orang beda jenis kelamin)' : 'Tidak diwajibkan';
        if (ringkasanMinimal) ringkasanMinimal.classList.toggle('d-none', total >= 2);
        renderKuota();
        isiDaftarUl(ringkasanDaftar);
    }

    function tambahBaris(item) {
        anggota.push(item);

        const tr = document.createElement('tr');
        tr.dataset.kode = item.kode_unik;

        const tdNama = document.createElement('td');
        tdNama.textContent = item.nama;
        const tdKode = document.createElement('td');
        const code = document.createElement('code');
        code.className = 'gt-mono';
        code.textContent = item.kode_unik;
        tdKode.appendChild(code);
        const tdJk = document.createElement('td');
        tdJk.textContent = item.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
        const tdPeran = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = 'gt-badge gt-badge-netral';
        badge.textContent = 'Anggota';
        tdPeran.appendChild(badge);
        const tdAksi = document.createElement('td');
        const btnHapus = document.createElement('button');
        btnHapus.type = 'button';
        btnHapus.className = 'btn btn-outline-danger btn-sm';
        btnHapus.textContent = 'Hapus';
        btnHapus.addEventListener('click', () => {
            const idx = anggota.findIndex((a) => a.kode_unik === item.kode_unik);
            if (idx >= 0) anggota.splice(idx, 1);
            const hidden = hiddenWrap.querySelector(`input[value="${item.kode_unik}"]`);
            if (hidden) hidden.remove();
            perbaruiRingkasan();
            tr.classList.add('gt-exit');
            setTimeout(() => tr.remove(), 180);
        });
        tdAksi.appendChild(btnHapus);

        tr.append(tdNama, tdKode, tdJk, tdPeran, tdAksi);
        tbody.appendChild(tr);

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'anggota_kode_unik[]';
        hidden.value = item.kode_unik;
        hiddenWrap.appendChild(hidden);

        perbaruiRingkasan();
    }

    function buatBarisSkeleton() {
        const tr = document.createElement('tr');
        tr.dataset.skeleton = '1';
        tr.setAttribute('aria-hidden', 'true');
        ['75%', '65%', '55%', '50%', '45%'].forEach((lebar) => {
            const td = document.createElement('td');
            const bar = document.createElement('span');
            bar.className = 'gt-skeleton gt-skeleton-line';
            bar.style.width = lebar;
            td.appendChild(bar);
            tr.appendChild(td);
        });
        return tr;
    }

    async function cariDanTambah(kodeMentah) {
        pesan.textContent = '';
        const kode = kodeMentah.trim().toUpperCase();
        if (!kode) return;
        if (kode === ketuaKode) {
            pesan.textContent = 'Ketua kelompok sudah otomatis menjadi anggota pertama.';
            return;
        }
        if (anggota.some((a) => a.kode_unik === kode)) {
            pesan.textContent = `Kode ${kode} sudah ada di daftar anggota.`;
            return;
        }

        const skeletonRow = buatBarisSkeleton();
        tbody.appendChild(skeletonRow);
        tbody.setAttribute('aria-busy', 'true');
        btnTambah.disabled = true;
        btnTambah.classList.add('is-loading');
        try {
            const res = await fetch(`${lookupUrl}?kode_unik=${encodeURIComponent(kode)}`, {
                headers: { Accept: 'application/json' },
            });
            const body = await res.json();
            skeletonRow.remove();
            if (!res.ok) {
                pesan.textContent = body.message || 'Kode Unik Anggota tidak ditemukan.';
                return;
            }
            tambahBaris(body);
            inputKode.value = '';
        } catch {
            skeletonRow.remove();
            pesan.textContent = 'Gagal memeriksa Kode Unik Anggota. Coba lagi.';
        } finally {
            if (skeletonRow.isConnected) skeletonRow.remove();
            tbody.removeAttribute('aria-busy');
            btnTambah.disabled = false;
            btnTambah.classList.remove('is-loading');
        }
    }

    [selectNaik, selectTurun, inputTanggal].forEach((el) => {
        if (el) el.addEventListener('change', perbaruiRingkasan);
    });
    [selectNaik, inputTanggal].forEach((el) => {
        if (el) el.addEventListener('change', muatKuota);
    });

    btnTambah.addEventListener('click', () => cariDanTambah(inputKode.value));
    inputKode.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            cariDanTambah(inputKode.value);
        }
    });

    // Modal ringkasan & konfirmasi sebelum pengiriman reservasi.
    if (modalEl && btnKonfKirim && window.bootstrap && window.bootstrap.Modal) {
        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);

        form.addEventListener('submit', (e) => {
            if (sudahDikonfirmasi) return;
            if ((1 + anggota.length) < 2) {
                e.preventDefault();
                pesan.textContent = 'Pendakian tidak dapat dilakukan sendiri. Tambahkan minimal 1 anggota melalui Kode Unik Anggota.';
                inputKode.focus();
                return;
            }
            if (!form.reportValidity()) {
                e.preventDefault();
                return;
            }

            e.preventDefault();

            document.getElementById('konf-rute').textContent = teksRute();
            document.getElementById('konf-tanggal').textContent = inputTanggal?.value || '-';
            document.getElementById('konf-jumlah').textContent = `${1 + anggota.length} orang`;
            document.getElementById('konf-akta').textContent = wajibAktaNikah()
                ? 'Wajib (terlampir untuk verifikasi petugas)'
                : 'Tidak diwajibkan';
            isiDaftarUl(document.getElementById('konf-daftar-anggota'));

            btnKonfKirim.disabled = false;
            modal.show();
        });

        btnKonfKirim.addEventListener('click', () => {
            sudahDikonfirmasi = true;
            btnKonfKirim.disabled = true;
            btnKonfKirim.classList.add('is-loading');
            modal.hide();
            form.submit();
        });
    }

    perbaruiRingkasan();
    muatKuota();

    // Muat ulang anggota lama saat form kembali karena validasi server gagal.
    const oldInputs = Array.from(hiddenWrap.querySelectorAll('input[data-old-kode="1"]'));
    const oldKodes = oldInputs.map((el) => el.value);
    oldInputs.forEach((el) => el.remove());
    oldKodes.reduce((p, kode) => p.then(() => cariDanTambah(kode)), Promise.resolve());
});
