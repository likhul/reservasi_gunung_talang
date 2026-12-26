// Animasi ringan: hitung naik angka (data-count-to) dan fade-up saat terlihat (data-reveal).
// Tanpa JS atau saat prefers-reduced-motion, konten tampil langsung apa adanya.
document.addEventListener('DOMContentLoaded', () => {
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (kurangiGerak) return;

    // Smooth scroll Lenis (desktop wheel lembut, sentuh HP tetap native, jeda saat modal/offcanvas buka).
    if (typeof window.Lenis === 'function') {
        const lenis = new window.Lenis({
            duration: 1.05,
            smoothWheel: true,
            syncTouch: false,
        });

        const raf = (waktu) => {
            lenis.raf(waktu);
            requestAnimationFrame(raf);
        };
        requestAnimationFrame(raf);

        document.addEventListener('show.bs.modal', () => lenis.stop());
        document.addEventListener('hidden.bs.modal', () => lenis.start());
        document.addEventListener('show.bs.offcanvas', () => lenis.stop());
        document.addEventListener('hidden.bs.offcanvas', () => lenis.start());
    }

    if (!('IntersectionObserver' in window)) return;

    document.documentElement.classList.add('gt-anim');

    function hitung(el) {
        const target = parseInt(el.dataset.countTo, 10);
        if (Number.isNaN(target) || target <= 0) return;

        const durasi = 900;
        const mulai = performance.now();
        const langkah = (sekarang) => {
            const p = Math.min(1, (sekarang - mulai) / durasi);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(target * eased));
            if (p < 1) requestAnimationFrame(langkah);
        };
        el.textContent = '0';
        requestAnimationFrame(langkah);
    }

    document.querySelectorAll('[data-stagger]').forEach((wrap) => {
        const jeda = parseInt(wrap.dataset.stagger || '60', 10);
        Array.from(wrap.children).forEach((child, i) => {
            child.style.setProperty('--gt-stagger', `${Math.min(i, 8) * jeda}ms`);
        });
    });

    const pengamat = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            if (el.hasAttribute('data-reveal') || el.hasAttribute('data-stagger')) {
                el.classList.add('is-visible');
            }
            if (el.hasAttribute('data-count-to')) hitung(el);
            pengamat.unobserve(el);
        });
    }, { threshold: 0.15 });

    document.querySelectorAll('[data-reveal], [data-stagger], [data-count-to]').forEach((el) => pengamat.observe(el));
});
