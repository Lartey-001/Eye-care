/**
 * Reloads the page after data-seconds (default 10) while something is still in progress,
 * e.g. photographs being processed in the background. Paused while the user is typing or has
 * ticked checkboxes, so a reload never throws away their selection.
 */
export default function autoRefresh(element) {
    const seconds = Number(element.dataset.seconds || 10);

    window.setTimeout(function reloadWhenIdle() {
        const busy = document.querySelector('input[type="checkbox"]:checked, input:focus, textarea:focus, select:focus');
        if (busy) {
            window.setTimeout(reloadWhenIdle, seconds * 1000);
            return;
        }
        window.location.reload();
    }, seconds * 1000);
}
