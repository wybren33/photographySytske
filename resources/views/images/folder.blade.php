<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('pages.partials.collection-header')

            @include('images.partials.upload')

            @if($images->count())
            <section class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800 shadow-lg">
                <form id="bulk-delete-form" action="{{ route('images.bulkDelete') }}" method="POST">
                    @csrf
                    <input type="hidden" name="page_id" value="{{ $page->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-700 px-6 py-4 sm:px-8">
                        <label class="inline-flex items-center gap-3 text-sm font-semibold text-gray-200">
                            <input id="select-all" type="checkbox" class="h-4 w-4 rounded border-gray-500 bg-gray-900 text-cyan-400 focus:ring-2 focus:ring-cyan-300">
                            Alles selecteren
                        </label>
                        <button id="delete-selected" type="submit" disabled class="min-h-10 rounded-lg border border-red-400/70 px-4 py-2 text-sm font-semibold text-red-300 transition hover:bg-red-400/10 hover:text-red-200 focus:outline-none focus:ring-2 focus:ring-red-300 disabled:cursor-not-allowed disabled:opacity-40">Selectie verwijderen</button>
                    </div>

                    <div class="p-6 sm:p-8">
                        <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach($images as $image)
                                <article class="overflow-hidden rounded-xl border border-gray-700 bg-gray-900">
                                    <div class="relative aspect-[4/3]">
                                        <img src="{{ route('media.thumb', $image) }}" alt="Foto uit de collectie {{ $page->title }}" class="h-full w-full object-cover" loading="lazy">
                                        <label for="image-{{ $image->id }}" class="absolute left-3 top-3 rounded-lg bg-gray-950/80 p-2 shadow">
                                            <span class="sr-only">Selecteer foto {{ $loop->iteration }}</span>
                                            <input id="image-{{ $image->id }}" type="checkbox" name="selected_images[]" value="{{ $image->id }}" class="image-checkbox h-4 w-4 rounded border-gray-500 bg-gray-900 text-cyan-400 focus:ring-2 focus:ring-cyan-300">
                                        </label>
                                    </div>
                                    <div class="px-4 py-3">
                                        <time class="block text-xs text-gray-400" datetime="{{ $image->created_at->toIso8601String() }}"><span class="sr-only sm:not-sr-only">Toegevoegd op</span> {{ $image->created_at->format('d-m-Y') }}</time>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </form>

                <div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-950/80 px-4" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title" aria-describedby="delete-modal-description">
                    <div class="w-full max-w-md rounded-xl border border-gray-700 bg-gray-800 p-6 shadow-2xl sm:p-8">
                        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-red-400/10 text-2xl text-red-300" aria-hidden="true">!</div>
                        <h2 id="delete-modal-title" class="text-xl font-bold text-white"></h2>
                        <p id="delete-modal-description" class="mt-2 text-sm leading-6 text-gray-300">Ze worden definitief uit deze collectie gewist. Dit kun je niet ongedaan maken.</p>
                        @if($images->hasPages())
                            {{-- Alleen zichtbaar als alles op deze pagina is geselecteerd. --}}
                            <label id="delete-everything-option" hidden>
                                <span class="mt-5 flex cursor-pointer items-start gap-3 rounded-lg border border-gray-600 bg-gray-900 p-4 text-sm font-semibold text-gray-100">
                                    <input id="delete-everything" form="bulk-delete-form" type="checkbox" name="delete_all" value="1" data-total="{{ $images->total() }}" class="mt-0.5 h-4 w-4 rounded border-gray-500 bg-gray-900 text-red-500 focus:ring-2 focus:ring-red-300">
                                    Verwijder alle {{ $images->total() }} foto’s van deze collectie, ook die op de andere pagina’s
                                </span>
                            </label>
                        @endif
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
            @endif
        </div>
    </div>

    @if($images->count())
    <script nonce="{{ Vite::cspNonce() }}">
        const bulkDeleteForm = document.getElementById('bulk-delete-form');
        const deleteModal = document.getElementById('delete-modal');
        const cancelDelete = document.getElementById('cancel-delete');
        const confirmDelete = document.getElementById('confirm-delete');
        const deleteEverything = document.getElementById('delete-everything');
        let deleteTrigger;

        function updateDeleteTitle() {
            const count = deleteEverything?.checked
                ? Number(deleteEverything.dataset.total)
                : document.querySelectorAll('.image-checkbox:checked').length;
            document.getElementById('delete-modal-title').textContent = `${count} foto${count === 1 ? '' : '’s'} verwijderen?`;
        }

        deleteEverything?.addEventListener('change', updateDeleteTitle);

        document.getElementById('select-all').addEventListener('change', (event) => {
            document.querySelectorAll('.image-checkbox').forEach((checkbox) => {
                checkbox.checked = event.target.checked;
            });
            updateSelection();
        });

        // Verwijderen kan pas als er iets geselecteerd is.
        function updateSelection() {
            const total = document.querySelectorAll('.image-checkbox').length;
            const count = document.querySelectorAll('.image-checkbox:checked').length;
            const button = document.getElementById('delete-selected');
            button.disabled = count === 0;
            button.textContent = count ? `Selectie verwijderen (${count})` : 'Selectie verwijderen';
            document.getElementById('select-all').checked = count === total;
        }

        document.querySelectorAll('.image-checkbox').forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
        updateSelection();

        bulkDeleteForm.addEventListener('submit', (event) => {
            const selectedImages = document.querySelectorAll('.image-checkbox:checked');

            if (!selectedImages.length) {
                event.preventDefault();
                return;
            }

            event.preventDefault();
            if (deleteEverything) {
                document.getElementById('delete-everything-option').hidden = !document.getElementById('select-all').checked;
            }
            updateDeleteTitle();
            deleteTrigger = document.activeElement;
            deleteModal.classList.remove('hidden');
            deleteModal.classList.add('flex');
            cancelDelete.focus();
        });

        function closeDeleteModal() {
            deleteModal.classList.add('hidden');
            deleteModal.classList.remove('flex');
            if (deleteEverything) deleteEverything.checked = false;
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
    @endif
</x-app-layout>
