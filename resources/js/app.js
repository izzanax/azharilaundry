const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('#mobileMenu');
const overlay = document.querySelector('#mobileOverlay');
const mobileBreakpoint = window.matchMedia('(max-width: 760px)');

if (sidebar && menuButton && overlay) {
    const setMenuState = (open, restoreFocus = false) => {
        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('show', open && mobileBreakpoint.matches);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        sidebar.inert = mobileBreakpoint.matches && !open;

        if (open) {
            sidebar.querySelector('.nav-item')?.focus();
        } else if (restoreFocus) {
            menuButton.focus();
        }
    };

    const adaptToViewport = () => {
        if (!mobileBreakpoint.matches) {
            sidebar.inert = false;
            overlay.classList.remove('show');
            sidebar.classList.remove('open');
            menuButton.setAttribute('aria-expanded', 'false');
        } else {
            sidebar.inert = !sidebar.classList.contains('open');
        }
    };

    menuButton.addEventListener('click', () => setMenuState(true));
    overlay.addEventListener('click', () => setMenuState(false, true));
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileBreakpoint.matches) setMenuState(false);
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setMenuState(false, true);
        }
    });
    mobileBreakpoint.addEventListener('change', adaptToViewport);
    adaptToViewport();
}
