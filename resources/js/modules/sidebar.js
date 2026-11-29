/**
 * Off-canvas navigation drawer for the application shell on small screens.
 *
 * Markup: a container with data-module="sidebar" holding an .app-sidebar element,
 * [data-sidebar-open] buttons and [data-sidebar-close] buttons.
 */
export default function sidebar(root) {
    const panel = root.querySelector('.app-sidebar');
    const openButtons = root.querySelectorAll('[data-sidebar-open]');
    const closeButtons = root.querySelectorAll('[data-sidebar-close]');

    if (!panel) {
        return;
    }

    let lastTrigger = null;

    const setExpanded = (expanded) => {
        openButtons.forEach((button) => button.setAttribute('aria-expanded', String(expanded)));
    };

    const open = (trigger) => {
        lastTrigger = trigger;
        panel.setAttribute('data-open', '');
        document.body.classList.add('overflow-hidden');
        setExpanded(true);
        panel.querySelector('[data-sidebar-close]')?.focus();
    };

    const close = () => {
        if (!panel.hasAttribute('data-open')) {
            return;
        }
        panel.removeAttribute('data-open');
        document.body.classList.remove('overflow-hidden');
        setExpanded(false);
        lastTrigger?.focus();
    };

    openButtons.forEach((button) => button.addEventListener('click', () => open(button)));
    closeButtons.forEach((button) => button.addEventListener('click', close));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
        if (event.matches) {
            close();
        }
    });
}
