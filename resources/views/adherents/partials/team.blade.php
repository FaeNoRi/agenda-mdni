{{-- Floppy Là — colonne « Équipe MDNI » : une ligne par membre (pastille d'état verte / grise, rouge si adhésion expirée).
     Rendu au chargement (presence.blade.php) et par /presence/partials (synchronisation) : garder makeTeamRowHTML() (JS) identique. --}}
@php
  use Carbon\Carbon;
  $colors = [
    'MDNI' => 'info',
    'Étudiant' => 'success',
    'Bénévole' => 'secondary',
    'Porteur de projet' => 'warning',
    'Chef d\'entreprise' => 'danger',
    'Salarié' => 'secondary',
    'Particulier' => 'warning',
  ];
@endphp

@foreach($equipe as $adh)
  @php
    $clr = $colors[$adh->situation_adh] ?? 'gray';
    $isExpired = $adh->date_adh && Carbon::today()->gt($adh->date_adh);
    $photo = $adh->photo_adh ? asset($adh->photo_adh) : '';
  @endphp
  <div class="fl-equipe adh-card{{ $adh->isPresent ? ' is-present' : '' }}{{ $isExpired ? ' is-expire' : '' }}" role="button" tabindex="0"
       data-id="{{ $adh->id }}"
       data-nom="{{ $adh->nom_adh }}"
       data-situation="{{ $adh->situation_adh }}"
       data-dom="{{ $adh->dom_adh }}"
       data-date="{{ $adh->date_adh ? $adh->date_adh->format('Y-m-d') : '' }}"
       data-photo="{{ $photo }}"
       data-present="{{ $adh->isPresent ? 1 : 0 }}"
       data-cgu="{{ $adh->isCGU ? 1 : 0 }}"
       data-color="{{ $clr }}">
    <span class="fl-av-wrap">@include('adherents.partials._avatar', ['classe' => 'fl-av'])<span class="fl-dot"></span></span>
    <span class="fl-txt">
      <span class="fl-nom">{{ $adh->nom_adh }}</span>
      <span class="fl-sous">{{ $adh->dom_adh }}</span>
    </span>
    <span class="fl-etat"></span>
  </div>
@endforeach
