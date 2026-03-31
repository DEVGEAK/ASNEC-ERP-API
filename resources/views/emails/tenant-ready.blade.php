@component('mail::message')

# Votre espace est prêt !

Bonjour,

Votre espace **{{ $tenant->name }}** sur {{ $appName }} a été créé avec succès.

Voici vos informations de connexion :

- **Email** : {{ $email }}
@if($dnsCreated && $subdomain)
- **Votre URL dédiée** : `https://{{ $subdomain }}`
@else
- **Identifiant tenant** : `{{ $tenant->slug }}`
@endif

@component('mail::button', ['url' => $loginUrl, 'color' => 'primary'])
Accéder à mon espace
@endcomponent

Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :
{{ $loginUrl }}

@if($dnsCreated && $subdomain)
> **Votre sous-domaine dédié** `{{ $subdomain }}` est actif. Vous pouvez vous connecter directement via cette adresse une fois les DNS propagés (délai habituel : quelques minutes à 24 h).
@endif

---

Cordialement,
**{{ $appName }}**

@endcomponent
