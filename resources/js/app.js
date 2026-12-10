document.querySelectorAll('[data-account-dropdown]').forEach((dropdown) => {
    const trigger = dropdown.querySelector('.account-trigger');
    const menu = dropdown.querySelector('.account-dropdown-menu');

    if (!trigger || !menu) return;

    const setOpen = (open) => {
        trigger.setAttribute('aria-expanded', String(open));
        menu.hidden = !open;
    };

    trigger.addEventListener('click', () => {
        setOpen(trigger.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) setOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            trigger.focus();
        }
    });

    menu.addEventListener('click', (event) => {
        if (event.target.closest('a.dropdown-item')) setOpen(false);
    });
});
