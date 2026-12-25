import './bootstrap';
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
