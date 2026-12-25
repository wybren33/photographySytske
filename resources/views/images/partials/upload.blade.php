{{-- Foto's toevoegen aan $page: slepen of kiezen, de upload begint meteen. --}}
@if($errors->any())
    <div role="alert" class="mb-6 rounded-lg border border-red-400/50 bg-red-900/50 p-4 text-sm text-red-100">
        @foreach($errors->all() as $error)
            <p class="break-words">{{ $error }}</p>
        @endforeach
    </div>
@endif

<form id="upload-form" action="{{ route('images.store') }}" method="POST" enctype="multipart/form-data" class="mb-6">
    @csrf
    <input type="hidden" name="page_id" value="{{ $page->id }}">
    <label id="dropzone" for="image" class="block cursor-pointer rounded-xl border-2 border-dashed border-cyan-300/50 bg-cyan-400/5 px-6 py-8 text-center transition focus-within:ring-2 focus-within:ring-cyan-300 hover:border-cyan-300 hover:bg-cyan-400/10">
        <span class="block text-lg font-bold text-white"><span class="hidden sm:inline">Sleep foto’s hierheen of kies bestanden</span><span class="sm:hidden">Foto’s kiezen</span></span>
        <span class="mt-1 block text-sm text-gray-400">Uploaden begint meteen. JPEG, PNG of GIF, maximaal 25 MB per foto. Dubbele foto’s worden overgeslagen.</span>
        <input type="file" name="image[]" id="image" accept="image/jpeg,image/png,image/gif" multiple class="sr-only">
    </label>
    <noscript><button type="submit" class="mt-3 rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950">Foto’s uploaden</button></noscript>

    <div id="upload-progress" hidden class="mt-4 rounded-lg border border-cyan-300/40 bg-cyan-400/10 p-4 text-sm text-cyan-100">
        <p id="upload-status" role="status"></p>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-900" aria-hidden="true">
            <div id="upload-bar" class="h-full w-0 bg-cyan-400 transition-all"></div>
        </div>
    </div>
    <div id="upload-errors" role="alert" hidden class="mt-4 rounded-lg border border-red-400/50 bg-red-900/50 p-4 text-sm text-red-100">
        <p class="font-semibold">Deze foto’s zijn niet toegevoegd:</p>
        <ul class="mt-2 list-disc space-y-1 break-words pl-5"></ul>
    </div>
    <p id="upload-refresh" hidden class="mt-4">
        <a href="{{ route('images.page', $page) }}" class="inline-block text-sm font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Toon de nieuwe foto’s</a>
    </p>
</form>

<script nonce="{{ Vite::cspNonce() }}">
    (() => {
        const form = document.getElementById('upload-form');
        const input = document.getElementById('image');
        const dropzone = document.getElementById('dropzone');
        const progress = document.getElementById('upload-progress');
        const status = document.getElementById('upload-status');
        const bar = document.getElementById('upload-bar');
        const errors = document.getElementById('upload-errors');
        const refresh = document.getElementById('upload-refresh');
        const maxSize = 25 * 1024 * 1024;
        const simultaneous = 3;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        const photos = (count) => `${count} foto${count === 1 ? '' : '’s'}`;
        let busy = false;
        let added = 0;

        const reject = (file, reason) => {
            const item = document.createElement('li');
            item.textContent = `${file.name}: ${reason}`;
            errors.querySelector('ul').append(item);
            errors.hidden = false;
        };

        // Geeft null als de foto is opgeslagen, anders de reden waarom niet.
        const send = async (file, position) => {
            const data = new FormData();
            data.append('_token', form.elements._token.value);
            data.append('page_id', form.elements.page_id.value);
            data.append('position', position);
            data.append('image[]', file);

            let response;
            try {
                response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            } catch {
                return { reason: 'geen verbinding, probeer het opnieuw.' };
            }

            if (response.ok) return null;
            if ([401, 419].includes(response.status)) return { reason: 'je bent uitgelogd. Vernieuw de pagina en log opnieuw in.', stop: true };
            if (response.status === 413) return { reason: 'het bestand is te groot voor de server.' };
            if (response.status === 422) {
                const { errors: messages = {} } = await response.json().catch(() => ({}));
                return { reason: Object.values(messages).flat()[0] || 'de foto is geweigerd.' };
            }
            return { reason: 'uploaden is mislukt, probeer het opnieuw.' };
        };

        const upload = async (files) => {
            if (busy || !files.length) return;

            errors.hidden = true;
            errors.querySelector('ul').replaceChildren();
            refresh.hidden = true;

            const accepted = files.filter((file) => {
                if (!allowedTypes.includes(file.type)) return reject(file, 'geen JPEG, PNG of GIF.');
                if (file.size > maxSize) return reject(file, 'groter dan 25 MB.');
                return true;
            });

            busy = accepted.length > 0;
            progress.hidden = !busy;
            input.disabled = busy;
            bar.style.width = '0';

            // Eén basisgetal per selectie: nieuwe foto's komen achteraan, in de gekozen volgorde.
            const start = Date.now() * 1000;
            const queue = accepted.map((file, index) => ({ file, position: start + index }));
            let done = 0;
            const showProgress = () => {
                status.textContent = `Uploaden: ${done} van ${photos(accepted.length)} klaar…`;
                bar.style.width = `${(done / accepted.length) * 100}%`;
            };

            const worker = async () => {
                while (queue.length) {
                    const { file, position } = queue.shift();
                    const failure = await send(file, position);

                    if (!failure) {
                        added++;
                    } else {
                        reject(file, failure.reason);
                        if (failure.stop) queue.splice(0).forEach((rest) => reject(rest.file, failure.reason));
                    }

                    done++;
                    showProgress();
                }
            };

            if (busy) showProgress();
            await Promise.all(Array.from({ length: simultaneous }, worker));

            busy = false;
            input.disabled = false;
            input.value = '';

            if (added && errors.hidden) {
                status.textContent = `${photos(added)} toegevoegd.`;
                window.location.assign(refresh.querySelector('a').href);
                return;
            }

            // Bij fouten niet vernieuwen, anders verdwijnt de lijst met mislukte foto's.
            progress.hidden = !added;
            status.textContent = `${photos(added)} toegevoegd.`;
            refresh.hidden = !added;
        };

        input.addEventListener('change', () => upload(Array.from(input.files)));

        // Ook naast het vak loslaten mag: anders opent de browser de foto en ben je de pagina kwijt.
        const highlight = (on) => dropzone.classList.toggle('!border-cyan-300', on);
        document.addEventListener('dragover', (event) => {
            if (!event.dataTransfer.types.includes('Files')) return;
            event.preventDefault();
            highlight(true);
        });
        document.addEventListener('dragleave', (event) => {
            if (!event.relatedTarget) highlight(false);
        });
        document.addEventListener('drop', (event) => {
            if (!event.dataTransfer.types.includes('Files')) return;
            event.preventDefault();
            highlight(false);
            upload(Array.from(event.dataTransfer.files));
        });

        window.addEventListener('beforeunload', (event) => {
            if (busy) event.preventDefault();
        });
    })();
</script>
