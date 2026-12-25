{{-- Knoppen om het collectiewachtwoord te tonen, te genereren en te kopiëren.
     Het wachtwoord wordt versleuteld opgeslagen en is later niet meer te zien:
     noteer of verstuur het direct na het opslaan. --}}
<div class="mt-3 flex flex-wrap gap-2">
    <button type="button" data-password-toggle class="rounded-lg border border-gray-600 px-3 py-2 text-sm font-semibold text-gray-200 transition hover:border-cyan-300 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Toon wachtwoord</button>
    <button type="button" data-password-generate class="rounded-lg border border-gray-600 px-3 py-2 text-sm font-semibold text-gray-200 transition hover:border-cyan-300 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Genereer wachtwoord</button>
    <button type="button" data-password-copy class="rounded-lg border border-gray-600 px-3 py-2 text-sm font-semibold text-gray-200 transition hover:border-cyan-300 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Kopieer</button>
    <span data-password-status role="status" class="self-center text-sm text-cyan-200"></span>
</div>
<p class="mt-2 text-sm text-amber-200">Let op: het wachtwoord wordt versleuteld opgeslagen en is daarna niet meer te bekijken. Kopieer het nu voor je klant.</p>
<script nonce="{{ Vite::cspNonce() }}">
    (() => {
        const input = document.getElementById('password');
        const toggle = document.querySelector('[data-password-toggle]');
        const status = document.querySelector('[data-password-status]');
        const setVisible = (visible) => {
            input.type = visible ? 'text' : 'password';
            toggle.textContent = visible ? 'Verberg wachtwoord' : 'Toon wachtwoord';
        };

        toggle.addEventListener('click', () => setVisible(input.type === 'password'));

        document.querySelector('[data-password-generate]').addEventListener('click', () => {
            // Leesbaar wachtwoord zonder verwarrende tekens (0/O, 1/l/I).
            const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            const values = crypto.getRandomValues(new Uint32Array(12));
            input.value = Array.from(values, (value) => chars[value % chars.length]).join('');
            setVisible(true);
            status.textContent = 'Nieuw wachtwoord ingevuld.';
        });

        document.querySelector('[data-password-copy]').addEventListener('click', async () => {
            if (!input.value) {
                status.textContent = 'Vul eerst een wachtwoord in.';
                return;
            }
            try {
                await navigator.clipboard.writeText(input.value);
                status.textContent = 'Gekopieerd.';
            } catch {
                setVisible(true);
                input.select();
                status.textContent = 'Kopiëren lukte niet; selecteer en kopieer handmatig.';
            }
        });
    })();
</script>
