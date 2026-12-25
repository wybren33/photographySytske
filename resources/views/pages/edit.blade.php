<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('pages.partials.collection-header')

            <section class="max-w-4xl rounded-xl border border-gray-700 bg-gray-800 shadow-lg">
            <form action="{{ route('pages.update', $page->id) }}" method="POST" class="space-y-6 px-6 py-6 sm:px-8 sm:py-8">
                @csrf
                @method('PUT')
                <div>
                    <label for="title" class="block text-sm font-semibold text-gray-100">Titel <span class="text-cyan-300">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title', $page->title) }}" required maxlength="255" autocomplete="off" aria-describedby="title-help title-error" @error('title') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                    <p id="title-help" class="mt-2 text-sm text-gray-400">Gebruik een herkenbare naam voor deze klantcollectie.</p>
                    @error('title')
                        <p id="title-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="content" class="block text-sm font-semibold text-gray-100">Omschrijving <span class="text-cyan-300">*</span></label>
                    <textarea name="content" id="content" required aria-describedby="content-error" @error('content') aria-invalid="true" @enderror class="mt-2 block min-h-56 w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">{{ old('content', $page->content) }}</textarea>
                    @error('content')
                        <p id="content-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-100">Nieuw wachtwoord</label>
                    <input type="password" name="password" id="password" minlength="6" autocomplete="new-password" aria-describedby="password-help password-error" @error('password') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                    <p id="password-help" class="mt-2 text-sm text-gray-400">Laat leeg om het huidige wachtwoord te behouden. Minimaal 6 tekens.</p>
                    @include('pages.partials.password-tools')
                    @error('password')
                        <p id="password-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-col-reverse gap-3 border-t border-gray-700 pt-6 sm:flex-row sm:justify-end">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-800">Wijzigingen opslaan</button>
                </div>
            </form>
            </section>

            <section aria-labelledby="delete-heading" class="mt-8 flex max-w-4xl flex-wrap items-center justify-between gap-4 rounded-xl border border-red-400/30 bg-gray-800 px-6 py-6 sm:px-8">
                <div>
                    <h2 id="delete-heading" class="font-bold text-white">Collectie verwijderen</h2>
                    <p class="mt-1 text-sm text-gray-400">De collectie en alle foto’s erin worden definitief gewist. De link van je klant werkt dan niet meer.</p>
                </div>
                <form action="{{ route('pages.destroy', $page) }}" method="POST" onsubmit="return confirm('Weet je zeker dat je deze collectie met alle foto’s wilt verwijderen?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-red-400/70 px-5 py-3 text-sm font-semibold text-red-300 transition hover:bg-red-400/10 hover:text-red-200 focus:outline-none focus:ring-2 focus:ring-red-300">Verwijderen</button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
