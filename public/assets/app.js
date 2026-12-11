'use strict';

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-debounce-search]').forEach(function (form) {
        let searchTimer;
        form.querySelectorAll('input[type="search"]').forEach(function (input) {
            input.addEventListener('input', function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    form.requestSubmit();
                }, 500);
            });
        });
        form.addEventListener('submit', function () {
            window.clearTimeout(searchTimer);
        });
    });

    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }
            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');
            const button = form.querySelector('button[type="submit"]');
            if (!button) {
                return;
            }
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('aria-hidden', 'true');
            button.replaceChildren(spinner, document.createTextNode('Traitement en cours…'));
            button.disabled = true;
        });
    });

    const container = document.querySelector('[data-reservation-lines]');
    const template = document.getElementById('reservation-line-template');
    const addButton = document.querySelector('[data-add-line]');
    if (container && template && addButton) {
        let nextIndex = 0;
        container.querySelectorAll('[data-line-row]').forEach(function (row) {
            const index = Number.parseInt(row.dataset.index, 10);
            if (Number.isInteger(index)) {
                nextIndex = Math.max(nextIndex, index + 1);
            }
        });

        addButton.addEventListener('click', function () {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            container.insertAdjacentHTML('beforeend', html);
            nextIndex += 1;
        });

        container.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-line]');
            if (!button) {
                return;
            }
            const rows = container.querySelectorAll('[data-line-row]');
            const row = button.closest('[data-line-row]');
            if (rows.length > 1) {
                row.remove();
                return;
            }
            const select = row.querySelector('select');
            const input = row.querySelector('input[type="number"]');
            if (select) {
                select.value = '';
            }
            if (input) {
                input.value = '1';
            }
        });
    }
});
