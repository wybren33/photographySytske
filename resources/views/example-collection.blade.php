<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Bekijk een voorbeeld van een besloten fotocollectie van Sytske Puister Fotografie.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('example.collection') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Sytske Puister Fotografie">
    <meta property="og:locale" content="nl_NL">
    <meta property="og:title" content="Voorbeeldcollectie | Sytske Puister Fotografie">
    <meta property="og:description" content="Bekijk hoe een besloten fotocollectie voor klanten eruitziet.">
    <meta property="og:url" content="{{ route('example.collection') }}">
    <meta property="og:image" content="{{ asset('img/homepage/Photo1.JPG') }}">
    @include('partials.public-head')
    <title>Voorbeeldcollectie | Sytske Puister Fotografie</title>
    <style>
        :root { --ink: #101414; --paper: #f0ede7; --muted: #666b65; --accent: #c39d54; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--paper); color: var(--ink); font-family: 'DM Sans', sans-serif; }
        a { color: inherit; }
        .skip-link { position: absolute; left: 1rem; top: -5rem; z-index: 20; background: var(--accent); color: var(--ink); padding: .75rem 1rem; font-weight: 700; }
        .skip-link:focus { top: 1rem; }
        .header { background: var(--ink); padding: 1rem clamp(1.25rem, 5vw, 5rem); }
        .nav { display: flex; align-items: center; justify-content: space-between; max-width: 1200px; margin: auto; }
        .logo { width: 7rem; }
        .logo img { display: block; width: 100%; height: auto; }
        .back { color: white; font-size: .8rem; font-weight: 700; letter-spacing: .1em; text-decoration: none; text-transform: uppercase; }
        .back:hover { color: var(--accent); }
        .logo:focus-visible, .back:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }
        .intro { max-width: 1200px; margin: auto; padding: clamp(4rem, 9vw, 7rem) clamp(1.25rem, 5vw, 4rem) 3rem; }
        .eyebrow { color: #9b7737; font-size: .75rem; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; }
        h1 { max-width: 850px; margin: 1rem 0; font-family: 'Playfair Display', serif; font-size: clamp(3rem, 8vw, 7rem); font-weight: 500; line-height: .95; }
        .intro p { max-width: 620px; color: var(--muted); font-size: 1.05rem; line-height: 1.8; }
        .demo-note { max-width: 620px; margin-top: 2rem; border-left: 3px solid var(--accent); padding: 1rem 1.25rem; background: rgba(195,157,84,.12); color: #4f4a3f; font-size: .9rem; line-height: 1.6; }
        .gallery { display: grid; grid-template-columns: repeat(12, 1fr); grid-auto-rows: 120px; gap: 1.25rem; max-width: 1400px; margin: auto; padding: 0 clamp(1.25rem, 5vw, 4rem) 6rem; }
        figure { position: relative; overflow: hidden; margin: 0; background: #d8d4ca; }
        figure:nth-child(1) { grid-column: span 7; grid-row: span 5; }
        figure:nth-child(2) { grid-column: span 5; grid-row: span 3; margin-top: 4rem; }
        figure:nth-child(3) { grid-column: span 5; grid-row: span 4; }
        figure:nth-child(4) { grid-column: span 7; grid-row: span 4; margin-top: -2rem; }
        img.photo { display: block; width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease, filter .35s ease; }
        figure:hover img.photo { filter: brightness(.84); transform: scale(1.015); }
        .footer { max-width: 1200px; margin: auto; border-top: 1px solid #d8d4ca; padding: 2rem clamp(1.25rem, 5vw, 4rem); color: var(--muted); font-size: .8rem; }
        @media (max-width: 800px) {
            .gallery { grid-template-columns: repeat(2, 1fr); grid-auto-rows: 180px; }
            figure:nth-child(1), figure:nth-child(4) { grid-column: span 2; }
            figure:nth-child(2), figure:nth-child(3) { grid-column: span 1; margin-top: 0; }
        }
        @media (max-width: 550px) {
            .gallery { display: block; }
            figure { margin: 0 0 1.25rem !important; aspect-ratio: 4 / 3; }
            figure:first-child { aspect-ratio: 3 / 4; }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Naar de inhoud</a>
    <header class="header">
        <div class="nav">
            <a class="logo" href="{{ route('home') }}" aria-label="Terug naar home"><img src="{{ asset('img/homepage/Logo_Sytske_wit.png') }}" alt="Sytske Puister Fotografie" width="480" height="430"></a>
            <a class="back" href="{{ route('home') }}">&larr; Terug naar home</a>
        </div>
    </header>
    <main id="main-content">
        <section class="intro">
            <div class="eyebrow">Voorbeeldcollectie</div>
            <h1>Een privégalerij voor jullie.</h1>
            <p>Een voorbeeld van de ervaring: een zorgvuldig opgebouwde collectie die jullie groep opent via een persoonlijke link en wachtwoord.</p>
            <div class="demo-note"><strong>Voorbeeld.</strong> Deze pagina laat zien hoe een collectie eruitziet. Jullie persoonlijke collectie wordt nooit openbaar vermeld en is beschermd met een eigen wachtwoord.</div>
        </section>
        <section class="gallery" aria-label="Voorbeeldfoto’s">
            <figure><img class="photo" src="{{ asset('img/homepage/Photo1.JPG') }}" alt="Dansgroep op het podium in bundels spotlicht" width="1620" height="1080" decoding="async"></figure>
            <figure><img class="photo" src="{{ asset('img/homepage/Photo2.JPG') }}" alt="Vier dansers knielen op een donker podium in warm tegenlicht" width="1620" height="1080" decoding="async"></figure>
            <figure><img class="photo" src="{{ asset('img/homepage/Photo3.JPG') }}" alt="Close-up van berijpt gras in het ochtendlicht" width="1600" height="1067" loading="lazy" decoding="async"></figure>
            <figure><img class="photo" src="{{ asset('img/homepage/Photo4.JPG') }}" alt="Zonsondergang met goudkleurige wolken boven een donkere bosrand" width="1600" height="1067" loading="lazy" decoding="async"></figure>
        </section>
    </main>
    <footer class="footer">&copy; {{ now()->year }} Sytske Puister Fotografie</footer>
</body>
</html>
