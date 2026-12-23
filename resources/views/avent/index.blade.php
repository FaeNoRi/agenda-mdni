{{--
    Calendrier de l'avent (décembre). Les cases s'ouvrent du 1er au 24 ; le contenu arrive à l'ouverture
    (POST /avent/{jour}/ouvrir), jamais avant son jour. Variables : $cases, $nbOuvertes, $dernier, $annee.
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

        /* Guirlande lumineuse en pixel art (même style que la guirlande de la barre) : dessinée dans un <canvas>. */
        .av-lampes { position: relative; height: 40px; margin-top: -1px; }
        .av-lampes canvas { position: absolute; inset: 0; width: 100%; height: 100%; }

        .av-corps { padding: 14px 28px 28px; display: flex; flex-direction: column; gap: 16px; }
        .av-pastille { width: 9px; height: 9px; border-radius: 50%; display: inline-block; flex: none; }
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
            .av-cadeau { animation: none; }
            .av-case { transition: none; }
        }
        html[data-noel="fixe"] .av-cadeau { animation: none; }
    </style>

    @php
        $flocon = '<path d="M12 2v20M3.3 7l17.4 10M3.3 17l17.4-10M9.5 3.5 12 6l2.5-2.5M9.5 20.5 12 18l2.5 2.5"/>';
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

            <div class="av-lampes" aria-hidden="true"><canvas id="avLampes"></canvas></div>

            <div class="av-corps">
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
    // Guirlande lumineuse en pixel art sous le bandeau : un fil vert qui ondule et des ampoules colorées (~ 48 px d'écart
    // quelle que soit la largeur). Les ampoules scintillent (~15 images/s) sauf en habillage « sans les animations »,
    // si le système demande moins d'animations ou si l'onglet est caché.
    (function () {
        const toile = document.getElementById('avLampes');
        if (!toile) return;
        const P = 4, HAUT = 40, ECART = 52, CREUX = 10;
        const COULEURS = ['#ff6b6b', '#ffd43b', '#69db7c', '#74c0fc', '#f783ac', '#ffa94d'];
        const moinsAnimer = window.matchMedia('(prefers-reduced-motion: reduce)');
        let fil = null, ampoules = [], echelle = 1, boucle = null, precedent = 0;

        const rgb = hex => { const n = parseInt(hex.slice(1), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255]; };
        const melange = (hex, cible, f) => { const c = rgb(hex); return `rgb(${c.map(v => Math.round(v + (cible - v) * f)).join(',')})`; };
        const rgba = (hex, a) => `rgba(${rgb(hex).join(',')},${a.toFixed(3)})`;

        function preparer() {
            const W = toile.clientWidth;
            if (!W) return;
            const n = Math.max(3, Math.round(W / ECART)), pas = W / n;
            const y = x => { const t = ((x % pas) + pas) % pas / pas; return CREUX * 4 * t * (1 - t); };   // attaches collées au bandeau, ampoules au creux de chaque feston

            // Fil : une cellule par colonne, avec les marches comblées pour qu'il reste continu.
            const dessin = document.createElement('canvas');
            dessin.width = Math.ceil(W); dessin.height = HAUT;
            const ctx = dessin.getContext('2d');
            let avant = null;
            for (let gx = 0; gx * P < W; gx++) {
                const gy = Math.round(y(gx * P + P / 2) / P);
                const de = avant === null ? gy : Math.min(gy, avant), a = avant === null ? gy : Math.max(gy, avant);
                ctx.fillStyle = '#1b5e2b';
                ctx.fillRect(gx * P, de * P, P, (a - de + 1) * P);
                avant = gy;
            }
            fil = dessin;
            ampoules = Array.from({ length: n }, (_, i) => {
                const x = Math.round((i + .5) * pas / P) * P;
                return { gx: x / P - 1, gy: Math.round(y(x) / P), c: COULEURS[i % COULEURS.length], phase: i * 1.7, vitesse: 1 + (i * 37 % 10) / 10 };
            });
            echelle = window.devicePixelRatio || 1;
            toile.width = Math.round(W * echelle); toile.height = Math.round(HAUT * echelle);
        }

        const anime = () => document.documentElement.getAttribute('data-noel') !== 'fixe' && !moinsAnimer.matches && !document.hidden;

        function image(temps) {
            if (!fil) return;
            const ctx = toile.getContext('2d');
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, toile.width, toile.height);
            ctx.imageSmoothingEnabled = false;
            ctx.drawImage(fil, 0, 0, fil.width * echelle, fil.height * echelle);
            ctx.setTransform(echelle, 0, 0, echelle, 0, 0);
            const bouge = anime();
            for (const a of ampoules) {
                const k = bouge ? .5 + .5 * Math.sin(temps / 1000 * a.vitesse * 1.6 + a.phase) : .85;
                const cx = (a.gx + 1.5) * P, cy = (a.gy + 3) * P;
                const halo = ctx.createRadialGradient(cx, cy, 0, cx, cy, 14);
                halo.addColorStop(0, rgba(a.c, .5 * k)); halo.addColorStop(1, rgba(a.c, 0));
                ctx.fillStyle = halo; ctx.fillRect(cx - 14, cy - 14, 28, 28);
                // Douille grise, puis le verre : reflet en haut à gauche, ombre à droite.
                const cellules = [['SSS', '#5c636a'], ['LBB'], ['BBD'], ['BBD'], ['.D.']];
                cellules.forEach(([ligne], j) => [...ligne].forEach((c, i) => {
                    if (c === '.') return;
                    ctx.globalAlpha = c === 'S' ? 1 : .6 + .4 * k;
                    ctx.fillStyle = c === 'S' ? (i === 2 ? '#495057' : '#868e96') : c === 'L' ? melange(a.c, 255, .5) : c === 'D' ? melange(a.c, 0, .28) : a.c;
                    ctx.fillRect((a.gx + i) * P, (a.gy + j) * P, P, P);
                }));
                ctx.globalAlpha = 1;
            }
        }

        function tourner(t) {
            boucle = requestAnimationFrame(tourner);
            if (t - precedent < 66) return;
            precedent = t;
            image(t);
        }
        function maj() {
            if (!fil) preparer();
            if (anime() && fil) { if (!boucle) boucle = requestAnimationFrame(tourner); return; }
            if (boucle) cancelAnimationFrame(boucle);
            boucle = null;
            image(performance.now());
        }

        let attente;
        window.addEventListener('resize', () => { clearTimeout(attente); attente = setTimeout(() => { fil = null; maj(); }, 150); });
        document.addEventListener('visibilitychange', maj);
        moinsAnimer.addEventListener?.('change', maj);
        new MutationObserver(maj).observe(document.documentElement, { attributes: true, attributeFilter: ['data-noel'] });
        maj();
    })();
    </script>

    <script>
    (function () {
        const csrf =document.querySelector('meta[name="csrf-token"]')?.content || '';
        const grille = document.getElementById('avGrille');
        const modaleEl = document.getElementById('avModale');
        const toast = document.getElementById('avToast');
        const modele = document.getElementById('avModeleOuverte').innerHTML;
        const aujourdhui = {{ \App\Support\Saison::jourAvent() }}; // 0 en janvier
        const apercu = @json($apercu); // aperçu privé de la case 24 : rien n'est enregistré ni marqué comme ouvert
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
                const r = await fetch('/avent/' + jour + '/ouvrir' + (apercu && jour === 24 ? '?apercu=1' : ''), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await r.json();
                if (!r.ok) { montrerToast(data.message || 'Cette case ne peut pas encore être ouverte.'); return; }

                document.getElementById('avModaleNum').textContent = data.jour;
                document.getElementById('avModaleDate').textContent = data.jour + ' décembre {{ $annee }}';
                document.getElementById('avModaleCat').textContent = data.categorie === 'Bilan' ? "Bilan de l'année" : data.categorie;
                document.getElementById('avModaleCorps').innerHTML = data.html;
                document.getElementById('avModalePied').textContent = jour === 24 || {{ $dernier }} >= 24 ? 'Joyeuses fêtes de fin d’année !' : 'La prochaine case s’ouvre à minuit.';
                document.getElementById('avModaleDialogue').classList.toggle('modal-xl', data.categorie === 'Bilan');
                bootstrap.Modal.getOrCreateInstance(modaleEl).show();
                if (!(apercu && jour === 24)) marquerOuverte(bouton, data);
            } catch (err) {
                montrerToast('Impossible d’ouvrir la case, réessaie.');
            }
        });

        if (apercu) window.addEventListener('load', () => grille.querySelector('[data-jour="24"]').click());
    })();
    </script>
</x-app-layout>
