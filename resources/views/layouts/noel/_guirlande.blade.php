{{--
    Guirlande de Noël sous la barre de navigation : festons de branches de sapin touffues, boules placées de façon irrégulière
    (nombre, position, longueur de fil, taille et couleur varient d'un feston à l'autre), petites lumières aux attaches.
    Affichée pour les habillages « complet » (animée) et « fixe » (immobile) ; masquée pour « discret » et « off ».

    Les aiguilles : des traits pointillés très épais (stroke-dasharray) dessinent de petites barres perpendiculaires à la corde,
    comme une branche de sapin. vector-effect="non-scaling-stroke" garde ces aiguilles fines quelle que soit la largeur du feston.
--}}
@php
    $couleurs = ['#e03131', '#fab005', '#f1f3f5', '#1c7ed6', '#c92a2a'];
    // Par feston : [position sur la corde (0 à 1), longueur du fil (px), diamètre (px), couleur]
    $festons = [
        [[.38, 6, 16, 0]],
        [[.21, 14, 13, 1], [.66, 3, 18, 2]],
        [[.57, 11, 15, 3]],
        [[.29, 4, 18, 0], [.51, 19, 12, 1], [.79, 8, 14, 2]],
        [[.72, 13, 16, 4]],
        [[.17, 6, 13, 2], [.47, 16, 18, 0]],
        [[.61, 4, 15, 1]],
        [[.34, 10, 17, 3], [.82, 5, 12, 0]],
        [[.49, 17, 14, 2]],
        [[.25, 5, 15, 4], [.59, 12, 18, 1]],
        [[.42, 8, 13, 3], [.71, 18, 16, 2]],
        [[.31, 14, 17, 0]],
    ];
    // Hauteur de la corde (px, depuis le haut du feston) à la position t : même courbe que le tracé « M0 2 Q50 30 100 2 ».
    $corde = fn (float $t) => -4 + 2 + 56 * $t * (1 - $t);
    $trace = 'M0 2Q50 30 100 2';
@endphp
<style>
    .noel-guirlande { position: relative; z-index: 20; display: none; height: 0; pointer-events: none; }
    html[data-noel="complet"] .noel-guirlande, html[data-noel="fixe"] .noel-guirlande { display: flex; }
    .noel-feston { position: relative; flex: 1; }
    .noel-feston svg { position: absolute; top: -4px; left: 0; display: block; width: 100%; height: 22px; overflow: visible; }
    .noel-boule { position: absolute; width: 18px; margin-left: -9px; display: flex; flex-direction: column; align-items: center; transform-origin: 50% 0; }
    .noel-boule .fil { width: 1px; background: #8a94a3; }
    .noel-boule .attache { width: 7px; height: 4px; border-radius: 1px; background: #c9a227; }
    .noel-boule .boule { position: relative; border-radius: 50%; box-shadow: inset -3px -3px 0 rgba(0, 0, 0, .14); }
    .noel-boule .boule::after { content: ""; position: absolute; top: 22%; left: 24%; width: 26%; height: 26%; border-radius: 50%; background: rgba(255, 255, 255, .7); }
    .noel-lumiere { position: absolute; left: -3px; top: -3px; width: 6px; height: 6px; border-radius: 50%; background: #ffd43b; box-shadow: 0 0 6px #ffd43b; }
    html[data-noel="complet"] .noel-boule { animation: noel-balance 3.4s ease-in-out infinite; }
    html[data-noel="complet"] .noel-lumiere { animation: noel-scintille 1.6s ease-in-out infinite; }
    @keyframes noel-balance { 0%, 100% { transform: rotate(-5deg); } 50% { transform: rotate(5deg); } }
    @keyframes noel-scintille { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
    @media (prefers-reduced-motion: reduce) { .noel-boule, .noel-lumiere { animation: none !important; } }
    /* Les boules pendent sous la barre : l'en-tête de page descend un peu pour ne pas être caché. */
    html[data-noel="complet"] .noel-guirlande + header, html[data-noel="fixe"] .noel-guirlande + header { padding-top: 36px; }
    @media (max-width: 640px) { .noel-feston:nth-child(n+7) { display: none; } }
</style>
<div class="noel-guirlande" aria-hidden="true">
    @foreach($festons as $i => $boules)
        <div class="noel-feston">
            <svg viewBox="0 0 100 22" preserveAspectRatio="none">
                {{-- Corde sombre, puis trois couches d'aiguilles décalées pour le volume, puis quelques reflets clairs. --}}
                <path d="{{ $trace }}" fill="none" stroke="#1b5e2b" stroke-width="9" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                <path d="{{ $trace }}" fill="none" stroke="#237a35" stroke-width="15" stroke-dasharray="1.3 2.2" vector-effect="non-scaling-stroke"/>
                <path d="{{ $trace }}" transform="translate(0 1.2)" fill="none" stroke="#2f9e44" stroke-width="12" stroke-dasharray="1.1 2.6" stroke-dashoffset="1.6" vector-effect="non-scaling-stroke"/>
                <path d="{{ $trace }}" transform="translate(0 -1)" fill="none" stroke="#40c057" stroke-width="8" stroke-dasharray="1 3.4" stroke-dashoffset="2.4" vector-effect="non-scaling-stroke"/>
                <path d="{{ $trace }}" fill="none" stroke="#8ce99a" stroke-width="4" stroke-dasharray="1 7" stroke-dashoffset="{{ $i % 4 }}" stroke-opacity=".7" vector-effect="non-scaling-stroke"/>
            </svg>
            @foreach($boules as $j => [$t, $fil, $taille, $couleur])
                <div class="noel-boule" style="left: {{ $t * 100 }}%; top: {{ round($corde($t) + 4) }}px; animation-delay: -{{ number_format($i * .45 + $j * 1.3, 2) }}s;{{ ($i + $j) % 2 ? ' animation-direction: reverse;' : '' }}">
                    <span class="fil" style="height: {{ $fil }}px;"></span>
                    <span class="attache"></span>
                    <span class="boule" style="width: {{ $taille }}px; height: {{ $taille }}px; background: {{ $couleurs[$couleur] }};"></span>
                </div>
            @endforeach
            <span class="noel-lumiere" style="animation-delay: -{{ number_format($i * .45, 2) }}s;"></span>
        </div>
    @endforeach
</div>
