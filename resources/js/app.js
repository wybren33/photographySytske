import './smooth-scroll';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Knoppen met data-copy-link kopiëren de klantlink.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-link]');
    if (!button || button.dataset.copied) return;

    const label = button.textContent;
    try {
        await navigator.clipboard.writeText(button.dataset.copyLink);
    } catch {
        window.prompt('Kopieer de link:', button.dataset.copyLink);
        return;
    }

    button.dataset.copied = 'true';
    button.textContent = 'Gekopieerd';
    setTimeout(() => {
        button.textContent = label;
        delete button.dataset.copied;
    }, 1800);
});

// Formulieren met data-confirm vragen eerst om bevestiging.
document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !window.confirm(question)) event.preventDefault();
});

// Links met data-submit-form versturen het formulier eromheen (uitloggen).
document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-submit-form]');
    if (!link) return;

    event.preventDefault();
    link.closest('form').submit();
});
