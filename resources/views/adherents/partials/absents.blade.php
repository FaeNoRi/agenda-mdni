{{-- Floppy Là — tiroir « Liste des adhérents » (absents) : une ligne touchable par personne.
     Rendu au chargement (presence.blade.php) et par /presence/partials (synchronisation) : garder makeAbsentLiHTML() (JS) identique.
     Rangé par nom de famille, une rubrique par première lettre (reconstruite côté JS par regrouperAbsents()). --}}
@php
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

@php
  $absentsTries = $absents->sortBy(fn ($a) => \App\Support\NomsAdherents::cleTri($a->nom_adh), SORT_NATURAL)->values();
  $lettrePrec = null;
@endphp
@forelse($absentsTries as $adh)
  @php
    $lettre = \App\Support\NomsAdherents::lettre($adh->nom_adh);
    $clr   = $colors[$adh->situation_adh] ?? 'gray';
    $photo = $adh->photo_adh ? asset($adh->photo_adh) : '';
    $blob  = mb_strtolower($adh->nom_adh.' '.$adh->situation_adh.' '.$adh->dom_adh, 'UTF-8');
  @endphp
  @if($lettre !== $lettrePrec)
    <li class="fl-lettre" aria-hidden="true">{{ $lettre }}</li>
    @php $lettrePrec = $lettre; @endphp
  @endif

  <li class="fl-absent adh-card" role="button" tabindex="0"
      data-id="{{ $adh->id }}"
      data-nom="{{ $adh->nom_adh }}"
      data-situation="{{ $adh->situation_adh }}"
      data-dom="{{ $adh->dom_adh }}"
      data-date="{{ $adh->date_adh ? $adh->date_adh->format('Y-m-d') : '' }}"
      data-photo="{{ $photo }}"
      data-present="0"
      data-cgu="{{ $adh->isCGU ? 1 : 0 }}"
      data-color="{{ $clr }}"
      data-searchblob="{{ $blob }}">
    @include('adherents.partials._avatar', ['classe' => 'fl-av'])
    <span class="fl-txt">
      <span class="fl-nom">{{ $adh->nom_adh }}</span>
      <span class="fl-sous">{{ $adh->situation_adh }}{{ $adh->dom_adh ? ' · '.$adh->dom_adh : '' }}</span>
    </span>
  </li>
@empty
  <li class="fl-absent-vide">Aucun absent 🎉</li>
@endforelse
