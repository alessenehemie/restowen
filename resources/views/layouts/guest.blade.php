<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Restowen') }} · Connexion</title>
    <link rel="icon" href="{{ asset('assets/images/babuka-logo-mark.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/plus-jakarta-sans-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/restowen-enhancements.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="rw-auth-page">
    <main class="rw-auth-shell">
        <aside class="rw-auth-story" aria-label="Restowen">
            <div class="rw-auth-story__shade"></div>
            <a class="rw-auth-brand" href="{{ route('home') }}"><img src="{{ asset('assets/images/babuka-logo-mark.svg') }}" alt=""><span>resto<b>wen</b></span></a>
            <div class="rw-auth-story__copy">
                <span class="rw-auth-eyebrow"><i class="bi bi-stars"></i> La belle cuisine ivoirienne</span>
                <h1>Le goût du partage,<br><em>au quotidien.</em></h1>
                <p>Un espace simple pour faire vivre le restaurant et accueillir chaque client avec soin.</p>
            </div>
            <div class="rw-auth-story__foot"><span><i class="bi bi-geo-alt"></i> Abidjan, Côte d’Ivoire</span><span>Fait avec cœur · Restowen</span></div>
        </aside>
        <section class="rw-auth-content">
            <div class="rw-auth-card">
                <a class="rw-auth-mobile-brand" href="{{ route('home') }}"><img src="{{ asset('assets/images/babuka-logo-mark.svg') }}" alt=""><span>resto<b>wen</b></span></a>
                {{ $slot }}
            </div>
            <p class="rw-auth-copyright">© {{ date('Y') }} Restowen · Accès réservé à l’équipe</p>
        </section>
    </main>
</body>
</html>
