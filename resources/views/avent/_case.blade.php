{{--
    Corps de la fenêtre d'une case (renvoyé par POST /avent/{jour}/ouvrir).
    Variables : $jour, $case (categorie, titre, texte, touches?), $annee, $bilan (case 24 : ['equipe' => [...], 'perso' => [...]]),
    $message, $signature (mot de fin d'année, config/avent.php).
--}}
<div style="padding: 22px 24px; display: flex; flex-direction: column; gap: 14px; color: var(--c-text);">
    @if($bilan)
        {{-- Scène de Noël du 24 : son propre fond de nuit, donc identique en mode clair et en mode sombre. --}}
        <div class="avb-scene">
            <div class="avb-lampes" aria-hidden="true"><i></i><i></i></div>
            @for($i = 0; $i < 34; $i++)
                @php $t = [3, 4, 4, 6][$i % 4]; @endphp
                <i class="avb-flocon" aria-hidden="true" style="left: {{ ($i * 37 + 5) % 100 }}%; top: {{ ($i * 53 + 11) % 82 }}%; width: {{ $t }}px; height: {{ $t }}px; animation-duration: {{ 6 + $i % 5 }}s; animation-delay: -{{ ($i * 17) % 90 / 10 }}s;"></i>
            @endfor
            <h2 id="avModaleTitre">{{ $case['titre'] }}</h2>
            <div class="avb-neige" aria-hidden="true">
                @for($i = 0; $i < 40; $i++)<i style="height: {{ [18, 24, 18, 12, 18, 24, 30, 24, 18, 12][$i % 10] }}px;"></i>@endfor
            </div>
            @include('layouts.noel._sapin', ['classe' => 'avb-sapin'])
        </div>
    @else
        <h2 id="avModaleTitre" style="margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -.01em;">{{ $case['titre'] }}</h2>
    @endif

    @if(!empty($case['touches']))
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            @foreach($case['touches'] as $i => $touche)
                @if($i > 0 && !in_array($touche, ['→'], true))<span style="font-size: 18px; font-weight: 700; color: var(--c-muted);" aria-hidden="true">+</span>@endif
                @if($touche === '→')<span style="font-size: 14px; color: var(--c-muted);">ou</span>@endif
                <kbd class="av-kbd">{{ $touche }}</kbd>
            @endforeach
        </div>
    @endif

    @if($case['texte'])<p style="margin: 0; font-size: 16px; line-height: 1.55;">{{ $case['texte'] }}</p>@endif

    @if($bilan)
        <style>
            .avb-grille { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-top: 6px; }
            .avb-titre { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 17px; font-weight: 800; }
            .avb-tuiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .avb-tuile { display: flex; flex-direction: column; gap: 3px; padding: 14px; border-radius: 10px; background: var(--c-surface-2); border: 1px solid var(--c-bord); }
            /* Liserés rouge, vert et or en alternance : couleurs fixes, lisibles sur fond clair comme sombre. */
            .avb-tuile { border-top: 4px solid #e03131; }
            .avb-tuile:nth-child(3n + 2) { border-top-color: #2f9e44; }
            .avb-tuile:nth-child(3n) { border-top-color: #fab005; }
            .avb-label { font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--c-muted); }
            .avb-valeur { font-size: 26px; font-weight: 800; letter-spacing: -.02em; line-height: 1.15; overflow-wrap: anywhere; }
            .avb-detail { font-size: 13.5px; color: var(--c-muted); line-height: 1.35; }
            /* Le mot de fin d'année, dans un cadre « sucre d'orge ». */
            .avb-mot { margin-top: 8px; padding: 18px 20px; border-radius: 14px; border: 8px solid transparent; display: flex; gap: 14px; align-items: flex-start;
                       background: linear-gradient(var(--c-surface), var(--c-surface)) padding-box,
                                   repeating-linear-gradient(135deg, #e03131 0 12px, #fff 12px 20px, #2f9e44 20px 32px, #fff 32px 40px) border-box;
                       box-shadow: 0 0 0 1px var(--c-bord); }

            .avb-scene { position: relative; overflow: hidden; height: 190px; margin: -22px -24px 0; background: linear-gradient(#0b1a3a, #1d3a6b 70%, #35588f); }
            .avb-scene h2 { position: absolute; left: 28px; top: 62px; z-index: 2; margin: 0; max-width: calc(100% - 270px); font-size: 32px; line-height: 1.15; font-weight: 800; letter-spacing: -.02em; color: #fff; text-shadow: 0 2px 0 rgba(0, 0, 0, .35); }
            .avb-sapin { position: absolute; right: 36px; bottom: 6px; width: 194px; height: 153px; z-index: 1; }
            .avb-neige { position: absolute; left: 0; right: 0; bottom: 0; display: flex; align-items: flex-end; }
            .avb-neige i { flex: 1; margin-right: -1px; background: #edf2f8; }
            .avb-flocon { position: absolute; background: #fff; opacity: .85; }
            .avb-lampes { position: absolute; left: 0; right: 0; top: 0; height: 28px; z-index: 2; }
            .avb-lampes i { position: absolute; inset: 0 0 2px; image-rendering: pixelated; }
            .avb-lampes i:nth-child(1) { background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='112' height='28' viewBox='0 0 28 7' shape-rendering='crispEdges'%3E%3Cpath fill='%2340c057' d='M0 0h4v1H0zM4 1h6v1H4zM10 0h8v1h-8zM18 1h6v1h-6zM24 0h4v1h-4z'/%3E%3Cpath fill='%23ff6b6b' d='M6 3h3v2H6zM7 5h1v1H7z'/%3E%3Cpath fill='%23868e96' d='M6 2h3v1H6z'/%3E%3C/svg%3E") repeat-x; }
            .avb-lampes i:nth-child(2) { background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='112' height='28' viewBox='0 0 28 7' shape-rendering='crispEdges'%3E%3Cpath fill='%23ffd43b' d='M20 3h3v2h-3zM21 5h1v1h-1z'/%3E%3Cpath fill='%234dabf7' d='M13 2h3v2h-3zM14 4h1v1h-1z'/%3E%3Cpath fill='%23868e96' d='M20 2h3v1h-3zM13 1h3v1h-3z'/%3E%3C/svg%3E") repeat-x; }
            html[data-noel="complet"] .avb-lampes i:nth-child(2) { animation: avb-brille 1.6s ease-in-out infinite; }
            html[data-noel="complet"] .avb-sapin .brille { animation: avb-brille 1.6s ease-in-out infinite; }
            html[data-noel="complet"] .avb-flocon { animation: avb-tombe 8s linear infinite; }
            @keyframes avb-brille { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
            @keyframes avb-tombe { from { transform: translate(0, -190px); } to { transform: translate(14px, 190px); } }
            @media (prefers-reduced-motion: reduce) { .avb-scene i, .avb-sapin .brille { animation: none !important; } }
            @media (max-width: 767px) {
                .avb-grille, .avb-tuiles { grid-template-columns: 1fr; }
                .avb-scene h2 { left: 20px; top: 48px; max-width: 54%; font-size: 22px; }
                .avb-sapin { right: 8px; width: 140px; height: 110px; }
            }
        </style>

        <div class="avb-grille">
            <section>
                <h3 class="avb-titre">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M16 3.13a4 4 0 0 1 0 7.75M21 21v-2a4 4 0 0 0-3-3.85"/></svg>
                    Toute l'équipe en {{ $annee }}
                </h3>
                <div class="avb-tuiles">
                    @forelse($bilan['equipe'] as $t)
                        <div class="avb-tuile"><span class="avb-label">{{ $t['label'] }}</span><span class="avb-valeur">{{ $t['valeur'] }}</span><span class="avb-detail">{{ $t['detail'] }}</span></div>
                    @empty
                        <p style="color: var(--c-muted); margin: 0;">Pas encore de chiffres pour cette année.</p>
                    @endforelse
                </div>
            </section>
            <section>
                <h3 class="avb-titre">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/></svg>
                    Rien que pour toi
                </h3>
                <div class="avb-tuiles">
                    @foreach($bilan['perso'] as $t)
                        <div class="avb-tuile avb-tuile--perso"><span class="avb-label">{{ $t['label'] }}</span><span class="avb-valeur">{{ $t['valeur'] }}</span><span class="avb-detail">{{ $t['detail'] }}</span></div>
                    @endforeach
                </div>
            </section>
        </div>

        @if($message)
            <div class="avb-mot">
                <svg style="flex: none; color: var(--tblr-primary);" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <span class="avb-label">Le petit mot de fin d'année</span>
                    <p style="margin: 0; font-size: 15px; line-height: 1.6; white-space: pre-line;">{{ $message }}</p>
                    @if($signature)<span style="font-weight: 700;">{{ $signature }}</span>@endif
                </div>
            </div>
        @endif
    @endif
</div>
