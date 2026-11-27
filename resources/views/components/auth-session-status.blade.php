@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        {{ ['password-updated' => 'Votre mot de passe a été modifié.', 'profile-updated' => 'Votre profil a été mis à jour.', 'verification-link-sent' => 'Un nouveau lien de vérification a été envoyé.'][$status] ?? $status }}
    </div>
@endif
