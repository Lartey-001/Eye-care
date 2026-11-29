/**
 * Guided booking form (§4.2). Turns the five <fieldset data-step> sections into a stepper:
 * one step at a time, browser validation before moving on, organisation fields only for group
 * requests, and a review summary before sending. Without JavaScript every step is shown at once
 * and the form still submits; the server validates everything regardless.
 */
export default function bookingForm(form) {
    const steps = Array.from(form.querySelectorAll('[data-step]'));
    const indicators = Array.from(form.querySelectorAll('[data-step-indicator]'));
    const counter = form.querySelector('[data-step-counter]');
    const back = form.querySelector('[data-step-back]');
    const next = form.querySelector('[data-step-next]');
    const submit = form.querySelector('[data-submit]');
    const groupSection = form.querySelector('[data-group-only]');
    const groupInputs = Array.from(form.querySelectorAll('[data-group-required]'));

    if (steps.length === 0 || !back || !next || !submit) {
        return;
    }

    let current = 0;

    const isGroupRequest = () => {
        const selected = form.querySelector('input[name="request_type"]:checked');
        return Boolean(selected && selected.value !== 'individual');
    };

    const syncGroupFields = () => {
        const group = isGroupRequest();
        if (groupSection) {
            groupSection.hidden = !group;
        }
        groupInputs.forEach((input) => {
            input.required = group;
            input.disabled = !group;
        });
    };

    const fieldValue = (name) => {
        const fields = Array.from(form.elements).filter((element) => element.name === name);
        const field = fields.find((element) => element.type !== 'radio' || element.checked);

        if (!field || field.disabled) {
            return '';
        }
        if (field.type === 'radio') {
            return field.dataset.label ?? field.value;
        }
        if (field.type === 'date' && field.value) {
            const date = new Date(`${field.value}T00:00:00`);
            return date.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }
        return field.value.trim();
    };

    const fillReview = () => {
        form.querySelectorAll('[data-review]').forEach((cell) => {
            const value = fieldValue(cell.dataset.review);
            cell.textContent = value || '—';
            const row = cell.closest('[data-review-row]');
            if (row) {
                const optional = ['alternative_date', 'requester_notes', 'organisation_name'].includes(cell.dataset.review);
                row.hidden = optional && !value;
            }
        });
    };

    const stepIsValid = (step) => {
        const fields = Array.from(step.querySelectorAll('input, select, textarea')).filter((field) => !field.disabled);
        const invalid = fields.find((field) => !field.checkValidity());
        if (invalid) {
            invalid.reportValidity();
            invalid.focus({ preventScroll: false });
            return false;
        }
        return true;
    };

    const show = (index, { focus = true } = {}) => {
        current = Math.max(0, Math.min(index, steps.length - 1));
        const last = current === steps.length - 1;

        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== current;
        });
        indicators.forEach((indicator, stepIndex) => {
            indicator.dataset.state = stepIndex < current ? 'done' : stepIndex === current ? 'current' : 'upcoming';
        });
        if (counter) {
            counter.textContent = `Step ${current + 1} of ${steps.length}`;
        }

        back.hidden = current === 0;
        next.hidden = last;
        submit.hidden = !last;

        if (last) {
            fillReview();
        }
        if (focus) {
            steps[current].querySelector('[data-step-heading]')?.focus();
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    next.addEventListener('click', () => {
        if (stepIsValid(steps[current])) {
            show(current + 1);
        }
    });

    back.addEventListener('click', () => show(current - 1));

    form.addEventListener('change', (event) => {
        if (event.target.name === 'request_type') {
            syncGroupFields();
        }
    });

    form.addEventListener('submit', (event) => {
        const invalidStep = steps.findIndex((step) => {
            const fields = Array.from(step.querySelectorAll('input, select, textarea')).filter((field) => !field.disabled);
            return fields.some((field) => !field.checkValidity());
        });

        if (invalidStep !== -1) {
            event.preventDefault();
            show(invalidStep);
            stepIsValid(steps[invalidStep]);
            return;
        }

        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
    });

    // Start on the first step that has a server-side error, otherwise on step 1.
    const firstWithError = steps.findIndex((step) => step.querySelector('[aria-invalid="true"], [data-field-error]'));

    syncGroupFields();
    show(firstWithError === -1 ? 0 : firstWithError, { focus: firstWithError !== -1 });
}
