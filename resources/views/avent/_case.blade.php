{{--
    Corps de la fenêtre d'une case (renvoyé par POST /avent/{jour}/ouvrir).
    Variables : $jour, $case (categorie, titre, texte, touches?), $annee, $bilan (case 24 : ['equipe' => [...], 'perso' => [...]]),
    $message, $signature (mot de fin d'année, config/avent.php).
--}}
<div style="padding: 22px 24px; display: flex; flex-direction: column; gap: 14px; color: var(--c-text);">
    <h2 id="avModaleTitre" style="margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -.01em;">{{ $case['titre'] }}</h2>

    @if(!empty($case['touches']))
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            @foreach($case['touches'] as $i => $touche)
                @if($i > 0 && !in_array($touche, ['→'], true))<span style="font-size: 18px; font-weight: 700; color: var(--c-muted);" aria-hidden="true">+</span>@endif
                @if($touche === '→')<span style="font-size: 14px; color: var(--c-muted);">ou</span>@endif
                <kbd class="av-kbd">{{ $touche }}</kbd>
            @endforeach
        </div>
    @endif

    <p style="margin: 0; font-size: 16px; line-height: 1.55;">{{ $case['texte'] }}</p>

    @if($bilan)
        <style>
            .avb-grille { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-top: 6px; }
            .avb-titre { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 17px; font-weight: 800; }
            .avb-tuiles { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .avb-tuile { display: flex; flex-direction: column; gap: 3px; padding: 14px; border-radius: 10px; background: var(--c-surface-2); border: 1px solid var(--c-bord); }
            .avb-tuile--perso { border-top: 4px solid var(--tblr-primary); }
            .avb-label { font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--c-muted); }
            .avb-valeur { font-size: 26px; font-weight: 800; letter-spacing: -.02em; line-height: 1.15; overflow-wrap: anywhere; }
            .avb-detail { font-size: 13.5px; color: var(--c-muted); line-height: 1.35; }
            .avb-mot { margin-top: 8px; padding: 18px 20px; border-radius: 10px; border: 1px solid var(--c-bord); background: var(--c-surface); display: flex; gap: 14px; align-items: flex-start; }
            @media (max-width: 767px) { .avb-grille, .avb-tuiles { grid-template-columns: 1fr; } }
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
