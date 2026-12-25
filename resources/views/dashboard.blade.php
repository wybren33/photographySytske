<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-white sm:text-4xl">Collecties</h1>
                    <p class="mt-2 text-sm leading-6 text-gray-300">Klik op een collectie voor de foto’s, de klantlink en de instellingen.</p>
                </div>
                <a href="{{ route('pages.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-900">+ Nieuwe collectie</a>
            </div>

            @if(session('success'))
                <div role="status" class="mb-6 rounded-lg border border-green-400/50 bg-green-900/60 p-4 text-sm font-medium text-green-100">{{ session('success') }}</div>
            @endif

            @if($pages->isEmpty())
                <div class="rounded-xl border border-dashed border-gray-600 px-6 py-16 text-center">
                    <p class="font-semibold text-white">Nog geen collecties</p>
                    <p class="mt-2 text-sm text-gray-400">Maak je eerste collectie. Daarna voeg je de foto’s toe en kopieer je de link voor je klant.</p>
                </div>
            @else
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($pages as $page)
                        {{-- De link in de titel vult de hele kaart; de knop ligt daar bovenop. --}}
                        <li class="relative overflow-hidden rounded-xl border border-gray-700 bg-gray-800 shadow-lg transition focus-within:ring-2 focus-within:ring-cyan-300 hover:border-cyan-300/70">
                            <div class="flex h-48 items-center justify-center bg-gray-900">
                                @if($page->cover)
                                    <img src="{{ route('media.thumb', $page->cover) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                @else
                                    <span class="text-sm text-gray-400">Nog geen foto’s</span>
                                @endif
                            </div>
                            <div class="px-5 py-4">
                                <h2 class="truncate text-lg font-bold text-white">
                                    <a href="{{ route('images.page', $page) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $page->title }}</a>
                                </h2>
                                <div class="mt-1 flex min-h-10 items-center justify-between gap-4 text-sm">
                                    <span class="text-gray-400">{{ $page->products_count }} foto{{ $page->products_count === 1 ? '' : '’s' }}</span>
                                    @if($page->products_count)
                                        <button type="button" data-copy-link="{{ route('template.show', $page) }}" class="relative z-10 -mr-2 min-h-10 rounded-lg px-2 font-semibold text-cyan-300 transition hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Kopieer link</button>
                                    @else
                                        <span class="font-semibold text-cyan-300">Foto’s toevoegen</span>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>
