/**
 * Gallery upload form: shows the consent fields for the chosen option, previews the selected photographs,
 * accepts drag and drop, and warns about files that are too large or of the wrong type before uploading.
 * Without JavaScript the plain file input and all consent fields work as normal.
 */
export default function galleryUpload(form) {
    const input = form.querySelector('input[type="file"][name="photos[]"]');
    const dropzone = form.querySelector('[data-dropzone]');
    const summary = form.querySelector('[data-photo-summary]');
    const previews = form.querySelector('[data-photo-previews]');
    const warning = form.querySelector('[data-photo-warning]');
    const submit = form.querySelector('[data-submit]');
    const maxBytes = Number(form.dataset.maxMb || 20) * 1024 * 1024;
    const maxFiles = Number(form.dataset.maxFiles || 40);
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];

    // Consent option: show only the relevant panel.
    const panels = form.querySelectorAll('[data-consent-panel]');
    const syncConsent = () => {
        const mode = form.querySelector('input[name="consent_mode"]:checked')?.value
            ?? form.querySelector('input[name="consent_mode"]')?.value;
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.consentPanel !== mode;
        });
    };
    form.addEventListener('change', (event) => {
        if (event.target.name === 'consent_mode') {
            syncConsent();
        }
    });
    syncConsent();

    if (!input) {
        return;
    }

    const formatSize = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.round(bytes / 1024)} KB`);

    const render = () => {
        const files = Array.from(input.files);
        previews.replaceChildren();

        const problems = [];
        if (files.length > maxFiles) {
            problems.push(`Choose at most ${maxFiles} photographs at a time.`);
        }

        files.forEach((file) => {
            const tooBig = file.size > maxBytes;
            const wrongType = !allowed.includes(file.type);
            if (tooBig) {
                problems.push(`${file.name} is larger than ${form.dataset.maxMb} MB.`);
            }
            if (wrongType) {
                problems.push(`${file.name} is not a JPEG, PNG or WebP photograph.`);
            }

            const item = document.createElement('li');
            item.className = 'relative aspect-square overflow-hidden rounded-lg bg-slate-100 ring-1 ' + (tooBig || wrongType ? 'ring-red-500' : 'ring-slate-200');

            if (!wrongType) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = '';
                img.className = 'size-full object-cover';
                img.onload = () => URL.revokeObjectURL(img.src);
                item.append(img);
            }

            const label = document.createElement('span');
            label.className = 'absolute inset-x-0 bottom-0 truncate bg-black/55 px-1.5 py-0.5 text-[10px] text-white';
            label.textContent = file.name;
            item.append(label);
            previews.append(item);
        });

        const total = files.reduce((sum, file) => sum + file.size, 0);
        summary.textContent = files.length === 0
            ? 'No photographs selected'
            : `${files.length} photograph${files.length === 1 ? '' : 's'} selected · ${formatSize(total)}`;

        warning.hidden = problems.length === 0;
        warning.textContent = problems.join(' ');
        if (submit) {
            submit.disabled = problems.length > 0;
        }
    };

    input.addEventListener('change', render);

    if (dropzone) {
        ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.setAttribute('data-dragging', '');
        }));
        ['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.removeAttribute('data-dragging');
        }));
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer?.files?.length) {
                input.files = event.dataTransfer.files;
                render();
            }
        });
    }

    form.addEventListener('submit', () => {
        if (submit) {
            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');
            submit.textContent = 'Uploading…';
        }
    });
}
