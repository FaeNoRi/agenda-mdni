{{-- Avatar d'un adhérent : sa photo, sinon ses initiales sur la couleur de sa situation (App\Support\Situations).
     Paramètres : $adh, $classe (classe CSS de taille). Garder avatarHTML() (JS, presence.blade.php) identique. --}}
@if($adh->photo_adh)
    <img class="{{ $classe }}" src="{{ asset($adh->photo_adh) }}" alt="" loading="lazy">
@else
    <span class="{{ $classe }} fl-initiales" style="background: {{ \App\Support\Situations::couleur($adh->situation_adh) }};" aria-hidden="true">{{ \App\Support\Situations::initiales($adh->nom_adh) }}</span>
@endif
