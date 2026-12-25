<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $page->title }} - Sytske Puister Fotografie.">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.public-head')
    @vite('resources/js/smooth-scroll.js')
    <title>{{ $page->title }} | Sytske Puister Fotografie</title>
    <style>
        :root { --ink: #101414; --paper: #f0ede7; --muted: #666b65; --accent: #c39d54; --line: #d8d4ca; }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; background: var(--paper); color: var(--ink); font-family: 'DM Sans', sans-serif; }
        a { color: inherit; }
        button { font: inherit; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .skip-link { position: absolute; left: 1rem; top: -5rem; z-index: 30; background: var(--accent); padding: .75rem 1rem; font-weight: 700; }
        .skip-link:focus { top: 1rem; }
        .site-header { position: relative; z-index: 10; background: var(--ink); color: white; }
        .nav-bar { display: flex; align-items: center; justify-content: space-between; max-width: calc(1200px + 2 * clamp(1.25rem, 5vw, 4rem)); margin: auto; padding: .85rem clamp(1.25rem, 5vw, 4rem); }
        .logo { display: block; width: clamp(3.5rem, 5vw, 4.25rem); }
        .logo img { display: block; width: 100%; height: auto; }
        .menu-toggle { display: none; margin-left: auto; border: 1px solid rgba(255,255,255,.25); background: transparent; color: white; padding: .55rem .7rem; cursor: pointer; }
        .menu-toggle:focus-visible, .nav-link:focus-visible, .gallery-button:focus-visible, .lightbox-close:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
        .menu-icon .menu-icon-close { display: none; }
        .menu-toggle[aria-expanded="true"] .menu-icon-open { display: none; }
        .menu-toggle[aria-expanded="true"] .menu-icon-close { display: inline; }
        .nav-list { display: flex; align-items: center; gap: clamp(1rem, 3vw, 2.75rem); margin: 0; padding: 0; list-style: none; }
        .nav-link { position: relative; color: white; font-size: .72rem; font-weight: 700; letter-spacing: .1em; text-decoration: none; text-transform: uppercase; }
        .nav-link::after { position: absolute; right: 0; bottom: -.45rem; left: 0; height: 1px; background: var(--accent); content: ''; transform: scaleX(0); transition: transform .25s ease; }
        .nav-link:hover::after, .nav-link:focus-visible::after { transform: scaleX(1); }
        .page-intro { max-width: calc(1200px + 2 * clamp(1.25rem, 5vw, 4rem)); margin: auto; padding: clamp(3.5rem, 6vw, 5rem) clamp(1.25rem, 5vw, 4rem) 2.5rem; }
        .eyebrow { margin: 0 0 1rem; color: #9b7737; font-size: .75rem; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; }
        .page-title { max-width: 850px; margin: 0; font-family: 'Playfair Display', serif; font-size: clamp(2.35rem, 4.6vw, 4.25rem); font-weight: 500; line-height: 1.08; letter-spacing: -.015em; }
        .page-description { max-width: 580px; margin: 1.25rem 0 0; color: var(--muted); font-size: 1rem; line-height: 1.8; }
        .gallery-wrap { max-width: calc(1200px + 2 * clamp(1.25rem, 5vw, 4rem)); margin: auto; padding: 0 clamp(1.25rem, 5vw, 4rem) clamp(4rem, 7vw, 6rem); }
        .gallery { column-count: 3; column-gap: clamp(.75rem, 2vw, 1.5rem); }
        .gallery-item { position: relative; break-inside: avoid; margin: 0 0 clamp(.75rem, 2vw, 1.5rem); }
        .gallery-button { display: block; width: 100%; padding: 0; border: 0; background: transparent; cursor: zoom-in; text-align: left; }
        .gallery-image { display: block; width: 100%; height: auto; background: #dad6ce; transition: filter .35s ease, transform .35s ease; }
        .gallery-button:hover .gallery-image { filter: brightness(.82); transform: scale(1.015); }
        .empty-gallery { border: 1px dashed #bcb7ac; padding: 4rem 1.5rem; color: var(--muted); text-align: center; }
        .site-footer { display: flex; justify-content: space-between; width: calc(100% - 2 * clamp(1.25rem, 5vw, 4rem)); max-width: 1200px; margin: 0 auto; padding: 2rem 0; border-top: 1px solid var(--line); color: var(--muted); font-size: .8rem; }
        .lightbox { position: fixed; z-index: 50; inset: 0; display: none; align-items: center; justify-content: center; padding: 4rem 1.25rem 2rem; background: rgba(10, 13, 13, .94); }
        .lightbox.is-open { display: flex; }
        .lightbox-image { max-width: min(1200px, 95vw); max-height: 85vh; object-fit: contain; }
        .lightbox-close { position: absolute; top: 1.25rem; right: 1.25rem; border: 1px solid rgba(255,255,255,.35); background: transparent; color: white; padding: .5rem .75rem; cursor: pointer; }
        .lightbox-caption { position: absolute; bottom: 1rem; color: #ddd; font-size: .8rem; }
        .lightbox-nav { position: absolute; top: 50%; transform: translateY(-50%); border: 1px solid rgba(255,255,255,.35); background: rgba(10,13,13,.6); color: white; width: 3rem; height: 3rem; font-size: 1.4rem; cursor: pointer; }
        .lightbox-nav:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
        .lightbox-prev { left: 1rem; }
        .lightbox-next { right: 1rem; }
        .lightbox-download { position: absolute; top: 1.25rem; left: 1.25rem; border: 1px solid rgba(255,255,255,.35); color: white; padding: .5rem .75rem; font-size: .85rem; text-decoration: none; }
        .lightbox-download:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
        body.lightbox-open { overflow: hidden; }
        @media (max-width: 800px) { .gallery { column-count: 2; } }
        @media (max-width: 600px) {
            .menu-toggle { display: inline-flex; align-items: center; }
            .nav-list { position: absolute; top: 100%; right: 1rem; left: 1rem; display: none; flex-direction: column; align-items: stretch; gap: 0; padding: .5rem 1rem; background: var(--ink); box-shadow: 0 12px 30px rgba(0,0,0,.3); }
            .nav-list.is-open { display: flex; }
            .nav-list li { border-bottom: 1px solid rgba(255,255,255,.18); }
            .nav-list li:last-child { border: 0; }
            .nav-link { display: block; padding: 1rem 0; }
            .nav-link::after { display: none; }
            .gallery { column-count: 1; }
            .page-intro { padding-top: 3rem; }
            .site-footer { display: block; }
            .site-footer span { display: block; margin-top: .5rem; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Naar de foto’s</a>
    <header class="site-header">
        <div class="nav-bar">
            <a class="logo" href="{{ route('home') }}" aria-label="Sytske Puister Fotografie, naar de homepage">
                <img src="{{ asset('img/homepage/Logo_Sytske_wit.png') }}" alt="Sytske Puister Fotografie" width="480" height="430">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-navigation">
                @include('partials.menu-icon')
                <span class="sr-only">Menu openen</span>
            </button>
            <nav id="main-navigation" aria-label="Hoofdmenu">
                <ul class="nav-list">
                    <li><a class="nav-link" href="{{ route('home') }}">Home</a></li>
                    <li><a class="nav-link" href="{{ route('example.collection') }}">Voorbeeldcollectie</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section class="page-intro" aria-labelledby="page-title">
            <p class="eyebrow">Privécollectie</p>
            <h1 id="page-title" class="page-title">{{ $page->title }}</h1>
            @if($page->content)
                <p class="page-description">{{ $page->content }}</p>
            @endif
        </section>

        <section class="gallery-wrap" aria-label="Foto’s uit {{ $page->title }}">
            @if($page->products->isNotEmpty())
                <div class="gallery">
                    @foreach ($page->products as $image)
                        <figure class="gallery-item">
                            <button class="gallery-button" type="button" data-lightbox-image="{{ route('media.show', $image) }}" data-lightbox-index="{{ $loop->index }}" aria-label="Bekijk foto {{ $loop->iteration }} van {{ $loop->count }} op volledig scherm">
                                <img class="gallery-image" src="{{ route('media.thumb', $image) }}" alt="Foto {{ $loop->iteration }} uit {{ $page->title }}" @if($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}" @endif @if($loop->index >= 3) loading="lazy" @endif decoding="async">
                            </button>
                        </figure>
                    @endforeach
                </div>
            @else
                <div class="empty-gallery">Deze collectie bevat nog geen foto’s.</div>
            @endif
        </section>
    </main>

    <footer class="site-footer">
        <span>&copy; {{ now()->year }} Sytske Puister Fotografie</span>
        <span>{{ $page->title }}</span>
    </footer>

    <div class="lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-caption" hidden>
        <a class="lightbox-download" href="#" download>Download origineel</a>
        <button class="lightbox-close" type="button" aria-label="Fotoweergave sluiten">Sluiten</button>
        <button class="lightbox-nav lightbox-prev" type="button" aria-label="Vorige foto">&larr;</button>
        <img class="lightbox-image" alt="">
        <button class="lightbox-nav lightbox-next" type="button" aria-label="Volgende foto">&rarr;</button>
        <p id="lightbox-caption" class="lightbox-caption" aria-live="polite">Foto uit de collectie</p>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        const menuButton = document.querySelector('.menu-toggle');
        const navigation = document.querySelector('.nav-list');
        const lightbox = document.querySelector('.lightbox');
        const lightboxImage = document.querySelector('.lightbox-image');
        const lightboxCaption = document.querySelector('.lightbox-caption');
        const closeLightbox = document.querySelector('.lightbox-close');
        let lastFocusedElement;

        menuButton?.addEventListener('click', () => {
            const isOpen = navigation.classList.toggle('is-open');
            menuButton.setAttribute('aria-expanded', String(isOpen));
            menuButton.querySelector('.sr-only').textContent = isOpen ? 'Menu sluiten' : 'Menu openen';
        });

        const lightboxButtons = Array.from(document.querySelectorAll('[data-lightbox-image]'));
        const previousButton = document.querySelector('.lightbox-prev');
        const nextButton = document.querySelector('.lightbox-next');
        const downloadLink = document.querySelector('.lightbox-download');
        let currentIndex = 0;
        let original;

        function showImage(index) {
            currentIndex = (index + lightboxButtons.length) % lightboxButtons.length;
            const button = lightboxButtons[currentIndex];
            const source = button.dataset.lightboxImage;
            const label = `Foto ${currentIndex + 1} van ${lightboxButtons.length}`;
            // Toon meteen de kleine versie en wissel naar het origineel zodra dat binnen is.
            lightboxImage.src = button.querySelector('img').src;
            const shownIndex = currentIndex;
            if (original) original.src = '';
            original = new Image();
            original.onload = () => {
                if (currentIndex === shownIndex && !lightbox.hidden) lightboxImage.src = source;
            };
            original.src = source;
            lightboxImage.alt = label;
            lightboxCaption.textContent = label;
            downloadLink.href = source;
            previousButton.hidden = nextButton.hidden = lightboxButtons.length < 2;
        }

        function openLightbox(index) {
            lastFocusedElement = document.activeElement;
            lightbox.hidden = false;
            showImage(index);
            lightbox.classList.add('is-open');
            document.body.classList.add('lightbox-open');
            closeLightbox.focus();
        }

        function hideLightbox() {
            lightbox.classList.remove('is-open');
            lightbox.hidden = true;
            document.body.classList.remove('lightbox-open');
            // Breek een lopende download van het origineel af.
            original.src = '';
            lightboxImage.removeAttribute('src');
            lastFocusedElement?.focus();
        }

        lightboxButtons.forEach((button, index) => {
            button.addEventListener('click', () => openLightbox(index));
        });

        previousButton.addEventListener('click', () => showImage(currentIndex - 1));
        nextButton.addEventListener('click', () => showImage(currentIndex + 1));
        closeLightbox.addEventListener('click', hideLightbox);
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) hideLightbox();
        });

        document.addEventListener('keydown', (event) => {
            if (!lightbox.classList.contains('is-open')) return;

            if (event.key === 'Escape') hideLightbox();
            if (event.key === 'ArrowLeft') showImage(currentIndex - 1);
            if (event.key === 'ArrowRight') showImage(currentIndex + 1);

            // Houd de focus binnen de fotoweergave.
            if (event.key === 'Tab') {
                const focusable = Array.from(lightbox.querySelectorAll('a[href], button')).filter((element) => !element.hidden);
                const first = focusable[0];
                const last = focusable[focusable.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    </script>
</body>
</html>
