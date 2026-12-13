/* ==========================================================================
   LOGIKA MENU DRAWER MOBILE (public/js/sidebar-menu.js)
   Mengatur buka/tutup sidebar pada layar <= 820px lewat class `.is-menu-open`
   ========================================================================== */
const sidebar = document.querySelector('.app-sidebar');
const menuToggle = document.querySelector('#sidebar-menu-toggle');
const menuBackdrop = document.querySelector('#sidebar-menu-backdrop');

if (sidebar && menuToggle && menuBackdrop) {
    // Helper tunggal untuk sinkronisasi class CSS & atribut aksesibilitas (aria-*)
    const setMenuOpen = (isOpen) => {
        sidebar.classList.toggle('is-menu-open', isOpen);
        document.body.classList.toggle('sidebar-menu-open', isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    };

    // 1. Klik tombol hamburger -> toggle buka/tutup
    menuToggle.addEventListener('click', () => {
        setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
    });

    // 2. Klik area gelap (backdrop) -> tutup drawer
    menuBackdrop.addEventListener('click', () => setMenuOpen(false));

    // 3. Klik link menu atau tombol keluar -> otomatis tutup drawer
    sidebar.querySelectorAll('.sidebar-nav a').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });
    sidebar.querySelector('.sidebar-account form')?.addEventListener('submit', () => setMenuOpen(false));

    // 4. Klik di luar sidebar -> tutup drawer
    document.addEventListener('click', (event) => {
        if (!sidebar.contains(event.target)) {
            setMenuOpen(false);
        }
    });

    // 5. Tekan tombol Escape -> tutup drawer & kembalikan fokus ke tombol menu
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });

    // 6. Jika layar dilebarkan lagi > 820px -> pastikan state drawer direset
    window.addEventListener('resize', () => {
        if (window.innerWidth > 820) {
            setMenuOpen(false);
        }
    });
}
