<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toegang tot privécollectie | Sytske Puister Fotografie</title>
    <meta name="robots" content="noindex, nofollow">
    @include('partials.public-head')
    @vite('resources/js/smooth-scroll.js')
    <style>
        body {
            background-color: #f0ede7;
            color: #fff;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        form {
            width: min(100% - 2rem, 30rem);
            background-color: #101414;
            color: #fff;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 18px 45px rgba(16, 20, 20, 0.2);
        }

        h1 {
                        margin-top: 0;
            font-family: 'Playfair Display', serif;
            font-weight: 500;
            font-size: 1.6rem;
        }

        p {
            color: #c8c8c0;
            line-height: 1.6;
        }

        label {
            display: block;
            margin-bottom: 8px;
        }

        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 2px solid #666b65;
            border-radius: 6px;
            box-sizing: border-box;
        }

        button {
            background-color: #c39d54;
            color: #101414;
            font-weight: 700;
            border: none;
            padding: 12px 20px;
            cursor: pointer;
            border-radius: 5px;
            font-family: inherit;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #e0c27f;
        }

        input:focus, button:focus { outline: 3px solid #e0c27f; outline-offset: 2px; }

        .error { color: #ffb4ab; }

        .logo { display: block; width: 4.5rem; margin: 0 auto 1.75rem; }
        .logo img { display: block; width: 100%; height: auto; }
        .back { display: block; margin-top: 1.25rem; color: #c8c8c0; font-size: .9rem; }
        body { font-family: 'DM Sans', Arial, sans-serif; }
    </style>
</head>

<body>

    <form method="POST" action="{{ route('template.verify', ['pageId' => $page->id]) }}">
        @csrf
        <a class="logo" href="{{ route('home') }}"><img src="{{ asset('img/homepage/Logo_Sytske_wit.png') }}" alt="Sytske Puister Fotografie, naar de homepage" width="480" height="430"></a>
        <h1>Toegang tot je privécollectie</h1>
        <p>Voer het wachtwoord in dat je hebt ontvangen om de foto’s te bekijken.</p>
        @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
        <label for="password">Wachtwoord</label>
        <input type="password" name="password" id="password" autocomplete="current-password" required autofocus>
        <button type="submit">Collectie openen</button>
        <a class="back" href="{{ route('home') }}">&larr; Terug naar de homepage</a>
    </form>

</body>

</html>
