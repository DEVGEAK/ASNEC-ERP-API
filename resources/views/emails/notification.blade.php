@component('mail::message')

# {{ $titre }}

{{ $message }}

@if($actionUrl)
@component('mail::button', ['url' => $actionUrl, 'color' => 'primary'])
Voir les détails
@endcomponent
@endif

Cordialement,
**{{ $appName }}**

@endcomponent
