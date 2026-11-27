<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Restowen — Restaurant')</title>
    <link rel="icon" href="{{ asset('assets/images/babuka-logo-mark.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fonts/plus-jakarta-sans-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/restowen-enhancements.css') }}">
    <style>
      .rw-header-actions{display:flex;align-items:center;gap:12px}.rw-brand{font-family:Fraunces,serif;font-weight:700;font-size:1.55rem;color:var(--bb-ink)}.rw-brand span{color:var(--bb-paprika)}
      .rw-alert{position:relative;z-index:5}.rw-empty{padding:3rem;text-align:center;background:var(--bb-cream);border-radius:20px}.rw-price{font-family:Fraunces,serif;font-weight:700;color:var(--bb-paprika);font-size:1.2rem}.rw-label{display:block;font-size:.86rem;font-weight:700;margin:0 0 .35rem}.rw-input{width:100%;padding:.8rem 1rem;border:1px solid #dedbd5;border-radius:12px;margin-bottom:1rem}.rw-panel{background:white;border:1px solid #e9e6df;border-radius:18px;padding:1.5rem;margin-bottom:1rem}.rw-status{display:inline-flex;padding:.4rem .85rem;border-radius:99px;background:#f5e5da;color:#8d341b;font-weight:700;text-transform:capitalize}.rw-footer{padding:2rem 0;background:#20231e;color:#fff}.rw-footer a{color:#f1cf87}.rw-form-error{margin:-.65rem 0 1rem;color:#b42318;font-size:.82rem}
    </style>
    @stack('head')
</head>
<body>
  <div class="bb-topbar"><div class="container"><div class="bb-topbar__inner"><ul class="bb-topbar__list"><li><i class="bi bi-geo-alt-fill"></i>Abidjan, Côte d’Ivoire</li><li class="d-none d-md-inline-flex"><i class="bi bi-clock-fill"></i>Ouvert tous les jours · 11h–23h</li></ul><ul class="bb-topbar__list bb-topbar__list--secondary"><li><i class="bi bi-telephone-fill"></i>+225 07 00 00 00 00</li></ul></div></div></div>
  <header class="bb-header bb-header--sticky"><div class="container"><div class="bb-header__inner">
    <a class="bb-logo" href="{{ route('home') }}"><img class="bb-logo__mark" src="{{ asset('assets/images/babuka-logo-mark.svg') }}" alt="" width="48" height="48"><span class="rw-brand">resto<span>wen</span></span></a>
    <nav class="bb-nav"><ul class="bb-nav__list"><li><a class="bb-nav__link" href="{{ route('home') }}">Accueil</a></li><li><a class="bb-nav__link" href="{{ route('menu') }}">Notre menu</a></li>@auth @if(auth()->user()->hasRole('admin'))<li><a class="bb-nav__link" href="{{ route('admin.dashboard') }}">Administration</a></li>@elseif(auth()->user()->hasRole('cuisinier'))<li><a class="bb-nav__link" href="{{ route('cuisine.commandes') }}">Cuisine</a></li>@else<li><a class="bb-nav__link" href="{{ route('salle.commandes') }}">Salle</a></li>@endif @endauth
@if(session('restowen_table_id'))<li><span class="bb-nav__link">Table {{ \App\Models\TableSalle::find(session('restowen_table_id'))?->numero }}</span></li>@endif</ul></nav>
    <div class="rw-header-actions"><a class="bb-header__action" href="{{ route('cart') }}" aria-label="Panier"><i class="bi bi-bag"></i><span class="bb-header__count">{{ array_sum(array_column(session('restowen_cart', []), 'quantite')) }}</span></a>@auth<a class="bb-btn bb-btn--sm" href="{{ route('dashboard') }}">Mon espace</a>@else<a class="bb-btn bb-btn--sm" href="{{ route('login') }}">Équipe</a>@endauth</div>
  </div></div></header>
  @if(session('success'))<div class="container rw-alert"><div class="alert alert-success mt-3">{{ session('success') }}</div></div>@endif
  @if($errors->any())<div class="container rw-alert"><div class="alert alert-danger mt-3">{{ $errors->first() }}</div></div>@endif
  @yield('content')
  <footer class="rw-footer"><div class="container d-flex flex-wrap justify-content-between gap-3"><strong>Restowen · La belle cuisine ivoirienne</strong><span>Menu digital · Commande par QR code · Paiement auprès du serveur</span></div></footer>
  <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script><script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script><script src="{{ asset('assets/js/gsap.min.js') }}"></script><script src="{{ asset('assets/js/ScrollTrigger.min.js') }}"></script><script src="{{ asset('assets/js/main.js') }}"></script>
  @stack('scripts')
</body></html>


