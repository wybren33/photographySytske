<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Sytske Puister Fotografie</title>
    @include('partials.public-head')
    <style>
        * { box-sizing: border-box; }
        body { display: flex; min-height: 100vh; margin: 0; align-items: center; justify-content: center; padding: 1.5rem; background: #f0ede7; color: #101414; font-family: 'DM Sans', Arial, sans-serif; }
        main { width: min(100%, 34rem); padding: clamp(2rem, 6vw, 3rem); background: #101414; color: white; text-align: center; }
        .logo { display: block; width: 6rem; margin: 0 auto 2rem; }
        .logo img { display: block; width: 100%; height: auto; }
        .code { margin: 0; color: #d4b36a; font-size: .75rem; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; }
        h1 { margin: .75rem 0 1rem; font-family: 'Playfair Display', Georgia, serif; font-size: clamp(2rem, 6vw, 2.75rem); font-weight: 500; line-height: 1.1; }
        p { color: #c8c8c0; line-height: 1.7; }
        .button { display: inline-block; margin-top: 1.5rem; padding: .8rem 1.3rem; background: #d4b36a; color: #101414; font-size: .8rem; font-weight: 700; letter-spacing: .1em; text-decoration: none; text-transform: uppercase; }
        .button:hover { background: white; }
        a:focus-visible { outline: 2px solid #d4b36a; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <a class="logo" href="{{ url('/') }}"><img src="{{ asset('img/homepage/Logo_Sytske_wit.png') }}" alt="Sytske Puister Fotografie, naar de homepage" width="480" height="430"></a>
        <p class="code">Fout @yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="button" href="{{ url('/') }}">Naar de homepage</a>
    </main>
</body>
</html>
