<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800 shadow-lg">
                <div class="border-b border-gray-700 px-6 py-5 sm:px-8">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-wide text-cyan-300">Fotobeheer</p>
                            <h1 class="mt-1 text-2xl font-bold text-white sm:text-3xl">Foto’s toevoegen</h1>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-300">Upload één of meerdere foto’s naar een collectie.</p>
                        </div>
                        <a href="{{ route('images.show') }}" class="rounded-lg border border-gray-600 px-4 py-2 text-sm font-semibold text-gray-200 transition hover:border-cyan-300 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Terug naar collecties</a>
                    </div>
                </div>

                @if(session('success'))
                    <div role="status" class="mx-6 mt-6 rounded-lg border border-green-400/50 bg-green-900/60 p-4 text-sm font-medium text-green-100 sm:mx-8">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div role="alert" class="mx-6 mt-6 rounded-lg border border-red-400/50 bg-red-900/50 p-4 text-sm text-red-100 sm:mx-8">
                        <p class="font-semibold">Controleer het volgende:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="image-upload-form" action="{{ route('images.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 px-6 py-6 sm:px-8 sm:py-8">
                    @csrf
                    <div>
                        <label for="page_id" class="block text-sm font-semibold text-gray-100">Collectie <span class="text-cyan-300">*</span></label>
                        @if($selectedPage)
                            <input type="hidden" name="page_id" value="{{ $selectedPage->id }}">
                            <div class="mt-2 flex items-center justify-between gap-4 rounded-lg border border-cyan-300/40 bg-cyan-400/10 px-4 py-3">
                                <span class="font-semibold text-white">{{ $selectedPage->title }}</span>
                                <a href="{{ route('images.show') }}" class="text-sm font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Wijzigen</a>
                            </div>
                        @else
                            <select name="page_id" id="page_id" required aria-describedby="page-error" @error('page_id') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                                <option value="">Kies een collectie</option>
                                @foreach ($pages as $page)
                                    <option value="{{ $page->id }}" @selected(old('page_id') == $page->id)>{{ $page->title }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('page_id')<p id="page-error" class="mt-2 text-sm font-medium text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="image" class="block text-sm font-semibold text-gray-100">Images <span class="text-cyan-300">*</span></label>
                        <input type="file" name="image[]" id="image" accept="image/jpeg,image/png,image/gif" multiple required aria-describedby="image-help image-error" @error('image.*') aria-invalid="true" @enderror class="mt-2 block w-full cursor-pointer rounded-lg border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:border-0 file:border-r file:border-gray-600 file:bg-gray-700 file:px-4 file:py-3 file:font-semibold file:text-gray-100 hover:file:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                        <p id="image-help" class="mt-2 text-sm text-gray-400">JPEG-, PNG- of GIF-bestanden van maximaal 25 MB per foto. Je kunt meerdere foto’s tegelijk selecteren.</p>
                        @error('image.*')<p id="image-error" class="mt-2 text-sm font-medium text-red-300">{{ $message }}</p>@enderror
                    </div>

                    <div id="upload-status" class="hidden rounded-lg border p-4 text-sm" role="status" aria-live="polite"></div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-700 pt-6 sm:flex-row sm:justify-end">
                        <a href="{{ route('images.show') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-600 px-5 py-3 text-sm font-semibold text-gray-200 transition hover:border-gray-400 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-cyan-300">Annuleren</a>
                        <button id="upload-submit" type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-800">Foto’s uploaden</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        const uploadForm = document.getElementById('image-upload-form');
        const uploadInput = document.getElementById('image');
        const uploadStatus = document.getElementById('upload-status');
        const uploadSubmit = document.getElementById('upload-submit');
        const batchSize = 5;

        uploadInput.addEventListener('change', () => {
            const count = uploadInput.files.length;
            uploadStatus.className = 'rounded-lg border border-cyan-300/40 bg-cyan-400/10 p-4 text-sm text-cyan-100';
            uploadStatus.textContent = count ? `${count} foto${count === 1 ? '' : "'s"} geselecteerd. Klaar om te uploaden.` : '';
        });

        uploadForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const files = Array.from(uploadInput.files);
            if (!files.length) return;

            uploadSubmit.disabled = true;
            uploadSubmit.classList.add('cursor-wait', 'opacity-60');
            uploadStatus.className = 'rounded-lg border border-cyan-300/40 bg-cyan-400/10 p-4 text-sm text-cyan-100';
            let redirectUrl = null;

            try {
                for (let index = 0; index < files.length; index += batchSize) {
                    const batch = files.slice(index, index + batchSize);
                    const formData = new FormData(uploadForm);
                    formData.delete('image[]');
                    batch.forEach((file) => formData.append('image[]', file));

                    uploadStatus.textContent = `Bezig met uploaden: ${Math.min(index + batch.length, files.length)} van ${files.length} foto${files.length === 1 ? '' : "'s"}...`;
                    const response = await fetch(uploadForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!response.ok) {
                        const error = await response.json().catch(() => ({}));
                        throw new Error(error.message || 'De upload kon niet worden voltooid.');
                    }

                    const result = await response.json();
                    redirectUrl = result.redirect;
                }

                uploadStatus.textContent = `${files.length} foto${files.length === 1 ? '' : "'s"} succesvol geüpload.`;
                window.location.href = redirectUrl;
            } catch (error) {
                uploadSubmit.disabled = false;
                uploadSubmit.classList.remove('cursor-wait', 'opacity-60');
                uploadStatus.className = 'rounded-lg border border-red-400/50 bg-red-900/50 p-4 text-sm text-red-100';
                uploadStatus.textContent = error.message;
            }
        });
    </script>
</x-app-layout>
