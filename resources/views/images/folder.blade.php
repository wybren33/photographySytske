<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <a href="{{ route('images.show') }}" class="text-sm font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">&larr; Alle collecties</a>
                    <p class="mt-5 text-sm font-semibold uppercase tracking-wide text-cyan-300">Fotocollectie</p>
                    <h1 class="mt-1 text-3xl font-bold text-white sm:text-4xl">{{ $page->title }}</h1>
                    <p class="mt-2 text-sm text-gray-400">{{ $images->total() }} foto{{ $images->total() === 1 ? '' : '’s' }} in deze collectie</p>
                </div>
                <a href="{{ route('images.create.page', $page) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-900">Foto’s toevoegen</a>
            </div>

            @if(session('success'))
                <div role="status" class="mb-6 rounded-lg border border-green-400/50 bg-green-900/60 p-4 text-sm font-medium text-green-100">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div role="alert" class="mb-6 rounded-lg border border-red-400/50 bg-red-900/50 p-4 text-sm text-red-100">{{ $errors->first() }}</div>
            @endif

            <section class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800 shadow-lg">
                <form id="bulk-delete-form" action="{{ route('images.bulkDelete') }}" method="POST">
                    @csrf
                    <input type="hidden" name="page_id" value="{{ $page->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-700 px-6 py-4 sm:px-8">
                        <label class="inline-flex items-center gap-3 text-sm font-semibold text-gray-200">
                            <input id="select-all" type="checkbox" class="h-4 w-4 rounded border-gray-500 bg-gray-900 text-cyan-400 focus:ring-2 focus:ring-cyan-300" onchange="toggleImages(this)">
                            Alles selecteren
                        </label>
                        <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-red-400/70 px-4 py-2 text-sm font-semibold text-red-300 transition hover:bg-red-400/10 hover:text-red-200 focus:outline-none focus:ring-2 focus:ring-red-300">Selectie verwijderen</button>
                    </div>

                    <div class="p-6 sm:p-8">
                        @if($images->count())
                            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                @foreach($images as $image)
                                    <article class="overflow-hidden rounded-xl border border-gray-700 bg-gray-900">
                                        <div class="relative aspect-[4/3]">
                                            <img src="{{ route('media.thumb', $image) }}" alt="Foto uit de collectie {{ $page->title }}" class="h-full w-full object-cover" loading="lazy">
                                            <label for="image-{{ $image->id }}" class="absolute left-3 top-3 rounded-lg bg-gray-950/80 p-2 shadow">
                                                <span class="sr-only">Selecteer foto {{ $loop->iteration }}</span>
                                                <input id="image-{{ $image->id }}" type="checkbox" name="selected_images[]" value="{{ $image->id }}" class="image-checkbox h-4 w-4 rounded border-gray-500 bg-gray-900 text-cyan-400 focus:ring-2 focus:ring-cyan-300">
                                            </label>
                                        </div>
                                        <div class="p-4">
                                            <p class="text-sm text-gray-400">Foto {{ $loop->iteration }}</p>
                                            <time class="mt-3 block text-xs text-gray-500" datetime="{{ $image->created_at->toIso8601String() }}">Toegevoegd op {{ $image->created_at->format('d-m-Y') }}</time>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-lg border border-dashed border-gray-600 px-6 py-14 text-center">
                                <p class="font-semibold text-white">Deze collectie is nog leeg</p>
                                <p class="mt-2 text-sm text-gray-400">Voeg de eerste foto’s toe aan {{ $page->title }}.</p>
                                <a href="{{ route('images.create.page', $page) }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300">Foto’s toevoegen</a>
                            </div>
                        @endif
                    </div>
                </form>

                <div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-950/80 px-4" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title" aria-describedby="delete-modal-description">
                    <div class="w-full max-w-md rounded-xl border border-gray-700 bg-gray-800 p-6 shadow-2xl sm:p-8">
                        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-red-400/10 text-2xl text-red-300" aria-hidden="true">!</div>
                        <h2 id="delete-modal-title" class="text-xl font-bold text-white">Foto’s verwijderen?</h2>
                        <p id="delete-modal-description" class="mt-2 text-sm leading-6 text-gray-300">De geselecteerde foto’s worden definitief uit deze collectie verwijderd. Deze actie kan niet ongedaan worden gemaakt.</p>
                        <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button id="cancel-delete" type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-600 px-5 py-3 text-sm font-semibold text-gray-200 transition hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-cyan-300">Annuleren</button>
                            <button id="confirm-delete" type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-400 focus:outline-none focus:ring-2 focus:ring-red-300">Ja, verwijderen</button>
                        </div>
                    </div>
                </div>

                @if($images->hasPages())
                    <div class="border-t border-gray-700 px-6 py-4 sm:px-8">{{ $images->links() }}</div>
                @endif
            </section>
        </div>
    </div>

    <script>
        const bulkDeleteForm = document.getElementById('bulk-delete-form');
        const deleteModal = document.getElementById('delete-modal');
        const cancelDelete = document.getElementById('cancel-delete');
        const confirmDelete = document.getElementById('confirm-delete');
        let deleteTrigger;

        function toggleImages(source) {
            document.querySelectorAll('.image-checkbox').forEach((checkbox) => {
                checkbox.checked = source.checked;
            });
        }

        bulkDeleteForm.addEventListener('submit', (event) => {
            const selectedImages = document.querySelectorAll('.image-checkbox:checked');

            if (!selectedImages.length) {
                event.preventDefault();
                return;
            }

            event.preventDefault();
            deleteTrigger = document.activeElement;
            deleteModal.classList.remove('hidden');
            deleteModal.classList.add('flex');
            confirmDelete.focus();
        });

        function closeDeleteModal() {
            deleteModal.classList.add('hidden');
            deleteModal.classList.remove('flex');
            deleteTrigger?.focus();
        }

        cancelDelete.addEventListener('click', closeDeleteModal);
        confirmDelete.addEventListener('click', () => bulkDeleteForm.submit());
        deleteModal.addEventListener('click', (event) => {
            if (event.target === deleteModal) closeDeleteModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !deleteModal.classList.contains('hidden')) closeDeleteModal();
        });
    </script>
</x-app-layout>
