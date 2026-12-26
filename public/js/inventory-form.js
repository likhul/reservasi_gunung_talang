document.addEventListener('DOMContentLoaded', () => {
    // 1. Form tambah/hapus item barang untuk ketua kelompok.
    const tbody = document.getElementById('inventory-items-body');
    const btnTambah = document.getElementById('btn-tambah-item');
    if (tbody && btnTambah) {
        let nextIndex = tbody.querySelectorAll('.inventory-row').length;

        const bindHapus = (row) => {
            const btn = row.querySelector('.btn-hapus-item');
            if (!btn) return;
            btn.addEventListener('click', () => {
                if (tbody.querySelectorAll('.inventory-row').length <= 1) return;
                row.classList.add('gt-exit');
                setTimeout(() => row.remove(), 180);
            });
        };

        tbody.querySelectorAll('.inventory-row').forEach(bindHapus);

        btnTambah.addEventListener('click', () => {
            const idx = nextIndex++;
            const tr = document.createElement('tr');
            tr.className = 'inventory-row';
            tr.innerHTML = `
                <td><input type="text" name="items[${idx}][nama_barang]" maxlength="100" class="form-control form-control-sm" placeholder="Nama barang" required></td>
                <td><input type="text" name="items[${idx}][satuan]" maxlength="30" class="form-control form-control-sm" placeholder="satuan" required></td>
                <td style="width: 110px"><input type="number" name="items[${idx}][jumlah]" value="1" min="1" max="10000" class="form-control form-control-sm" required></td>
                <td><button type="button" class="btn btn-outline-danger btn-sm btn-hapus-item">Hapus</button></td>
            `;
            tbody.appendChild(tr);
            bindHapus(tr);
        });
    }

    // 2. Kalkulasi selisih langsung (jumlah_turun - jumlah) pada halaman check-out petugas.
    document.querySelectorAll('.input-jumlah-turun').forEach((input) => {
        const update = () => {
            const target = document.getElementById(input.dataset.selisihTarget);
            if (!target) return;
            const naik = parseInt(input.dataset.jumlahNaik || '0', 10);
            const turun = parseInt(input.value || '0', 10);
            const selisih = turun - naik;
            target.textContent = selisih > 0 ? `+${selisih}` : String(selisih);
            target.classList.toggle('text-danger', selisih !== 0);
            target.classList.toggle('text-success', selisih === 0);
        };
        input.addEventListener('input', update);
        update();
    });

    // 3. Ceklis pemeriksaan fisik Inventory Log (Check-in & Check-out Petugas).
    ['checkin', 'checkout'].forEach((group) => {
        const items = Array.from(document.querySelectorAll(`[data-checklist-item="${group}"]`));
        if (!items.length) return;

        const counter = document.querySelector(`[data-checklist-counter="${group}"]`);
        const btnAll = document.querySelector(`[data-checklist-all="${group}"]`);
        const form = document.querySelector(`[data-checklist-form="${group}"]`);
        const warning = document.querySelector(`[data-checklist-warning="${group}"]`);

        const sync = () => {
            let checked = 0;
            items.forEach((cb) => {
                if (cb.checked) checked++;
                const container = cb.closest('[data-checklist-row]');
                if (container) container.classList.toggle('gt-check-done', cb.checked);
            });
            if (counter) counter.textContent = `${checked} / ${items.length}`;
            if (btnAll) {
                btnAll.textContent = checked === items.length ? 'Batal Ceklis Semua' : 'Ceklis Semua';
            }
            if (warning && checked === items.length) {
                warning.classList.add('d-none');
            }
        };

        items.forEach((cb) => cb.addEventListener('change', sync));

        if (btnAll) {
            btnAll.addEventListener('click', () => {
                const semuaSudah = items.every((cb) => cb.checked);
                items.forEach((cb) => {
                    cb.checked = !semuaSudah;
                });
                sync();
            });
        }

        if (form) {
            form.addEventListener('submit', (e) => {
                const belum = items.filter((cb) => !cb.checked);
                if (belum.length > 0) {
                    e.preventDefault();
                    if (warning) {
                        warning.textContent = `Masih ada ${belum.length} barang yang belum diceklis. Periksa fisik dan ceklis seluruh barang terlebih dahulu.`;
                        warning.classList.remove('d-none');
                    }
                    belum[0].focus();
                }
            });
        }

        sync();
    });
});
