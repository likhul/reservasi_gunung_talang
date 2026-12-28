document.addEventListener('DOMContentLoaded', () => {
    // 1. Tombol Salin Sekali Klik (Copy-to-Clipboard)
    function salinTeks(teks) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(teks);
        }
        return new Promise((resolve, reject) => {
            const ta = document.createElement('textarea');
            ta.value = teks;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                const ok = document.execCommand('copy');
                document.body.removeChild(ta);
                ok ? resolve() : reject(new Error('copy failed'));
            } catch (err) {
                document.body.removeChild(ta);
                reject(err);
            }
        });
    }

    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        const labelAsli = btn.textContent.trim();
        let timer = null;

        btn.addEventListener('click', async () => {
            const teks = btn.dataset.copyText || '';
            if (!teks) return;

            try {
                await salinTeks(teks);
                btn.textContent = 'Tersalin';
                btn.classList.add('is-copied');
                if (timer) clearTimeout(timer);
                timer = setTimeout(() => {
                    btn.textContent = labelAsli;
                    btn.classList.remove('is-copied');
                }, 2000);
            } catch {
                btn.textContent = 'Gagal salin';
                if (timer) clearTimeout(timer);
                timer = setTimeout(() => {
                    btn.textContent = labelAsli;
                }, 2000);
            }
        });
    });

    // 2. Hitung Mundur Batas Waktu (24 jam pembayaran / 12 jam unggah ulang akta nikah)
    document.querySelectorAll('[data-countdown]').forEach((el) => {
        const target = new Date(el.dataset.countdown).getTime();
        if (Number.isNaN(target)) return;

        el.classList.add('gt-num');
        const render = () => {
            const diff = Math.floor((target - Date.now()) / 1000);
            if (diff <= 0) {
                el.textContent = 'Batas waktu habis';
                return false;
            }
            const j = Math.floor(diff / 3600);
            const m = Math.floor((diff % 3600) / 60);
            const d = diff % 60;
            el.textContent = `Sisa ${j}j ${m}m ${d}d`;
            return true;
        };

        if (render()) {
            const id = setInterval(() => {
                if (!render()) clearInterval(id);
            }, 1000);
        }
    });

    // 3. Tombol Tampilkan / Sembunyikan Kata Sandi
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const targetId = btn.dataset.togglePassword;
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) return;

        btn.addEventListener('click', () => {
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            btn.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
            btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        });
    });

    // 4. Visual feedback saat submit form POST (spinner mini & cegah klik ganda)
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented || form.dataset.noLoading === '1') return;
            const btn = e.submitter || form.querySelector('button[type="submit"]');
            if (!btn || btn.classList.contains('is-submitting')) return;
            if (!form.checkValidity()) return;
            // Beri kesempatan nama/value button submit terkirim sebelum dinonaktifkan secara visual.
            setTimeout(() => btn.classList.add('is-submitting'), 0);
        });
    });

    // 4. Area Unggah Berkas Modern (Dropzone + Pratinjau Instan)
    function formatUkuran(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    document.querySelectorAll('[data-dropzone]').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        const info = zone.querySelector('[data-dropzone-info]');
        const preview = zone.querySelector('[data-dropzone-preview]');
        if (!input) return;

        let prevObjectUrl = null;

        function perbaruiTampilan(file) {
            if (prevObjectUrl) {
                URL.revokeObjectURL(prevObjectUrl);
                prevObjectUrl = null;
            }
            if (!file) {
                zone.classList.remove('has-file');
                if (info) info.textContent = 'Klik untuk memilih berkas atau seret ke area ini (JPG, PNG, PDF, maks. 5 MB).';
                if (preview) {
                    preview.replaceChildren();
                    preview.classList.add('d-none');
                }
                return;
            }

            zone.classList.add('has-file');
            if (info) info.textContent = `${file.name} (${formatUkuran(file.size)})`;

            if (preview) {
                preview.replaceChildren();
                if (file.type && file.type.startsWith('image/')) {
                    prevObjectUrl = URL.createObjectURL(file);
                    const img = document.createElement('img');
                    img.src = prevObjectUrl;
                    img.alt = `Pratinjau ${file.name}`;
                    img.className = 'gt-dropzone-thumb';
                    preview.appendChild(img);
                    preview.classList.remove('d-none');
                } else {
                    const badge = document.createElement('span');
                    badge.className = 'gt-badge gt-badge-positif';
                    badge.textContent = 'Dokumen siap diunggah';
                    preview.appendChild(badge);
                    preview.classList.remove('d-none');
                }
            }
        }

        input.addEventListener('change', () => {
            perbaruiTampilan(input.files && input.files[0] ? input.files[0] : null);
        });

        ['dragenter', 'dragover'].forEach((ev) => {
            zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((ev) => {
            zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', (e) => {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (!files || !files.length) return;
            try {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                input.files = dt.files;
                perbaruiTampilan(files[0]);
            } catch {
                perbaruiTampilan(files[0]);
            }
        });
    });

    // 5. Modal Konfirmasi Bootstrap 5 Reusable (pengganti window.confirm)
    const confirmModalEl = document.getElementById('gt-confirm-modal');
    const confirmTitleEl = document.getElementById('gtConfirmTitle');
    const confirmMsgEl = document.getElementById('gt-confirm-message');
    const confirmBtnEl = document.getElementById('gt-confirm-submit');

    let confirmCallback = null;

    window.gtConfirm = function gtConfirm(opsi) {
        const pesan = opsi.pesan || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        if (!confirmModalEl || !window.bootstrap || !window.bootstrap.Modal) {
            if (window.confirm(pesan) && typeof opsi.onConfirm === 'function') {
                opsi.onConfirm();
            }
            return;
        }

        const modal = window.bootstrap.Modal.getOrCreateInstance(confirmModalEl);
        if (confirmTitleEl) confirmTitleEl.textContent = opsi.judul || 'Konfirmasi Tindakan';
        if (confirmMsgEl) confirmMsgEl.textContent = pesan;
        if (confirmBtnEl) {
            confirmBtnEl.textContent = opsi.tombol || 'Ya, Lanjutkan';
            confirmBtnEl.className = `btn btn-${opsi.varian || 'danger'} btn-sm fw-semibold`;
            confirmBtnEl.disabled = false;
            confirmBtnEl.classList.remove('is-loading');
        }
        confirmCallback = typeof opsi.onConfirm === 'function' ? opsi.onConfirm : null;
        modal.show();
    };

    if (confirmBtnEl && confirmModalEl) {
        confirmBtnEl.addEventListener('click', () => {
            const cb = confirmCallback;
            confirmCallback = null;
            confirmBtnEl.disabled = true;
            confirmBtnEl.classList.add('is-loading');
            const modal = window.bootstrap.Modal.getOrCreateInstance(confirmModalEl);
            modal.hide();
            if (cb) cb();
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmAccepted === '1') return;
            e.preventDefault();
            window.gtConfirm({
                judul: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                pesan: form.dataset.confirm,
                tombol: form.dataset.confirmBtn || 'Ya, Lanjutkan',
                varian: form.dataset.confirmVariant || 'danger',
                onConfirm: () => {
                    form.dataset.confirmAccepted = '1';
                    form.submit();
                },
            });
        });
    });
});
