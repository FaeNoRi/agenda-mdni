{{-- Contenu d'une case déjà ouverte dans la grille (aussi utilisé comme modèle côté navigateur). --}}
<span class="av-haut">
    <span class="av-num">{{ $jour }}</span>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2fb344" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
</span>
<span class="av-cat"><i class="av-pastille" style="background: {{ $couleur }};"></i>{{ $categorie === 'Bilan' ? 'Bilan' : $categorie }}</span>
<span class="av-titre-case">{{ $titre }}</span>
