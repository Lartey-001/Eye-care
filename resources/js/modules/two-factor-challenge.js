/**
 * Two-factor challenge: switches between the authenticator-code field and the recovery-code field.
 * Without JavaScript both fields are shown and either may be used.
 */
export default function twoFactorChallenge(form) {
    const codePanel = form.querySelector('[data-panel="code"]');
    const recoveryPanel = form.querySelector('[data-panel="recovery"]');
    const toggles = form.querySelectorAll('[data-toggle-panel]');

    if (!codePanel || !recoveryPanel) {
        return;
    }

    const show = (panel) => {
        const useRecovery = panel === 'recovery';
        recoveryPanel.hidden = !useRecovery;
        codePanel.hidden = useRecovery;
        (useRecovery ? recoveryPanel : codePanel).querySelector('input')?.focus();

        // Only the visible field is submitted.
        codePanel.querySelector('input').disabled = useRecovery;
        recoveryPanel.querySelector('input').disabled = !useRecovery;

        toggles.forEach((toggle) => {
            toggle.hidden = toggle.dataset.togglePanel === panel;
        });
    };

    toggles.forEach((toggle) => toggle.addEventListener('click', () => show(toggle.dataset.togglePanel)));

    show(form.dataset.initialPanel === 'recovery' ? 'recovery' : 'code');
}
