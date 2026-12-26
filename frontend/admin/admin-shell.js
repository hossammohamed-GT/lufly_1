(() => {
    const shell = document.querySelector('.admin-shell');
    if (!shell) return;

    const sidebar = shell.querySelector('[data-admin-sidebar]');
    const toggle = shell.querySelector('[data-admin-menu-toggle]');
    const backdrop = shell.querySelector('[data-admin-menu-close]');
    if (!sidebar || !toggle || !backdrop) return;

    const setOpen = (open) => {
        shell.classList.toggle('admin-menu-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        backdrop.hidden = !open;
        if (open) {
            const firstLink = sidebar.querySelector('a');
            if (firstLink && window.matchMedia('(max-width: 900px)').matches) firstLink.focus({ preventScroll: true });
        }
    };

    const returnFocus = () => {
        try {
            toggle.focus({ preventScroll: true });
        } catch (error) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(!shell.classList.contains('admin-menu-open')));
    backdrop.addEventListener('click', () => {
        setOpen(false);
        returnFocus();
    });
    sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && shell.classList.contains('admin-menu-open')) {
            setOpen(false);
            returnFocus();
        }
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) setOpen(false);
    });
})();
