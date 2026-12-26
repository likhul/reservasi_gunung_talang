document.addEventListener('DOMContentLoaded', () => {
    const shell = document.getElementById('petugas-shell');
    const toggleBtn = document.getElementById('btn-toggle-sidebar');
    const nav = document.querySelector('#sidebarPetugas nav');

    if (nav) {
        const SCROLL_KEY = 'gt_petugas_sidebar_scroll';
        try {
            const savedScroll = sessionStorage.getItem(SCROLL_KEY);
            if (savedScroll !== null) {
                nav.scrollTop = parseInt(savedScroll, 10) || 0;
            }
            const activeLink = nav.querySelector('.gt-sidebar-link.active');
            if (activeLink) {
                activeLink.scrollIntoView({ block: 'nearest' });
            }
        } catch {
            // Abaikan jika penyimpanan sesi dibatasi browser.
        }

        const simpanScroll = () => {
            try {
                sessionStorage.setItem(SCROLL_KEY, String(nav.scrollTop));
            } catch {
                // Abaikan jika penyimpanan sesi dibatasi browser.
            }
        };

        nav.addEventListener('scroll', simpanScroll, { passive: true });
        nav.querySelectorAll('.gt-sidebar-link').forEach((link) => {
            link.addEventListener('click', simpanScroll);
        });
    }

    if (!shell || !toggleBtn) return;

    const STORAGE_KEY = 'gt_petugas_sidebar_collapsed';

    const terapkan = (collapsed) => {
        shell.classList.toggle('is-sidebar-collapsed', collapsed);
        toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        toggleBtn.setAttribute('title', collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
    };

    try {
        if (localStorage.getItem(STORAGE_KEY) === '1') {
            terapkan(true);
        }
    } catch {
        // Abaikan jika penyimpanan lokal dibatasi browser.
    }

    toggleBtn.addEventListener('click', () => {
        const next = !shell.classList.contains('is-sidebar-collapsed');
        terapkan(next);
        try {
            localStorage.setItem(STORAGE_KEY, next ? '1' : '0');
        } catch {
            // Abaikan jika penyimpanan lokal dibatasi browser.
        }
    });
});
