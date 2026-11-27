@extends('layouts.restaurant')
@section('title', 'Cuisine — Restowen')
@section('content')
<main>
    <section class="bb-section">
        <div class="container" data-order-screen>
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <p class="bb-kicker">Espace cuisine</p>
                    <h1 class="bb-section-head__title mb-1">Lots par table</h1>
                    <p class="text-muted mb-0">Chaque carte rassemble les commandes transmises pour la même table.</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="bb-btn bb-btn--outline">Déconnexion</button></form>
            </div>

            @forelse($groups as $group)
                @php
                    $orderCount = $group->commandes->count();
                    $groupTotal = $group->commandes->sum('total');
                    $statuses = $group->commandes->pluck('statut')->unique();
                    $canStart = $orderCount > 0 && $statuses->every(fn ($status) => in_array($status, ['validee', 'en_cours', 'prete'], true)) && $statuses->contains('validee');
                    $canMarkReady = $orderCount > 0 && $statuses->every(fn ($status) => in_array($status, ['en_cours', 'prete'], true)) && $statuses->contains('en_cours');
                @endphp
                <article class="rw-panel rw-kitchen-group">
                    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <span class="rw-status">{{ $orderCount }} {{ $orderCount === 1 ? 'commande' : 'commandes' }}</span>
                            <h2 class="h3 mt-3 mb-1">Table {{ $group->tableSalle->numero }} · Groupe #{{ $group->id }}</h2>
                            <p class="text-muted mb-0">Transmis à {{ $group->transmise_at?->format('H:i') }}</p>
                        </div>
                        <strong class="fs-5">{{ number_format($groupTotal, 0, ',', ' ') }} FCFA</strong>
                    </header>

                    <div class="rw-kitchen-orders">
                        @foreach($group->commandes as $order)
                            <section class="border-top py-3">
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                    <div><strong>Commande #{{ $order->id }} · {{ $order->prenom_client }} {{ $order->nom_client }}</strong><span class="rw-status ms-2">{{ str_replace('_', ' ', $order->statut) }}</span></div>
                                    <span>{{ number_format($order->total, 0, ',', ' ') }} FCFA</span>
                                </div>
                                @foreach($order->lignes as $line)
                                    <div class="d-flex justify-content-between gap-3 py-1">
                                        <span><strong>{{ $line->quantite }} × {{ $line->plat->nom }}</strong>@if($line->commentaire) <em class="text-danger">— {{ $line->commentaire }}</em>@endif</span>
                                    </div>
                                @endforeach
                            </section>
                        @endforeach
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @if($canStart)
                            <form method="POST" action="{{ route('cuisine.groupes.transition', [$group, 'en-cours']) }}">@csrf @method('PATCH')<button class="bb-btn">Commencer tout le groupe</button></form>
                        @elseif($canMarkReady)
                            <form method="POST" action="{{ route('cuisine.groupes.transition', [$group, 'prete']) }}" onsubmit="return confirm('Confirmer que toutes les commandes du groupe sont prêtes ?')">@csrf @method('PATCH')<button class="bb-btn">Tout le groupe est prêt</button></form>
                        @else
                            <span class="text-muted">Groupe en cours de traitement.</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rw-empty"><i class="bi bi-clipboard-check fs-1"></i><h2>Aucun groupe en préparation</h2><p>Les lots transmis par la salle apparaîtront ici.</p></div>
            @endforelse
            <div class="mt-4">{{ $groups->links() }}</div>
        </div>
    </section>
</main>
@push('scripts')<script>const refreshOrders=()=>{if(!document.hidden)window.location.reload()};setInterval(refreshOrders,4000);</script>@endpush
@endsection
