/**
 * Cloudflare Turnstile spam check, loaded only when it is needed (Phase 6.3 performance).
 *
 * The Cloudflare script used to load with the page, which delayed the page's "load" event by over a second on
 * mobile connections. It now loads the first time the visitor interacts with the form, or a few seconds after
 * the page has loaded, whichever comes first, so the check is ready long before the last step.
 *
 * Protection is unchanged: the server still rejects any request without a valid Turnstile token
 * (StoreBookingRequest → TurnstileToken rule, verified with Cloudflare). Without JavaScript Turnstile cannot run,
 * exactly as before.
 */
const SCRIPT = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=acuvistaTurnstileReady';
const FALLBACK_DELAY_MS = 3000;

export default function turnstile(container) {
    const form = container.closest('form');
    let requested = false;

    const render = () => {
        if (container.dataset.rendered) {
            return;
        }
        container.dataset.rendered = 'true';
        window.turnstile.render(container, {
            sitekey: container.dataset.sitekey,
            theme: container.dataset.theme || 'light',
            size: container.dataset.size || 'flexible',
        });
    };

    const load = () => {
        if (requested) {
            return;
        }
        requested = true;

        if (window.turnstile) {
            render();
            return;
        }
        window.acuvistaTurnstileReady = render;
        const script = document.createElement('script');
        script.src = SCRIPT;
        script.async = true;
        document.head.append(script);
    };

    // First interaction with the booking form.
    ['pointerdown', 'keydown', 'focusin', 'touchstart'].forEach((type) => {
        (form ?? document).addEventListener(type, load, { once: true, passive: true });
    });

    // Safety net: load anyway shortly after the page has finished loading.
    const later = () => window.setTimeout(load, FALLBACK_DELAY_MS);
    if (document.readyState === 'complete') {
        later();
    } else {
        window.addEventListener('load', later, { once: true });
    }
}
