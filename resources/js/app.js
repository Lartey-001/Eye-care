/**
 * Application entry point.
 *
 * Pages declare the behaviour they need with data-module="name" (space-separated for several).
 * Only those modules are downloaded, each from resources/js/modules/<name>.js, and each module's
 * default export is called with the element. Pages are fully usable before (and without) this script.
 */
const modules = import.meta.glob('./modules/*.js');

function loadModules(root = document) {
    root.querySelectorAll('[data-module]').forEach((element) => {
        const names = element.dataset.module.split(/\s+/).filter(Boolean);

        names.forEach(async (name) => {
            const loader = modules[`./modules/${name}.js`];

            if (!loader) {
                console.warn(`Unknown module "${name}"`, element);
                return;
            }

            const initialisedKey = `module${name.replace(/(^|-)(\w)/g, (_, __, c) => c.toUpperCase())}Ready`;
            if (element.dataset[initialisedKey]) {
                return;
            }
            element.dataset[initialisedKey] = 'true';

            try {
                const { default: init } = await loader();
                init(element);
            } catch (error) {
                console.error(`Module "${name}" failed to initialise`, error);
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => loadModules());
} else {
    loadModules();
}
