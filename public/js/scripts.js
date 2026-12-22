function initializeVehicleCatalogForms() {
    document.querySelectorAll('[data-vehicle-catalog-form]').forEach((form) => {
        if (form.dataset.catalogInitialized) return;
        form.dataset.catalogInitialized = 'true';

        const typeSelect = form.querySelector('[data-catalog-type]');
        const makeSelect = form.querySelector('[data-catalog-make]');
        const modelSelect = form.querySelector('[data-catalog-model]');
        const customMakeField = form.querySelector('[data-custom-make-field]');
        const customMakeInput = form.querySelector('[data-custom-make]');
        const customModelField = form.querySelector('[data-custom-model-field]');
        const customModelInput = form.querySelector('[data-custom-model]');

        if (!typeSelect || !makeSelect || !modelSelect) return;

        const replaceOptions = (select, items, placeholder, selectedValue = '', includeOther = false) => {
            select.replaceChildren(new Option(placeholder, ''));
            items.forEach((item) => select.add(new Option(item.name, String(item.id))));

            if (includeOther) {
                select.add(new Option(
                    select === makeSelect ? 'Minha marca não aparece' : 'Meu modelo não aparece',
                    'other',
                ));
            }

            select.value = String(selectedValue ?? '');
        };

        const updateCustomFields = () => {
            const customMake = makeSelect.value === 'other';
            const customModel = modelSelect.value === 'other';

            typeSelect.required = !customMake;
            if (customMakeField) customMakeField.hidden = !customMake;
            if (customMakeInput) customMakeInput.required = customMake;
            if (customModelField) customModelField.hidden = !customModel;
            if (customModelInput) customModelInput.required = customModel;
        };

        const fetchOptions = async (url) => {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error('Não foi possível carregar as opções do catálogo.');

            return response.json();
        };

        const loadModels = async (selectedValue = '') => {
            const makeId = makeSelect.value;

            if (makeId === 'other') {
                replaceOptions(modelSelect, [], 'Informe o modelo abaixo', 'other');
                modelSelect.disabled = false;
                updateCustomFields();
                return;
            }

            replaceOptions(modelSelect, [], 'Selecione o modelo');
            modelSelect.disabled = !makeId;

            if (!makeId) {
                updateCustomFields();
                return;
            }

            try {
                const url = modelSelect.dataset.urlTemplate.replace('__MAKE__', encodeURIComponent(makeId));
                const models = await fetchOptions(url);
                replaceOptions(modelSelect, models, 'Selecione o modelo', selectedValue, true);
            } catch (error) {
                console.error(error);
                replaceOptions(modelSelect, [], 'Catálogo indisponível', 'other', true);
            }

            modelSelect.disabled = false;
            updateCustomFields();
        };

        const loadMakes = async (selectedValue = '') => {
            const typeId = typeSelect.value;
            replaceOptions(makeSelect, [], 'Selecione a marca');
            replaceOptions(modelSelect, [], 'Selecione o modelo');
            modelSelect.disabled = true;
            makeSelect.disabled = !typeId;

            if (!typeId) {
                updateCustomFields();
                return;
            }

            try {
                const url = makeSelect.dataset.urlTemplate.replace('__TYPE__', encodeURIComponent(typeId));
                const makes = await fetchOptions(url);
                replaceOptions(makeSelect, makes, 'Selecione a marca', selectedValue, true);
            } catch (error) {
                console.error(error);
                replaceOptions(makeSelect, [], 'Catálogo indisponível', 'other', true);
            }

            makeSelect.disabled = false;
            await loadModels('');
        };

        typeSelect.addEventListener('change', () => loadMakes());
        makeSelect.addEventListener('change', () => loadModels());
        modelSelect.addEventListener('change', updateCustomFields);

        if (makeSelect.value === 'other') {
            loadModels('other');
        } else if (makeSelect.value) {
            loadModels(modelSelect.value);
        }

        updateCustomFields();
    });
}

document.addEventListener('DOMContentLoaded', initializeVehicleCatalogForms);
document.addEventListener('livewire:navigated', initializeVehicleCatalogForms);
