{{--
    Calendrier de l'avent (décembre). Les cases s'ouvrent du 1er au 24 ; le contenu arrive à l'ouverture
    (POST /avent/{jour}/ouvrir), jamais avant son jour. Variables : $cases, $nbOuvertes, $dernier, $annee, $couleurs.
--}}
<x-app-layout>
    <style>
        .av { max-width: 1080px; margin: 0 auto; padding: 2.75rem 1rem 1rem; }
        .av-retour { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; font-weight: 600; }
        .av-carte { background: var(--c-surface); border: 1px solid var(--c-bord); border-radius: 12px; overflow: hidden; box-shadow: 0 1px 2px rgba(24, 36, 51, .05); }
        .av-tete { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px;
                   padding: 26px 28px 30px; background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); }
        .av-tete svg.flocon { position: absolute; pointer-events: none; }
        .av-surtitre { font-size: 13px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
        .av-titre { margin: 4px 0 6px; font-size: 30px; font-weight: 800; letter-spacing: -.02em; line-height: 1.15; }
        .av-intro { margin: 0; font-size: 15px; opacity: .92; max-width: 560px; }
        .av-prog { position: relative; min-width: 220px; display: flex; flex-direction: column; gap: 8px; }
        .av-prog-ligne { display: flex; justify-content: space-between; font-size: 14px; font-weight: 600; }
        .av-prog-barre { height: 8px; border-radius: 99px; background: color-mix(in srgb, var(--tblr-primary-fg, #fff) 28%, transparent); overflow: hidden; }
        .av-prog-barre i { display: block; height: 100%; border-radius: 99px; background: var(--tblr-primary-fg, #fff); transition: width .4s; }

        .av-lampes { position: relative; height: 26px; margin-top: -1px; }
        .av-lampes::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 2px; background: var(--c-text); opacity: .22; }
        .av-lampes div { display: flex; justify-content: space-around; padding: 0 12px; }
        .av-lampe { display: flex; flex-direction: column; align-items: center; }
        .av-lampe::before { content: ""; width: 6px; height: 5px; background: #8a94a3; border-radius: 1px; }
        .av-lampe b { width: 10px; height: 14px; border-radius: 50% 50% 50% 50% / 40% 40% 60% 60%; animation: av-scintille 2.6s ease-in-out infinite; }
        @keyframes av-scintille { 0%, 100% { opacity: 1; } 50% { opacity: .45; } }
        /* Même écartement que sur ordinateur (~ 48 px entre deux ampoules) : moins d'ampoules sur les écrans étroits. */
        @media (max-width: 900px) { .av-lampe:nth-child(n+15) { display: none; } }
        @media (max-width: 600px) { .av-lampe:nth-child(n+9) { display: none; } }

        .av-corps { padding: 14px 28px 28px; display: flex; flex-direction: column; gap: 16px; }
        .av-legende { display: flex; flex-wrap: wrap; gap: 16px; font-size: 13px; color: var(--c-muted); }
        .av-legende span { display: inline-flex; align-items: center; gap: 6px; }
        .av-legende i, .av-pastille { width: 9px; height: 9px; border-radius: 50%; display: inline-block; flex: none; }
        .av-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 12px; }

        .av-case { position: relative; overflow: hidden; min-height: 122px; padding: 12px; border-radius: 10px; font-family: inherit; text-align: left;
                   display: flex; flex-direction: column; align-items: flex-start; cursor: pointer; transition: transform .15s, box-shadow .15s; }
        .av-case:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(24, 36, 51, .12); }
        .av-case:focus-visible { outline: 3px solid var(--c-text); outline-offset: 2px; }
        .av-num { font-size: 26px; font-weight: 800; line-height: 1; }

        .av-case--futur { justify-content: space-between; border: 1px dashed var(--c-bord); background: var(--c-surface-2); color: var(--c-muted); }
        .av-case--futur .av-num { opacity: .75; }

        .av-case--a-ouvrir { justify-content: space-between; border: 1px solid var(--c-bord); background: var(--c-surface); color: var(--c-text); }
        .av-case--a-ouvrir::before, .av-case--a-ouvrir::after { content: ""; position: absolute; background: color-mix(in srgb, var(--tblr-primary) 24%, var(--c-surface)); }
        .av-case--a-ouvrir::before { top: 0; bottom: 0; left: 50%; width: 12px; margin-left: -6px; }
        .av-case--a-ouvrir::after { left: 0; right: 0; top: 50%; height: 12px; margin-top: -6px; }
        .av-case--a-ouvrir > * { position: relative; z-index: 1; background: var(--c-surface); border-radius: 4px; padding: 0 4px; }
        .av-case--a-ouvrir .av-etiquette { font-size: 12px; font-weight: 700; color: color-mix(in srgb, var(--tblr-primary) 70%, var(--c-text)); padding: 2px 6px; }

        .av-case--jour { justify-content: space-between; border: 0; background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); box-shadow: 0 6px 18px rgba(24, 36, 51, .18); }
        .av-case--jour .av-haut { display: flex; width: 100%; justify-content: space-between; align-items: flex-start; }
        .av-case--jour .av-num { font-size: 30px; }
        .av-case--jour .av-etiquette { font-size: 13px; font-weight: 700; }
        .av-cadeau { animation: av-balance 2.8s ease-in-out infinite; }
        @keyframes av-balance { 0%, 100% { transform: rotate(0); } 10% { transform: rotate(-6deg); } 20% { transform: rotate(5deg); } 30% { transform: rotate(0); } }

        .av-case--ouvert { gap: 6px; border: 1px solid var(--c-bord); background: var(--c-surface); color: var(--c-text); }
        .av-case--ouvert.av-aujourdhui { box-shadow: 0 0 0 3px var(--tblr-primary); }
        .av-case--ouvert .av-haut { display: flex; width: 100%; justify-content: space-between; align-items: center; }
        .av-case--ouvert .av-num { font-size: 20px; color: var(--c-muted); }
        .av-cat { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--c-muted); }
        .av-case--ouvert .av-titre-case { font-size: 14px; font-weight: 600; line-height: 1.25; }

        /* Fenêtre d'une case */
        .av-modale .modal-content { border: 0; border-radius: 12px; overflow: hidden; }
        .av-modale-tete { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); }
        .av-modale-num { width: 52px; height: 52px; border-radius: 10px; background: var(--tblr-primary-fg, #fff); color: var(--tblr-primary); display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 800; flex: none; }
        .av-modale-fermer { width: 44px; height: 44px; border: 0; border-radius: 8px; background: color-mix(in srgb, var(--tblr-primary-fg, #fff) 18%, transparent); color: var(--tblr-primary-fg, #fff); display: flex; align-items: center; justify-content: center; }
        .av-modale-pied { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 22px; border-top: 1px solid var(--c-bord); background: var(--c-surface-2); font-size: 13px; color: var(--c-muted); }
        .av-kbd { font-family: inherit; font-size: 16px; font-weight: 700; padding: 8px 14px; border-radius: 8px; background: var(--c-surface-2); border: 1px solid var(--c-bord); border-bottom-width: 3px; color: var(--c-text); box-shadow: none; }

        .av-toast { position: fixed; left: 50%; bottom: 28px; transform: translateX(-50%); z-index: 1090; display: flex; align-items: center; gap: 10px;
                    padding: 12px 18px; border-radius: 10px; background: #182433; color: #fff; font-weight: 600; font-size: 14px; box-shadow: 0 10px 30px rgba(24, 36, 51, .3); }
        .av-toast[hidden] { display: none; }

        @media (prefers-reduced-motion: reduce) {
            .av-lampe b, .av-cadeau { animation: none; }
            .av-case { transition: none; }
        }
        html[data-noel="fixe"] .av-lampe b, html[data-noel="fixe"] .av-cadeau { animation: none; }
    </style>

    @php
        $flocon = '<path d="M12 2v20M3.3 7l17.4 10M3.3 17l17.4-10M9.5 3.5 12 6l2.5-2.5M9.5 20.5 12 18l2.5 2.5"/>';
        $couleursLampes = ['#d63939', '#f59f00', '#2fb344', '#4299e1', '#ae3ec9'];
    @endphp

    <div class="av">
        {{-- Retour à la page précédente du site ; sans page précédente (lien direct, nouvel onglet) : le tableau de bord. --}}
        <a href="{{ route('dashboard') }}" class="btn btn-primary av-retour" id="avRetour">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M5 12l6 6M5 12l6-6"/></svg>
            Retour
        </a>

        <section class="av-carte" aria-labelledby="avTitre">
            <header class="av-tete">
                <svg class="flocon" style="right: 30%; top: 10px; opacity: .22" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">{!! $flocon !!}</svg>
                <svg class="flocon" style="right: 44%; bottom: 8px; opacity: .16" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">{!! $flocon !!}</svg>
                <svg class="flocon" style="right: 18px; top: -14px; opacity: .14" width="96" height="96" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" aria-hidden="true">{!! $flocon !!}</svg>

                <div style="position: relative;">
                    <div class="av-surtitre">Décembre {{ $annee }}</div>
                    <h1 class="av-titre" id="avTitre">Le calendrier de l'avent du Floppy Bord</h1>
                    <p class="av-intro">Chaque jour jusqu'à Noël, une petite surprise se cache derrière une case. Installe-toi au chaud, et bonne découverte !</p>
                </div>
                <div class="av-prog">
                    <div class="av-prog-ligne"><span>Ta progression</span><span><span id="avNbOuvertes">{{ $nbOuvertes }}</span> / {{ $dernier }} {{ $dernier > 1 ? 'cases' : 'case' }}</span></div>
                    <div class="av-prog-barre" role="progressbar" aria-label="Cases ouvertes" aria-valuemin="0" aria-valuemax="24" aria-valuenow="{{ $nbOuvertes }}">
                        <i id="avBarre" style="width: {{ round($nbOuvertes * 100 / 24) }}%;"></i>
                    </div>
                </div>
            </header>

            <div class="av-lampes" aria-hidden="true">
                <div>
                    @for($i = 0; $i < 22; $i++)
                        <span class="av-lampe"><b style="background: {{ $couleursLampes[$i % 5] }}; box-shadow: 0 0 8px {{ $couleursLampes[$i % 5] }}; animation-delay: {{ number_format(($i * .37) - floor($i * .37 / 2.6) * 2.6, 2) }}s;"></b></span>
                    @endfor
                </div>
            </div>

            <div class="av-corps">
                <div class="av-legende">
                    @foreach($couleurs as $categorie => $couleur)
                        <span><i style="background: {{ $couleur }};"></i>{{ $categorie === 'Bilan' ? "Bilan de l'année" : $categorie }}</span>
                    @endforeach
                </div>

                <div class="av-grille" id="avGrille">
                    @foreach($cases as $c)
                        <button type="button" class="av-case av-case--{{ $c['etat'] }} {{ $c['estAujourdhui'] ? 'av-aujourdhui' : '' }}"
                                data-jour="{{ $c['jour'] }}" data-etat="{{ $c['etat'] }}"
                                aria-label="{{ $c['jour'] }} décembre{{ match($c['etat']) { 'futur' => ', verrouillée', 'ouvert' => ', déjà ouverte : ' . $c['titre'], default => ', à ouvrir' } }}">
                            @switch($c['etat'])
                                @case('futur')
                                    <span class="av-num">{{ $c['jour'] }}</span>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/><path d="M11 16a1 1 0 1 0 2 0a1 1 0 0 0-2 0"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/></svg>
                                    @break
                                @case('jour')
                                    <span class="av-haut">
                                        <span class="av-num">{{ $c['jour'] }}</span>
                                        <svg class="av-cadeau" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
                                    </span>
                                    <span class="av-etiquette">Aujourd'hui · ouvre-moi !</span>
                                    @break
                                @case('a-ouvrir')
                                    <span class="av-num">{{ $c['jour'] }}</span>
                                    <span class="av-etiquette">À ouvrir</span>
                                    @break
                                @default
                                    @include('avent._case-ouverte', ['jour' => $c['jour'], 'categorie' => $c['categorie'], 'titre' => $c['titre'], 'couleur' => $c['couleur']])
                            @endswitch
                        </button>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- Fenêtre d'une case : remplie à l'ouverture --}}
    <div class="modal fade av-modale" id="avModale" tabindex="-1" aria-labelledby="avModaleTitre" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" id="avModaleDialogue">
            <div class="modal-content">
                <div class="av-modale-tete">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <div class="av-modale-num" id="avModaleNum"></div>
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <span style="font-size: 13px; opacity: .9;" id="avModaleDate"></span>
                            <span style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;" id="avModaleCat"></span>
                        </div>
                    </div>
                    <button type="button" class="av-modale-fermer" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <div id="avModaleCorps"></div>
                <div class="av-modale-pied">
                    <span id="avModalePied">La prochaine case s'ouvre à minuit.</span>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <div class="av-toast" id="avToast" role="status" hidden></div>

    <template id="avModeleOuverte">@include('avent._case-ouverte', ['jour' => '__JOUR__', 'categorie' => '__CAT__', 'titre' => '__TITRE__', 'couleur' => '__COULEUR__'])</template>

    <script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const grille = document.getElementById('avGrille');
        const modaleEl = document.getElementById('avModale');
        const toast = document.getElementById('avToast');
        const modele = document.getElementById('avModeleOuverte').innerHTML;
        const aujourdhui = {{ \App\Support\Saison::aujourdhui()->day }};
        let nbOuvertes = {{ $nbOuvertes }};
        let minuteur;

        document.getElementById('avRetour').addEventListener('click', (e) => {
            let depuisLeSite = false;
            try { depuisLeSite = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch (err) {}
            if (depuisLeSite && history.length > 1) { e.preventDefault(); history.back(); }
        });

        const echapper = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function montrerToast(texte) {
            toast.textContent = texte;
            toast.hidden = false;
            clearTimeout(minuteur);
            minuteur = setTimeout(() => { toast.hidden = true; }, 2600);
        }

        function marquerOuverte(bouton, data) {
            if (bouton.dataset.etat !== 'ouvert') {
                nbOuvertes++;
                document.getElementById('avNbOuvertes').textContent = nbOuvertes;
                document.getElementById('avBarre').style.width = Math.round(nbOuvertes * 100 / 24) + '%';
            }
            bouton.dataset.etat = 'ouvert';
            bouton.className = 'av-case av-case--ouvert' + (data.jour === aujourdhui ? ' av-aujourdhui' : '');
            bouton.setAttribute('aria-label', data.jour + ' décembre, déjà ouverte : ' + data.titre);
            bouton.innerHTML = modele.replaceAll('__JOUR__', data.jour).replaceAll('__CAT__', echapper(data.categorie))
                .replaceAll('__TITRE__', echapper(data.titre)).replaceAll('__COULEUR__', data.couleur);

            // Case du jour ouverte : la pastille du bouton « Avent » du menu s'éteint.
            if (data.jour === aujourdhui) document.querySelectorAll('[data-avent-attente]').forEach((el) => el.removeAttribute('data-avent-attente'));
        }

        grille.addEventListener('click', async (e) => {
            const bouton = e.target.closest('.av-case');
            if (!bouton) return;
            const jour = Number(bouton.dataset.jour);

            if (bouton.dataset.etat === 'futur') {
                montrerToast('Patience ! Cette case s’ouvre le ' + jour + ' décembre.');
                return;
            }

            try {
                const r = await fetch('/avent/' + jour + '/ouvrir', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await r.json();
                if (!r.ok) { montrerToast(data.message || 'Cette case ne peut pas encore être ouverte.'); return; }

                document.getElementById('avModaleNum').textContent = data.jour;
                document.getElementById('avModaleDate').textContent = data.jour + ' décembre {{ $annee }}';
                document.getElementById('avModaleCat').textContent = data.categorie === 'Bilan' ? "Bilan de l'année" : data.categorie;
                document.getElementById('avModaleCorps').innerHTML = data.html;
                document.getElementById('avModalePied').textContent = aujourdhui >= 24 ? 'Joyeuses fêtes de fin d’année !' : 'La prochaine case s’ouvre à minuit.';
                document.getElementById('avModaleDialogue').classList.toggle('modal-xl', data.categorie === 'Bilan');
                bootstrap.Modal.getOrCreateInstance(modaleEl).show();
                marquerOuverte(bouton, data);
            } catch (err) {
                montrerToast('Impossible d’ouvrir la case, réessaie.');
            }
        });
    })();
    </script>
</x-app-layout>
