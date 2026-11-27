<x-guest-layout>
    <div class="mb-6 text-center"><a href="{{ route('home') }}" class="text-3xl font-bold text-gray-900">resto<span class="text-orange-700">wen</span></a><p class="mt-2 text-sm text-gray-600">Espace réservé à l’équipe</p></div>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}">@csrf
        <div><x-input-label for="email" value="Adresse e-mail" /><x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" /><x-input-error :messages="$errors->get('email')" class="mt-2" /></div>
        <div class="mt-4"><x-input-label for="password" value="Mot de passe" /><x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" /><x-input-error :messages="$errors->get('password')" class="mt-2" /></div>
        <div class="flex items-center justify-end mt-4">@if (Route::has('password.request'))<a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('password.request') }}">Mot de passe oublié ?</a>@endif<x-primary-button class="ms-3">Se connecter</x-primary-button></div>
    </form>
</x-guest-layout>
