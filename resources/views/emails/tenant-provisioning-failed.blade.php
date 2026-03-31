@component('mail::message')

# Création de votre espace — Erreur

Bonjour,

Nous n'avons pas pu créer votre espace **{{ $tenant->name }}** sur {{ $appName }}.

Notre équipe technique a été informée et traitera votre demande dans les plus brefs délais.

Si le problème persiste, contactez notre support à l'adresse : **{{ $supportEmail }}**

---

Cordialement,
**{{ $appName }}**

@endcomponent
