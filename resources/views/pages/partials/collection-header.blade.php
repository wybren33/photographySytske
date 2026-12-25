{{-- Vaste kop van een collectie: titel, klantlink en de tabbladen. Verwacht $page. --}}
@php
    $photoCount = $page->products()->count();
    $tabs = ['images.page' => 'Foto’s', 'pages.share' => 'Delen', 'pages.edit' => 'Instellingen'];
@endphp
<a href="{{ route('dashboard') }}" class="text-sm font-semibold text-cyan-300 underline underline-offset-4 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">&larr; Alle collecties</a>
<div class="mt-4 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="break-words text-3xl font-bold text-white sm:text-4xl">{{ $page->title }}</h1>
        <p class="mt-2 text-sm text-gray-400">{{ $photoCount }} foto{{ $photoCount === 1 ? '' : '’s' }}</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('template.show', $page) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-600 px-5 py-3 text-sm font-semibold text-gray-200 transition hover:border-cyan-300 hover:text-cyan-200 focus:outline-none focus:ring-2 focus:ring-cyan-300">Bekijk als klant</a>
        <button type="button" data-copy-link="{{ route('template.show', $page) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-cyan-400 px-5 py-3 text-sm font-bold text-gray-950 transition hover:bg-cyan-300 focus:outline-none focus:ring-2 focus:ring-cyan-300 focus:ring-offset-2 focus:ring-offset-gray-900">Kopieer link</button>
    </div>
</div>

<nav aria-label="Onderdelen van deze collectie" class="mb-6 mt-6 flex gap-6 border-b border-gray-700">
    @foreach($tabs as $route => $label)
        <a href="{{ route($route, $page) }}" @if(request()->routeIs($route)) aria-current="page" @endif class="-mb-px border-b-2 px-1 py-3 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-cyan-300 {{ request()->routeIs($route) ? 'border-cyan-300 text-white' : 'border-transparent text-gray-400 hover:text-white' }}">{{ $label }}</a>
    @endforeach
</nav>

@if(session('success'))
    <div role="status" class="mb-6 rounded-lg border border-green-400/50 bg-green-900/60 p-4 text-sm font-medium text-green-100">{{ session('success') }}</div>
@endif
