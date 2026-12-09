'use strict';

const routeInputs = document.querySelectorAll('input[name="ruta"]');
const routeDisclaimer = document.querySelector('.route-disclaimer');

if (routeInputs.length > 0 && routeDisclaimer) {
    const updateRouteNote = () => {
        const selectedRoute = document.querySelector('input[name="ruta"]:checked');
        if (!selectedRoute) {
            return;
        }

        routeDisclaimer.textContent = selectedRoute.value === 'R01'
            ? 'R01 es una ruta objetivo. Seleccionarla no registra ni confirma que se haya recibido una RFQ.'
            : 'R00 es independiente de R01. Identificar un cargo o canal no implica que se haya recibido una RFQ.';

        document.querySelectorAll('.route-option').forEach((option) => {
            const input = option.querySelector('input[name="ruta"]');
            option.classList.toggle('is-selected', input.checked);
        });
    };

    routeInputs.forEach((input) => input.addEventListener('change', updateRouteNote));
    updateRouteNote();
}

const expedienteForm = document.querySelector('.expediente-form');
if (expedienteForm) {
    expedienteForm.addEventListener('submit', () => {
        const submitButton = expedienteForm.querySelector('button[type="submit"]');
        const submitLabel = expedienteForm.querySelector('[data-submit-label]');
        if (submitButton && submitLabel && expedienteForm.checkValidity()) {
            submitButton.disabled = true;
            submitLabel.textContent = 'Guardando…';
        }
    });
}

const directoryFilters = document.querySelector('[data-directory-filters]');
if (directoryFilters) {
    const searchInput = directoryFilters.querySelector('#directory-search');
    const familySelect = directoryFilters.querySelector('#directory-family');
    const levelSelect = directoryFilters.querySelector('#directory-level');
    const evidenceSelect = directoryFilters.querySelector('#directory-evidence');
    const vigencySelect = directoryFilters.querySelector('#directory-vigency');
    const resetButton = directoryFilters.querySelector('[data-directory-reset]');
    const resultSummary = directoryFilters.querySelector('[data-directory-results]');
    const cargoRows = [...document.querySelectorAll('[data-directory-cargo]')];
    const personCards = [...document.querySelectorAll('[data-directory-person]')];
    const cargoEmptyRow = document.querySelector('[data-cargo-empty]');
    const personEmptyMessage = document.querySelector('[data-person-empty]');

    const updateDirectory = () => {
        const searchTerm = searchInput.value.trim().toLocaleLowerCase('es');
        const selectedFamily = familySelect.value;
        const selectedLevel = levelSelect.value;
        const selectedEvidence = evidenceSelect.value;
        const selectedVigency = vigencySelect.value;
        let visibleCargoCount = 0;
        let visiblePersonCount = 0;

        cargoRows.forEach((row) => {
            const searchMatches = row.dataset.search.toLocaleLowerCase('es').includes(searchTerm);
            const familyMatches = selectedFamily === '' || row.dataset.family === selectedFamily;
            const levelMatches = selectedLevel === '' || row.dataset.level === selectedLevel;
            const assertionPairs = row.dataset.assertionPairs
                .split('||')
                .filter(Boolean)
                .map((pair) => pair.split('::'));
            const evidenceMatches = selectedEvidence === '' && selectedVigency === ''
                ? true
                : assertionPairs.some(([evidence, vigency]) => (
                    (selectedEvidence === '' || evidence === selectedEvidence)
                    && (selectedVigency === '' || vigency === selectedVigency)
                ));
            const isVisible = searchMatches && familyMatches && levelMatches && evidenceMatches;

            row.hidden = !isVisible;
            if (isVisible) {
                visibleCargoCount += 1;
            }
        });

        personCards.forEach((personCard) => {
            const isVisible = personCard.dataset.search.toLocaleLowerCase('es').includes(searchTerm);
            personCard.hidden = !isVisible;
            if (isVisible) {
                visiblePersonCount += 1;
            }
        });

        cargoEmptyRow.hidden = visibleCargoCount !== 0;
        personEmptyMessage.hidden = visiblePersonCount !== 0;
        resultSummary.textContent = `Cargos: ${visibleCargoCount} de ${cargoRows.length} · Personas: ${visiblePersonCount} de ${personCards.length}`;
    };

    [searchInput].forEach((input) => input.addEventListener('input', updateDirectory));
    [familySelect, levelSelect, evidenceSelect, vigencySelect].forEach(
        (select) => select.addEventListener('change', updateDirectory)
    );

    resetButton.addEventListener('click', () => {
        searchInput.value = '';
        familySelect.value = '';
        levelSelect.value = '';
        evidenceSelect.value = '';
        vigencySelect.value = '';
        updateDirectory();
        searchInput.focus();
    });

    updateDirectory();
}

document.querySelectorAll('[data-p4-assertion-form]').forEach((form) => {
    const primarySource = form.querySelector('[data-p4-primary-source]');
    const associationRows = [...form.querySelectorAll('[data-p4-association-row]')];

    const updateAssociationRequirements = () => {
        associationRows.forEach((row) => {
            const checkbox = row.querySelector('[data-p4-source-checkbox]');
            const result = row.querySelector('[data-p4-association-result]');
            const reason = row.querySelector('[data-p4-association-reason]');
            result.required = checkbox.checked;
            reason.required = checkbox.checked;
        });
    };

    if (primarySource) {
        primarySource.addEventListener('change', () => {
            const selectedSourceId = primarySource.value;
            associationRows.forEach((row) => {
                const checkbox = row.querySelector('[data-p4-source-checkbox]');
                if (checkbox.value === selectedSourceId && selectedSourceId !== '') {
                    checkbox.checked = true;
                }
            });
            updateAssociationRequirements();
        });

    }

    associationRows.forEach((row) => {
        const checkbox = row.querySelector('[data-p4-source-checkbox]');
        checkbox.addEventListener('change', () => {
            if (!checkbox.checked && primarySource && primarySource.value === checkbox.value) {
                primarySource.value = '';
            }
            updateAssociationRequirements();
        });

    });

    updateAssociationRequirements();
});

const r01FileInput = document.querySelector('[data-r01-file]');
const r01JsonInput = document.querySelector('#r01-json');
const r01FileStatus = document.querySelector('[data-r01-file-status]');
if (r01FileInput && r01JsonInput) {
    r01FileInput.addEventListener('change', async () => {
        const [file] = r01FileInput.files;
        if (!file) {
            return;
        }
        try {
            r01JsonInput.value = await file.text();
            if (r01FileStatus) {
                r01FileStatus.textContent = `JSON cargado localmente: ${file.name}`;
            }
        } catch {
            if (r01FileStatus) {
                r01FileStatus.textContent = 'No se pudo leer el archivo seleccionado.';
            }
        }
    });
}

const r01AcceptForm = document.querySelector('[data-r01-accept-form]');
if (r01AcceptForm) {
    r01AcceptForm.addEventListener('submit', (event) => {
        if (!window.confirm('¿Confirmas guardar las acciones de este plan R01 como Pendiente?')) {
            event.preventDefault();
        }
    });
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const printButton = event.target.closest('[data-r01-print]');
    if (!printButton) {
        return;
    }

    event.preventDefault();
    window.print();
});
