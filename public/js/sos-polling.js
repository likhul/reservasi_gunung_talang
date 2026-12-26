document.addEventListener('DOMContentLoaded', () => {
    const banner = document.getElementById('sos-polling-banner');
    const shell = document.getElementById('petugas-shell');
    const badges = document.querySelectorAll('[data-sos-sidebar-badge]');

    const url = (banner && banner.dataset.pollingUrl)
        || (shell && shell.dataset.sosPollingUrl)
        || null;

    if (!url) return;

    // Hindari pendaftaran interval ganda jika script dimuat dari layout dan view sekaligus.
    if (window.__gtSosPollingActive) return;
    window.__gtSosPollingActive = true;

    const INTERVAL_MS = 20000; // 20 detik (dalam rentang 15-30 detik sesuai plan)

    function perbaruiBadgeSidebar(totalAktif) {
        badges.forEach((badge) => {
            if (totalAktif > 0) {
                badge.textContent = String(totalAktif);
                badge.classList.remove('d-none');
            } else {
                badge.textContent = '0';
                badge.classList.add('d-none');
            }
        });
    }

    function tampilkanSkeletonAwal() {
        if (!banner) return;
        const wrap = document.createElement('div');
        wrap.className = 'gt-skeleton-banner';
        wrap.setAttribute('role', 'status');
        wrap.setAttribute('aria-busy', 'true');

        const dot = document.createElement('span');
        dot.className = 'gt-skeleton';
        dot.style.width = '18px';
        dot.style.height = '18px';
        dot.style.borderRadius = '50%';
        dot.style.flexShrink = '0';

        const bar = document.createElement('span');
        bar.className = 'gt-skeleton gt-skeleton-line';
        bar.style.maxWidth = '260px';

        const sr = document.createElement('span');
        sr.className = 'visually-hidden';
        sr.textContent = 'Memeriksa status SOS lintas basecamp...';

        wrap.append(dot, bar, sr);
        banner.replaceChildren(wrap);
    }

    function renderBanner(data) {
        if (!banner) return;
        if (!data || !data.total_aktif) {
            banner.replaceChildren();
            return;
        }

        const eskalasi = data.total_eskalasi > 0;
        const kelas = eskalasi ? 'alert-danger' : (data.total_belum_direspon > 0 ? 'alert-warning' : 'alert-info');
        const box = document.createElement('div');
        box.className = `alert ${kelas} mb-0`;

        const judul = document.createElement('div');
        judul.className = 'fw-semibold mb-1';
        judul.textContent = eskalasi
            ? `ESKALASI SOS: ${data.total_eskalasi} laporan melewati 10 menit tanpa respons (${data.total_aktif} SOS aktif)`
            : `Notifikasi SOS Aktif: ${data.total_aktif} laporan (${data.total_belum_direspon} belum direspons)`;
        box.appendChild(judul);

        const ul = document.createElement('ul');
        ul.className = 'small mb-0';
        (data.laporan || []).forEach((item) => {
            const li = document.createElement('li');
            const link = document.createElement('a');
            link.href = item.url_detail;
            link.className = 'fw-semibold text-decoration-none';
            link.textContent = `SOS #${item.id} (${item.jalur_naik} - ${item.pelapor})`;
            li.appendChild(link);

            let ket = ` [${item.status}]`;
            if (item.belum_direspon) {
                ket += `, Belum direspons ${item.menit_tanpa_respons} menit`;
                if (item.eskalasi) {
                    ket += ' (ESKALASI >= 10 menit)';
                } else if (item.perlu_pengingat) {
                    ket += ` (Pengingat ke-${item.jumlah_pengingat_2_menit} / tiap 2 menit)`;
                }
            }
            li.appendChild(document.createTextNode(ket));
            ul.appendChild(li);
        });
        box.appendChild(ul);

        banner.replaceChildren(box);
    }

    let sudahMuatPertama = false;

    async function poll() {
        if (!sudahMuatPertama) {
            tampilkanSkeletonAwal();
        }
        try {
            const res = await fetch(url, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                if (!sudahMuatPertama && banner) banner.replaceChildren();
                return;
            }
            const data = await res.json();
            perbaruiBadgeSidebar(data.total_aktif || 0);
            renderBanner(data);
        } catch {
            if (!sudahMuatPertama && banner) banner.replaceChildren();
        } finally {
            sudahMuatPertama = true;
        }
    }

    poll();
    setInterval(poll, INTERVAL_MS);
});
