<x-app-layout>
    <div class="py-8 sm:py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="mb-5 inline-block text-sm font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">&larr; Alle collecties</a>
            <div class="overflow-hidden rounded-xl border border-gray-700 bg-gray-800 shadow-lg">
                <div class="border-b border-gray-700 px-6 py-5 sm:px-8">
                    <h1 class="text-2xl font-bold text-white sm:text-3xl">Nieuwe collectie</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-300">Maak een collectie aan voor je klant en beveilig deze met een wachtwoord. Daarna voeg je de foto’s toe.</p>
                </div>

                <form action="{{ route('pages.store') }}" method="POST" class="space-y-6 px-6 py-6 sm:px-8 sm:py-8">
                    @csrf
                    <div>
                        <label for="title" class="block text-sm font-semibold text-gray-100">Titel <span class="text-cyan-300">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required maxlength="255" autocomplete="off" aria-describedby="title-help title-error" @error('title') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 placeholder-gray-500 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                        <p id="title-help" class="mt-2 text-sm text-gray-400">Gebruik een herkenbare naam voor deze klantcollectie.</p>
                        @error('title')
                            <p id="title-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="content" class="block text-sm font-semibold text-gray-100">Omschrijving <span class="text-cyan-300">*</span></label>
                        <textarea name="content" id="content" required aria-describedby="content-error" @error('content') aria-invalid="true" @enderror class="mt-2 block min-h-40 w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 placeholder-gray-500 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">{{ old('content') }}</textarea>
                        @error('content')
                            <p id="content-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-100">Wachtwoord <span class="text-cyan-300">*</span></label>
                        <input type="password" name="password" id="password" required minlength="6" autocomplete="new-password" aria-describedby="password-help password-error" @error('password') aria-invalid="true" @enderror class="mt-2 block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-gray-100 placeholder-gray-500 shadow-sm transition focus:border-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300/70">
                        <p id="password-help" class="mt-2 text-sm text-gray-400">Gebruik minimaal 6 tekens en deel dit apart met je klant.</p>
                        @include('pages.partials.password-tools')
                        @error('password')
                            <p id="password-error" class="mt-2 text-sm font-medium text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end border-t border-gray-700 pt-6">
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-800">Collectie maken</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
