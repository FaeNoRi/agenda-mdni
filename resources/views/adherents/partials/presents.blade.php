{{-- Floppy Là — grille « Coworkers présents » : une tuile par personne (contour vert, rouge si adhésion expirée).
     Rendu au chargement (presence.blade.php) et par /presence/partials (synchronisation) : garder makePresentCardHTML() (JS) identique. --}}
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

@foreach($presents as $adh)
  @php
    $clr = $colors[$adh->situation_adh] ?? 'gray';
    $isExpired = $adh->date_adh && Carbon::today()->gt($adh->date_adh);
    $photo = $adh->photo_adh ? asset($adh->photo_adh) : '';
  @endphp
  <div class="fl-tuile adh-card is-present{{ $isExpired ? ' is-expire' : '' }}" role="button" tabindex="0"
       data-id="{{ $adh->id }}"
       data-nom="{{ $adh->nom_adh }}"
       data-situation="{{ $adh->situation_adh }}"
       data-dom="{{ $adh->dom_adh }}"
       data-date="{{ $adh->date_adh ? $adh->date_adh->format('Y-m-d') : '' }}"
       data-photo="{{ $photo }}"
       data-present="1"
       data-cgu="{{ $adh->isCGU ? 1 : 0 }}"
       data-color="{{ $clr }}">
    <span class="fl-tuile-photo">@include('adherents.partials._avatar', ['classe' => 'fl-tuile-img'])</span>
    <span class="fl-tuile-corps">
      <span class="fl-nom">{{ $adh->nom_adh }}</span>
      @if($adh->situation_adh)<span class="fl-sit" style="--sit: {{ \App\Support\Situations::couleur($adh->situation_adh) }};">{{ $adh->situation_adh }}</span>@endif
      @if($adh->dom_adh)<span class="fl-sous">{{ $adh->dom_adh }}</span>@endif
    </span>
  </div>
@endforeach
