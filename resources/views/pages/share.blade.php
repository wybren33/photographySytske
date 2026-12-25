<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('pages.partials.collection-header')

            <section class="max-w-4xl rounded-xl border border-gray-700 bg-gray-800 px-6 py-6 shadow-lg sm:px-8 sm:py-8">
                <h2 class="text-xl font-bold text-white">Deel deze collectie met je klant</h2>
                <p class="mt-2 text-sm leading-6 text-gray-300">De collectie staat niet openbaar op de website. Je klant heeft de link en het wachtwoord nodig.</p>

                <ol class="mt-6 space-y-6 text-sm leading-6 text-gray-300">
                    <li>
                        <h3 class="font-semibold text-white">1. Stuur de link</h3>
                        <div class="mt-2 flex flex-col gap-3 rounded-lg border border-gray-700 bg-gray-900 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <span class="min-w-0 break-all">{{ route('template.show', $page) }}</span>
                            <button type="button" data-copy-link="{{ route('template.show', $page) }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-gray-600 px-4 py-2 font-semibold text-cyan-300 transition hover:border-cyan-300 hover:bg-cyan-400/10 focus:outline-none focus:ring-2 focus:ring-cyan-300">Kopieer link</button>
                        </div>
                    </li>
                    <li>
                        <h3 class="font-semibold text-white">2. Stuur het wachtwoord apart</h3>
                        <p class="mt-1">Stuur bijvoorbeeld de link per e-mail en het wachtwoord via WhatsApp. Zo staan ze niet samen in één bericht.</p>
                        <p class="mt-2">Wachtwoord niet meer bij de hand? Het is niet terug te zien, maar je kunt bij <a href="{{ route('pages.edit', $page) }}#password" class="font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Instellingen</a> een nieuw wachtwoord kiezen.</p>
                    </li>
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>
