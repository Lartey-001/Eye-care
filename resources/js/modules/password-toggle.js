/**
 * Show/Hide password for one password field (data-module="password-toggle" on the field's wrapper).
 * Each field has its own button, so several fields on a page toggle independently. The value is untouched:
 * only the input's type changes. Fields are set back to "password" before the form is sent, so browsers
 * and password managers treat them as passwords.
 */
export default function init(wrapper) {
    const button = wrapper.querySelector('[data-password-toggle]');
    const input = wrapper.querySelector('input');

    if (!button || !input) {
        return;
    }

    const showIcon = button.querySelector('[data-password-icon="show"]');
    const hideIcon = button.querySelector('[data-password-icon="hide"]');

    const setVisible = (visible) => {
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        showIcon?.classList.toggle('hidden', visible);
        hideIcon?.classList.toggle('hidden', !visible);
    };

    button.addEventListener('click', () => setVisible(input.type === 'password'));

    input.form?.addEventListener('submit', () => setVisible(false));
}
