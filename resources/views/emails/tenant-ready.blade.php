@component('mail::message')

# Votre espace est prêt !

Bonjour,

Votre espace **{{ $tenant->name }}** sur {{ $appName }} a été créé avec succès.

Voici vos informations de connexion :

- **Email** : {{ $email }}
- **Identifiant tenant** : `{{ $tenant->slug }}`

@component('mail::button', ['url' => $loginUrl, 'color' => 'primary'])
Accéder à mon espace
@endcomponent

Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :
{{ $loginUrl }}

---

Cordialement,
**{{ $appName }}**

@endcomponent
