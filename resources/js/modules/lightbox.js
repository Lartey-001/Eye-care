/**
 * Gallery lightbox. Enhances a list of [data-lightbox-item] links (which open the full image
 * without JavaScript) with an accessible <dialog>: arrow keys / buttons to navigate, Escape to close.
 */
export default function lightbox(container) {
    const items = Array.from(container.querySelectorAll('[data-lightbox-item]'));

    if (items.length === 0 || typeof HTMLDialogElement === 'undefined') {
        return;
    }

    const dialog = buildDialog();
    document.body.append(dialog);

    const image = dialog.querySelector('img');
    const caption = dialog.querySelector('[data-caption]');
    const details = dialog.querySelector('[data-details]');
    const counter = dialog.querySelector('[data-counter]');
    const previous = dialog.querySelector('[data-previous]');
    const next = dialog.querySelector('[data-next]');

    let current = 0;
    let lastTrigger = null;

    const show = (index) => {
        current = (index + items.length) % items.length;
        const item = items[current];
        const thumbnail = item.querySelector('img');

        image.src = item.href;
        image.alt = thumbnail?.alt ?? '';
        caption.textContent = item.dataset.caption ?? '';
        details.textContent = item.dataset.details ?? '';
        details.hidden = !item.dataset.details;
        counter.textContent = `${current + 1} of ${items.length}`;

        const single = items.length === 1;
        previous.hidden = single;
        next.hidden = single;
    };

    items.forEach((item, index) => {
        item.addEventListener('click', (event) => {
            event.preventDefault();
            lastTrigger = item;
            show(index);
            dialog.showModal();
        });
    });

    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            show(current - 1);
        } else if (event.key === 'ArrowRight') {
            show(current + 1);
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        lastTrigger?.focus();
    });
}

function buildDialog() {
    const dialog = document.createElement('dialog');
    dialog.className = 'ui-modal m-auto w-[calc(100%-1.5rem)] max-w-5xl overflow-visible bg-transparent p-0';
    dialog.setAttribute('aria-label', 'Photograph viewer');

    dialog.innerHTML = `
        <figure class="overflow-hidden rounded-2xl bg-ink-950 shadow-raised">
            <div class="relative flex items-center justify-center bg-black">
                <img class="max-h-[75vh] w-auto max-w-full object-contain" alt="">
                <button type="button" data-previous class="absolute left-2 rounded-full bg-black/50 p-2.5 text-white hover:bg-black/70 sm:left-4" aria-label="Previous photograph">
                    <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </button>
                <button type="button" data-next class="absolute right-2 rounded-full bg-black/50 p-2.5 text-white hover:bg-black/70 sm:right-4" aria-label="Next photograph">
                    <svg aria-hidden="true" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                </button>
            </div>
            <figcaption class="flex items-start justify-between gap-4 px-5 py-4 text-sm text-ink-100">
                <div>
                    <p data-caption class="font-medium text-white"></p>
                    <p data-details class="mt-1 text-xs text-ink-300"></p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span data-counter class="text-xs text-ink-300"></span>
                    <button type="button" data-close class="rounded-lg px-3 py-1.5 font-semibold text-white ring-1 ring-white/20 hover:bg-white/10">Close</button>
                </div>
            </figcaption>
        </figure>`;

    return dialog;
}
