{{--
    Guirlande de Noël sous la barre de navigation : festons verts, boules qui se balancent, petites lumières.
    Affichée pour les habillages « complet » (animée) et « fixe » (immobile) ; masquée pour « discret » et « off ».
--}}
@php
    $boules = ['#e03131', '#fab005', '#2f9e44', '#f1f3f5'];
@endphp
<style>
    .noel-guirlande { position: relative; z-index: 20; display: none; height: 0; pointer-events: none; }
    html[data-noel="complet"] .noel-guirlande, html[data-noel="fixe"] .noel-guirlande { display: flex; }
    .noel-feston { position: relative; flex: 1; }
    .noel-feston svg { position: absolute; top: -4px; left: 0; display: block; width: 100%; height: 22px; }
    .noel-boule { position: absolute; left: 50%; top: 9px; width: 18px; margin-left: -9px; display: flex; flex-direction: column; align-items: center; transform-origin: 50% 0; }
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
    html[data-noel="complet"] .noel-guirlande + header, html[data-noel="fixe"] .noel-guirlande + header { padding-top: 30px; }
    @media (max-width: 640px) { .noel-feston:nth-child(n+7) { display: none; } }
</style>
<div class="noel-guirlande" aria-hidden="true">
    @for($i = 0; $i < 12; $i++)
        <div class="noel-feston">
            <svg viewBox="0 0 100 22" preserveAspectRatio="none"><path d="M0 2Q50 30 100 2" fill="none" stroke="#2b8a3e" stroke-width="4" stroke-linecap="round" vector-effect="non-scaling-stroke"/><path d="M0 2Q50 30 100 2" fill="none" stroke="#69db7c" stroke-width="1.2" stroke-dasharray="2 5" vector-effect="non-scaling-stroke"/></svg>
            <div class="noel-boule" style="animation-delay: -{{ number_format($i * .45, 2) }}s;">
                <span class="fil" style="height: {{ $i % 2 ? 14 : 6 }}px;"></span>
                <span class="attache"></span>
                <span class="boule" style="width: {{ $i % 3 === 0 ? 18 : 15 }}px; height: {{ $i % 3 === 0 ? 18 : 15 }}px; background: {{ $boules[$i % 4] }};"></span>
            </div>
            <span class="noel-lumiere" style="animation-delay: -{{ number_format($i * .45, 2) }}s;"></span>
        </div>
    @endfor
</div>
