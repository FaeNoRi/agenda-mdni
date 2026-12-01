{{--
    Guirlande de Noël sous la barre de navigation, en pixel art : festons de branches de sapin touffues accrochés par des nœuds
    rouges, boules placées de façon irrégulière et petites LED colorées qui scintillent.
    Habillages « complet » (LED animées) et « fixe » (LED immobiles) ; rien pour « discret » et « off ».

    Tout est dessiné dans un seul <canvas> à la largeur de la page (réglages choisis sur la planche d'essais, variante A) :
    le tirage est fixe (même graine), donc la guirlande est identique à chaque chargement pour une même largeur d'écran.
    Animation (boules qui se balancent, LED qui scintillent) à ~25 images/s, en pause si l'onglet est caché ou si le système demande moins d'animations.
--}}
@php
    $guirlande = [
        'pixel' => 3,        // taille d'un pixel (px)
        'epaisseur' => 10,   // épaisseur de la branche (px)
        'creux' => 18,       // profondeur de chaque feston (px)
        'festons' => 10,     // nombre de festons sur grand écran (moitié sous 640 px)
        'leds' => 6,         // LED par feston
        'eclat' => 5,        // halo des LED (1 à 10)
        'graine' => 402,     // tirage retenu
    ];
@endphp
<style>
    .noel-guirlande { position: relative; z-index: 20; display: none; height: 0; pointer-events: none; }
    html[data-noel="complet"] .noel-guirlande, html[data-noel="fixe"] .noel-guirlande { display: block; }
    /* La toile commence 20 px au-dessus du bas de la barre : la branche et les nœuds chevauchent son bord. */
    .noel-guirlande canvas { position: absolute; left: 0; top: -20px; width: 100%; height: 96px; }
    /* Les boules pendent sous la barre : l'en-tête de page descend pour ne pas être caché. */
    html[data-noel="complet"] .noel-guirlande + header, html[data-noel="fixe"] .noel-guirlande + header { padding-top: 46px; }
</style>
<div class="noel-guirlande" aria-hidden="true">
    <canvas id="noelGuirlande" data-reglages='@json($guirlande)'></canvas>
{{-- Le script reste dans le bloc : l'en-tête doit suivre directement .noel-guirlande (sélecteur « + header »). --}}
<script>
(function () {
    const toile = document.getElementById('noelGuirlande');
    if (!toile) return;
    const html = document.documentElement;
    const R = JSON.parse(toile.dataset.reglages);
    const VERTS = ['#8ce99a', '#51cf66', '#2f9e44', '#237a35', '#165c26'];
    const BOULES = ['#e03131', '#fab005', '#e64980', '#1c7ed6', '#ae3ec9'];   // pas de blanc : invisible sur le thème clair
    const LEDS = ['#ff8787', '#ffd43b', '#74c0fc', '#f783ac', '#ffa94d', '#fff3bf'];
    const BORD = 20, HAUT = 96;   // BORD : position du bas de la barre dans la toile
    const moinsAnimer = window.matchMedia('(prefers-reduced-motion: reduce)');
    let base = null, leds = [], pendules = [], echelle = 1, boucle = null, precedent = 0;

    function hasard(graine) {
        let s = graine >>> 0;
        return () => { s = s + 0x6D2B79F5 | 0; let t = Math.imul(s ^ s >>> 15, 1 | s); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; };
    }
    function ombre(hex) {
        const n = parseInt(hex.slice(1), 16), f = .72;
        return `rgb(${(n >> 16 & 255) * f | 0},${(n >> 8 & 255) * f | 0},${(n & 255) * f | 0})`;
    }
    function rgba(hex, a) {
        const n = parseInt(hex.slice(1), 16);
        return `rgba(${n >> 16 & 255},${n >> 8 & 255},${n & 255},${Math.max(0, Math.min(1, a)).toFixed(3)})`;
    }

    /** Dessine la partie fixe (branches, boules, nœuds) en basse résolution, et tire la place des LED. */
    function preparer() {
        const W = toile.clientWidth;
        if (!W) { base = null; return; }
        const H = hasard(R.graine * 31 + 65);
        const p = R.pixel;
        const n = W < 640 ? Math.max(3, Math.round(R.festons / 2)) : R.festons;
        const largeur = W / n;
        const y = x => { const t = ((x % largeur) + largeur) % largeur / largeur; return BORD + R.creux * 4 * t * (1 - t); };

        // Touffes de branches le long de la corde.
        const touffes = [];
        for (let x = -8; x < W + 8; x += p * (1.5 + H() * 1.6)) {
            touffes.push({ x, y: y(x) + (H() - .5) * R.epaisseur * .18, r: R.epaisseur / 2 * (.8 + H() * .45) });
            H();   // tirage inutilisé, gardé pour reproduire exactement le tirage n° 402 de la planche d'essais
        }
        // Boules : 2 à 4 par feston, à des places, longueurs de fil, tailles et couleurs différentes.
        const boules = [];
        for (let i = 0; i < n; i++) {
            const nb = [2, 3, 2, 3, 4, 2, 3, 3][Math.floor(H() * 8)];   // 2 à 4 boules par feston, partout
            const places = [];
            for (let k = 0; k < nb; k++) {
                let t, essais = 0;
                do { t = .14 + H() * .72; essais++; } while (places.some(q => Math.abs(q - t) < .2) && essais < 12);
                places.push(t);
                const x = (i + t) * largeur;
                const boule = { x, y: y(x) + R.epaisseur * .3, fil: 2 + H() * 16, rayon: 5 + H() * 4, couleur: BOULES[Math.floor(H() * BOULES.length)] };
                // Jamais deux boules l'une sur l'autre (même en se balançant) : celle qui tomberait trop près est retirée.
                if (!boules.some(b => Math.abs(b.x - x) < 30)) boules.push(boule);
            }
        }
        leds = [];
        for (let i = 0; i < n; i++) {
            for (let k = 0; k < R.leds; k++) {
                const x = (i + (k + .2 + H() * .6) / R.leds) * largeur;
                leds.push({ x: Math.floor(x / p) * p + p / 2, y: Math.floor((y(x) + (H() - .5) * R.epaisseur * .5) / p) * p + p / 2,
                            c: LEDS[Math.floor(H() * LEDS.length)], phase: H() * 6.28, vitesse: .8 + H() * 1.6 });
            }
        }

        // Grille de pixels des branches, ombrées par le haut, avec quelques aiguilles qui dépassent.
        const cellules = new Map();
        const poser = (gx, gy, c, ecraser = true) => { const k = gx + ',' + gy; if (ecraser || !cellules.has(k)) cellules.set(k, c); };
        for (const t of touffes) {
            const cx = t.x / p, cy = t.y / p, rc = t.r / p;
            for (let gx = Math.floor(cx - rc - 1); gx <= Math.ceil(cx + rc + 1); gx++) {
                for (let gy = Math.floor(cy - rc - 1); gy <= Math.ceil(cy + rc + 1); gy++) {
                    const dx = gx + .5 - cx, dy = gy + .5 - cy;
                    if (Math.hypot(dx, dy) > rc + (H() - .5) * .9) continue;
                    const v = dy / rc * .6 + dx / rc * .15 + (H() - .5) * .75;
                    poser(gx, gy, VERTS[Math.max(0, Math.min(4, Math.round((v + 1) / 2 * 4)))]);
                }
            }
            for (let k = 0, nb = 1 + Math.floor(H() * 3); k < nb; k++) {
                const a = H() * 6.28, l = rc + .8 + H() * 1.4;
                for (let s = rc * .7; s <= l; s += .7) poser(Math.floor(cx + Math.cos(a) * s), Math.floor(cy + Math.sin(a) * s), VERTS[3], false);
            }
        }

        const dessin = document.createElement('canvas');
        dessin.width = Math.ceil(W); dessin.height = HAUT;
        const ctx = dessin.getContext('2d');
        // Chaque boule (fil, attache, boule) est un petit dessin à part, qui se balance autour du haut de son fil.
        // Les boules sont dessinées sous la branche : leur fil part de l'intérieur de la guirlande.
        pendules = boules.map((b, i) => {
            const bx = Math.round(b.x / p), haut = Math.round(b.y / p), fil = Math.round(b.fil / p), rc = Math.max(2, Math.round(b.rayon / p));
            const sprite = document.createElement('canvas');
            sprite.width = (2 * rc + 1) * p; sprite.height = (fil + 2 * rc + 2) * p;
            const s = sprite.getContext('2d');
            s.fillStyle = '#adb5bd'; s.fillRect(rc * p, 0, p, fil * p);
            s.fillStyle = '#c9a227'; s.fillRect((rc - 1) * p, fil * p, 3 * p, p);
            const cy = fil + 1 + rc;
            for (let gx = -rc; gx <= rc; gx++) for (let gy = -rc; gy <= rc; gy++) {
                if (Math.hypot(gx, gy) > rc + .3) continue;
                s.fillStyle = gx + gy > rc * .7 ? ombre(b.couleur) : b.couleur;
                s.fillRect((rc + gx) * p, (cy + gy) * p, p, p);
            }
            s.fillStyle = 'rgba(255,255,255,.85)';
            s.fillRect((rc - Math.ceil(rc / 2)) * p, (cy - Math.ceil(rc / 2)) * p, p, p);
            // Amplitude, rythme et départ différents d'une boule à l'autre (les plus longues balancent plus lentement).
            return { sprite, x: bx * p + p / 2, y: haut * p, ox: rc * p + p / 2,
                     amplitude: (6 + (i * 7) % 5) * Math.PI / 180, periode: 2.4 + fil * p / 40 + (i % 3) * .3, phase: i * 2.1 };
        });
        for (const [k, c] of cellules) { const [gx, gy] = k.split(',').map(Number); ctx.fillStyle = c; ctx.fillRect(gx * p, gy * p, p, p); }
        // Nœuds rouges aux points d'attache.
        const motif = ['.RR...RR.', 'RRRR.RRRR', 'RDRRKRRDR', '.RR.K.RR.', '...R.R...', '..R...R..', '.D.....D.'];
        for (let k = 0; k <= n; k++) {
            const x = k * largeur, gauche = Math.round(x / p) - 4, haut = Math.round((y(x) - 2) / p) - 3;
            motif.forEach((ligne, j) => [...ligne].forEach((c, i) => {
                if (c === '.') return;
                ctx.fillStyle = c === 'K' ? '#a61e1e' : c === 'D' ? '#c92a2a' : '#f03e3e';
                ctx.fillRect((gauche + i) * p, (haut + j) * p, p, p);
            }));
        }

        // Agrandissement net (sans lissage) à la résolution de l'écran.
        echelle = window.devicePixelRatio || 1;
        toile.width = Math.round(W * echelle); toile.height = Math.round(HAUT * echelle);
        base = document.createElement('canvas');
        base.width = toile.width; base.height = toile.height;
        const b = base.getContext('2d');
        b.imageSmoothingEnabled = false;
        b.drawImage(dessin, 0, 0, dessin.width * echelle, dessin.height * echelle);
    }

    const anime = () => html.getAttribute('data-noel') === 'complet' && !moinsAnimer.matches && !document.hidden;

    function image(temps) {
        if (!base) return;
        const ctx = toile.getContext('2d');
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, toile.width, toile.height);
        const eclat = R.eclat / 10, bouge = anime(), p = R.pixel, s = temps / 1000;
        ctx.imageSmoothingEnabled = false;
        for (const b of pendules) {
            ctx.setTransform(echelle, 0, 0, echelle, 0, 0);
            ctx.translate(b.x, b.y);
            if (bouge) ctx.rotate(b.amplitude * Math.sin(s * 2 * Math.PI / b.periode + b.phase));
            ctx.drawImage(b.sprite, -b.ox, 0);
        }
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.drawImage(base, 0, 0);
        ctx.setTransform(echelle, 0, 0, echelle, 0, 0);
        for (const l of leds) {
            // Scintillement marqué : la LED passe de presque éteinte à pleine lumière, avec un éclat blanc au plus fort.
            const k = bouge ? Math.pow(.5 + .5 * Math.sin(s * l.vitesse * 2 + l.phase), 1.6) : .8;
            const rayon = 6 + 10 * eclat;
            const halo = ctx.createRadialGradient(l.x, l.y, 0, l.x, l.y, rayon);
            halo.addColorStop(0, rgba(l.c, Math.min(1, 1.3 * eclat * k))); halo.addColorStop(1, rgba(l.c, 0));
            ctx.fillStyle = halo; ctx.fillRect(l.x - rayon, l.y - rayon, rayon * 2, rayon * 2);
            ctx.fillStyle = rgba(l.c, .3 + .7 * k);
            ctx.fillRect(l.x - p / 2, l.y - p / 2, p, p);
            if (k > .6) { ctx.fillStyle = `rgba(255,255,255,${((k - .6) * 2).toFixed(3)})`; ctx.fillRect(l.x - p / 2, l.y - p / 2, p, p); }
        }
    }

    function tourner(t) {
        boucle = requestAnimationFrame(tourner);
        if (t - precedent < 40) return;   // ~25 images par seconde (boules qui se balancent)
        precedent = t;
        image(t);
    }

    function maj() {
        const visible = ['complet', 'fixe'].includes(html.getAttribute('data-noel'));
        if (visible && !base) preparer();
        if (anime() && base) { if (!boucle) boucle = requestAnimationFrame(tourner); return; }
        if (boucle) cancelAnimationFrame(boucle);
        boucle = null;
        image(performance.now());
    }

    let attente;
    window.addEventListener('resize', () => { clearTimeout(attente); attente = setTimeout(() => { base = null; maj(); }, 150); });
    document.addEventListener('visibilitychange', maj);
    moinsAnimer.addEventListener?.('change', maj);
    new MutationObserver(maj).observe(html, { attributes: true, attributeFilter: ['data-noel'] });
    maj();
})();
</script>
</div>
