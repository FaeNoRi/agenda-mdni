{{--
    Petits flocons dans la barre de navigation (comme le bandeau du calendrier de l'avent), à la couleur du texte de la barre.
    Habillages « complet » (rotation très lente) et « fixe » (immobiles) ; rien pour « Couleurs seulement » et « Classique ».
    Purement décoratifs : très transparents, sans bloquer aucun clic.
--}}
@php
    // [position horizontale, haut (px), taille (px), opacité]
    $flocons = [[24, 6, 18, .32], [33, 34, 12, .38], [41, -10, 40, .22], [52, 30, 14, .36], [60, 4, 22, .3],
                [69, 36, 12, .38], [77, -14, 48, .2], [86, 26, 16, .34], [94, 2, 26, .26]];
@endphp
<style>
    /* Pas de z-index sur les enfants de la barre : les menus déroulants doivent rester au-dessus de la guirlande. */
    nav.bg-primary { position: relative; }
    .noel-flocons-nav { position: absolute; inset: 0; overflow: hidden; display: none; pointer-events: none; color: var(--tblr-primary-fg, #fff); }
    html[data-noel="complet"] .noel-flocons-nav, html[data-noel="fixe"] .noel-flocons-nav { display: block; }
    .noel-flocons-nav svg { position: absolute; }
    html[data-noel="complet"] .noel-flocons-nav svg { animation: noel-flocon-tourne 24s linear infinite; }
    @keyframes noel-flocon-tourne { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .noel-flocons-nav svg { animation: none !important; } }
    @media (max-width: 640px) { .noel-flocons-nav svg:nth-child(even) { display: none; } }
</style>
<div class="noel-flocons-nav" aria-hidden="true">
    @foreach($flocons as $i => [$x, $haut, $taille, $opacite])
        <svg style="left: {{ $x }}%; top: {{ $haut }}px; opacity: {{ $opacite }}; animation-delay: -{{ $i * 3 }}s;{{ $i % 2 ? ' animation-direction: reverse;' : '' }}"
             width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="{{ $taille > 30 ? 1.2 : 1.6 }}" stroke-linecap="round"><path d="M12 2v20M3.3 7l17.4 10M3.3 17l17.4-10M9.5 3.5 12 6l2.5-2.5M9.5 20.5 12 18l2.5 2.5"/></svg>
    @endforeach
</div>
