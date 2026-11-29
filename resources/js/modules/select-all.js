/**
 * "Select all" for a list of checkboxes: the element holds a [data-select-all] checkbox and
 * [data-select-item] checkboxes. Without JavaScript each checkbox still works on its own.
 */
export default function selectAll(container) {
    const master = container.querySelector('[data-select-all]');
    const items = () => Array.from(container.querySelectorAll('[data-select-item]'));
    const counter = container.querySelector('[data-selected-count]');

    if (!master) {
        return;
    }

    master.hidden = false;
    master.closest('[hidden]')?.removeAttribute('hidden');

    const sync = () => {
        const all = items();
        const checked = all.filter((item) => item.checked).length;
        master.checked = checked > 0 && checked === all.length;
        master.indeterminate = checked > 0 && checked < all.length;
        if (counter) {
            counter.textContent = checked === 0 ? '' : `${checked} selected`;
        }
    };

    master.addEventListener('change', () => {
        items().forEach((item) => {
            item.checked = master.checked;
        });
        sync();
    });

    container.addEventListener('change', (event) => {
        if (event.target.matches('[data-select-item]')) {
            sync();
        }
    });

    sync();
}
