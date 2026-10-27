<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title')</title>

    <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/normalize.css@8.0.1/normalize.css" rel="stylesheet">

    <style>

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-x: hidden;
            font-family: 'Nunito', sans-serif;
            font-size: 2rem;
            background-color: #f4f4f4;
            color: #333;
        }

        main {
            height: 100vh;
            display: flex;
            flex-direction: column;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .error__code {
            font-size: clamp(2rem, 1.5385rem + 2.0513vw, 4rem);
        }

        .error__message {
            font-size: clamp(1rem, 0.7692rem + 1.0256vw, 2rem);
        }
    </style>
</head>

<body>
    <main>
        <img src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}" aria-label="{{ config('app.name') }}">

        <div class="error">
            <h1 class="error__code">@yield('code')</h1>
            <p class="error__message">@yield('message')</p>
            @hasSection('link')
                <p>@yield('link')</p>
            @endif
        </div>
    </main>
</body>

</html>
