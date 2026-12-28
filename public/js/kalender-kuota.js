document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('gt-kalender-kuota');
    if (!root) return;

    const apiUrl = root.dataset.apiUrl;
    const pesanUrl = root.dataset.pesanUrl || '';
    const isPendaki = root.dataset.isPendaki === '1';

    const gridEl = document.getElementById('gt-cal-grid');
    const bulanEl = document.getElementById('gt-cal-bulan');
    const btnPrev = document.getElementById('gt-cal-prev');
    const btnNext = document.getElementById('gt-cal-next');
    const detailTeks = document.getElementById('gt-cal-detail-teks');
    const detailCta = document.getElementById('gt-cal-detail-cta');
    const tabBtns = Array.from(root.querySelectorAll('[data-cal-jalur]'));

    let jalurAktif = root.dataset.defaultJalur || (tabBtns[0] ? tabBtns[0].dataset.calJalur : '');
    let bulanAktif = root.dataset.bulanAwal || '';
    let dataTerakhir = null;

    function geserBulan(ym, delta) {
        const [y, m] = ym.split('-').map(Number);
        const d = new Date(y, m - 1 + delta, 1);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    }

    function formatTanggalId(ymd) {
        const bulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const [y, m, d] = ymd.split('-').map(Number);
        return `${d} ${bulanSingkat[m - 1]} ${y}`;
    }

    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pilihHari(item, tombol) {
        const terapkan = () => {
            gridEl.querySelectorAll('.gt-cal-day.is-selected').forEach((b) => b.classList.remove('is-selected'));
            if (tombol) tombol.classList.add('is-selected');

            if (!dataTerakhir || !item) return;
            const tglLabel = formatTanggalId(item.tanggal);
            if (Array.isArray(item.lintas_jalur) && item.lintas_jalur.length > 0) {
                const ringkas = item.lintas_jalur
                    .map((j) => `${j.nama}: ${j.sisa}/${j.efektif}`)
                    .join(' · ');
                detailTeks.textContent = `${tglLabel} · Sisa kuota — ${ringkas}`;
            } else {
                detailTeks.textContent = `${tglLabel} · Jalur ${dataTerakhir.nama_jalur}: ${item.terpakai} pendaki terdaftar, sisa ${item.sisa} / ${item.efektif}`;
            }

            const elTgl = document.getElementById('gt-cal-tgl');
            const elEfektif = document.getElementById('gt-cal-efektif');
            const elTerpakai = document.getElementById('gt-cal-terpakai');
            const elSisa = document.getElementById('gt-cal-sisa');
            if (elTgl) elTgl.textContent = tglLabel;
            if (elEfektif) elEfektif.textContent = `${item.efektif} orang`;
            if (elTerpakai) elTerpakai.textContent = `${item.terpakai} orang`;
            if (elSisa) elSisa.textContent = `${item.sisa} orang`;

            if (detailCta) {
                if (item.lewat || item.sisa <= 0 || !pesanUrl) {
                    detailCta.classList.add('d-none');
                } else {
                    detailCta.classList.remove('d-none');
                    detailCta.href = isPendaki
                        ? `${pesanUrl}?jalur_naik_id=${encodeURIComponent(dataTerakhir.jalur_id)}&tanggal=${encodeURIComponent(item.tanggal)}`
                        : pesanUrl;
                    detailCta.textContent = isPendaki ? 'Pesan Tanggal Ini' : 'Daftar untuk Pesan';
                }
            }
        };

        if (!kurangiGerak && typeof document.startViewTransition === 'function') {
            document.startViewTransition(terapkan);
        } else {
            terapkan();
        }
    }

    function renderSkeleton() {
        gridEl.replaceChildren();
        for (let i = 0; i < 28; i++) {
            const box = document.createElement('div');
            box.className = 'gt-skeleton';
            box.style.height = '48px';
            gridEl.appendChild(box);
        }
    }

    function renderGrid(data) {
        dataTerakhir = data;
        bulanAktif = data.bulan;
        bulanEl.textContent = data.label_bulan;
        btnPrev.disabled = !data.bisa_sebelum;
        btnNext.disabled = !data.bisa_sesudah;

        gridEl.replaceChildren();

        for (let i = 0; i < data.offset_senin; i++) {
            const kosong = document.createElement('div');
            kosong.setAttribute('aria-hidden', 'true');
            gridEl.appendChild(kosong);
        }

        let defaultItem = null;
        let defaultBtn = null;

        data.hari.forEach((item, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'gt-cal-day';
            if (!kurangiGerak) {
                btn.classList.add('is-stagger-in');
                btn.style.setProperty('--gt-stagger', `${Math.min(idx, 18) * 12}ms`);
            }

            if (item.lewat) {
                btn.classList.add('is-past');
                btn.disabled = true;
            } else if (item.sisa <= 0) {
                btn.classList.add('is-full');
            } else if (item.sisa <= 20) {
                btn.classList.add('is-low');
            } else {
                btn.classList.add('is-open');
            }

            if (item.hari_ini) btn.classList.add('is-today');

            const angka = document.createElement('span');
            angka.className = 'gt-cal-num gt-num';
            angka.textContent = String(item.angka);

            const sisa = document.createElement('span');
            sisa.className = 'gt-cal-quota gt-num';
            sisa.textContent = item.lewat ? '-' : (item.sisa <= 0 ? 'Penuh' : String(item.sisa));

            btn.append(angka, sisa);
            btn.setAttribute('aria-label', `${formatTanggalId(item.tanggal)}, sisa kuota ${item.sisa} dari ${item.efektif}`);

            if (!item.lewat) {
                btn.addEventListener('click', () => pilihHari(item, btn));
                if (item.hari_ini || !defaultItem) {
                    defaultItem = item;
                    defaultBtn = btn;
                }
            }

            gridEl.appendChild(btn);
        });

        if (defaultItem) {
            pilihHari(defaultItem, defaultBtn);
        } else {
            detailTeks.textContent = 'Pilih tanggal aktif untuk melihat rincian kuota.';
            if (detailCta) detailCta.classList.add('d-none');
        }
    }

    async function muat() {
        if (!jalurAktif) return;
        renderSkeleton();
        try {
            const url = `${apiUrl}?jalur_id=${encodeURIComponent(jalurAktif)}&bulan=${encodeURIComponent(bulanAktif)}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('gagal');
            const data = await res.json();
            renderGrid(data);
        } catch {
            gridEl.replaceChildren();
            detailTeks.textContent = 'Gagal memuat kalender kuota. Muat ulang halaman.';
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            jalurAktif = btn.dataset.calJalur;
            tabBtns.forEach((b) => {
                const aktif = b === btn;
                b.classList.toggle('btn-primary', aktif);
                b.classList.toggle('btn-outline-secondary', !aktif);
                b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
            muat();
        });
    });

    btnPrev.addEventListener('click', () => {
        bulanAktif = geserBulan(bulanAktif, -1);
        muat();
    });

    btnNext.addEventListener('click', () => {
        bulanAktif = geserBulan(bulanAktif, 1);
        muat();
    });

    muat();
});
