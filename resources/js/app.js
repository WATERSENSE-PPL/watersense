import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const initializeDependentSelects = () => {
    document.querySelectorAll('[data-dependent-select]').forEach((source) => {
        const target = document.getElementById(source.dataset.dependentSelect);
        if (!(source instanceof HTMLSelectElement) || !(target instanceof HTMLSelectElement)) {
            return;
        }

        const options = Array.from(target.options).filter((option) => option.hasAttribute('data-depends-on'));
        const update = (resetSelection) => {
            const parentValue = source.value;
            const selectedValue = target.value;
            let availableCount = 0;

            options.forEach((option) => {
                const available = parentValue !== '' && option.dataset.dependsOn === parentValue;
                option.hidden = !available;
                option.disabled = !available;
                if (available) availableCount += 1;
            });

            const placeholder = target.options[0];
            placeholder.textContent = parentValue === ''
                ? target.dataset.dependentPlaceholder
                : (availableCount > 0 ? target.dataset.dependentEmpty : target.dataset.dependentNone);
            target.disabled = parentValue === '' || availableCount === 0;

            if (resetSelection || (selectedValue !== '' && !options.some((option) =>
                option.value === selectedValue && option.dataset.dependsOn === parentValue
            ))) {
                target.value = '';
            }
        };

        source.addEventListener('change', () => update(true));
        update(false);
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeDependentSelects, { once: true });
} else {
    initializeDependentSelects();
}
