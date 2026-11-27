<x-guest-layout>
    <p class="rw-auth-eyebrow" style="color:#b64d30"><i class="bi bi-lock"></i> Espace équipe</p>
    <h2 class="rw-auth-heading">Heureux de vous revoir.</h2>
    <p class="rw-auth-intro">Connectez-vous pour retrouver votre espace de travail Restowen.</p>
    <x-auth-session-status class="rw-auth-success" :status="session('status')" />
    @if($errors->any())<div class="rw-auth-alert" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('login') }}">@csrf
        <div class="rw-auth-field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="vous@restowen.com"><x-input-error :messages="$errors->get('email')" class="rw-auth-error" /></div>
        <div class="rw-auth-field"><label for="password">Mot de passe</label><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe"><x-input-error :messages="$errors->get('password')" class="rw-auth-error" /></div>
        <div class="rw-auth-actions">@if (Route::has('password.request'))<a href="{{ route('password.request') }}">Mot de passe oublié ?</a>@else<span></span>@endif<button class="rw-auth-submit" type="submit">Se connecter <i class="bi bi-arrow-right"></i></button></div>
    </form>
</x-guest-layout>
