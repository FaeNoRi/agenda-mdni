{{--
    Bas de page de Noël : sol enneigé en marches de pixels et sapin en pixel art (habillages « complet » et « fixe »),
    et neige qui tombe (habillage « complet » seulement) : un seul <canvas>, ~60 pixels, 30 images/s,
    en pause quand l'onglet est caché ou si le système demande moins d'animations. Ne bloque aucun clic.
--}}
@php
    /*
     * Sapin et cadeaux en pixel art, sur une grille de 43 × 34 cellules (une cellule = un <rect>).
     * Le sapin est construit étage par étage (du bas vers le haut, chaque étage recouvre le haut du suivant) :
     * ombré à droite, éclairci à gauche, pointes enneigées, guirlande dorée en biais, boules à reflet et petites lumières.
     */
    $L = 43; $H = 34; $cx = 21;
    $grille = array_fill(0, $H, array_fill(0, $L, '.'));
    $poser = function (int $x, int $y, string $c) use (&$grille, $L, $H) { if ($x >= 0 && $x < $L && $y >= 0 && $y < $H) $grille[$y][$x] = $c; };
    $bruit = fn (int $x, int $y) => abs(($x * 73856093) ^ ($y * 19349663)) % 101;

    // Étages : [ligne du haut, nombre de lignes, demi-largeur en haut, demi-largeur en bas]
    $etages = [[21, 8, 7, 13], [15, 8, 5, 11], [10, 7, 3, 8], [6, 6, 1, 5]];
    // Boules (2 × 2) par étage : [décalage depuis le centre, ligne dans l'étage, couleur]
    $boulesSapin = [[[-9, 4, 'R'], [-2, 5, 'B'], [6, 3, 'Y'], [10, 6, 'R']], [[-6, 3, 'Y'], [2, 4, 'R'], [7, 5, 'B']], [[-4, 2, 'B'], [3, 3, 'R']], [[1, 2, 'Y']]];
    foreach ($etages as $k => [$haut, $nb, $w0, $w1]) {
        for ($d = 0; $d < $nb; $d++) {
            $y = $haut + $d;
            $demi = (int) round($w0 + ($w1 - $w0) * $d / ($nb - 1));
            for ($x = $cx - $demi; $x <= $cx + $demi; $x++) {
                $rel = ($x - $cx) / max(1, $demi);
                if ($d === $nb - 1) {
                    // Bord du bas en dents de scie, pointes enneigées une fois sur deux.
                    if (($x + $k) % 2 !== 0) continue;
                    $poser($x, $y, ($x + $k * 3) % 4 === 0 ? 'W' : 'g');
                    continue;
                }
                $n = $bruit($x, $y);
                $c = match (true) {
                    $x === $cx + $demi => 'd',
                    $rel > .45 => 'g',
                    $rel < -.5 && $n % 3 === 0 => 'l',
                    $d === 0 && abs($x - $cx) <= 1 => 'l',
                    $n % 7 === 0 => 'l',
                    $n % 11 === 0 => 'g',
                    default => 'G',
                };
                $poser($x, $y, $c);
                if ($d === $nb - 2 && ($x + $k * 3) % 4 === 0 && $rel < .7) $poser($x, $y, 'W');
            }
        }
        // Guirlande de perles dorées, en biais de gauche à droite.
        if ($k < 3) {
            for ($x = $cx - $w1 + 2; $x <= $cx + $w1 - 2; $x += 2) {
                $y = (int) round($haut + 1.5 + ($x - ($cx - $w1)) * ($nb - 3) / (2 * $w1));
                if ($grille[$y][$x] !== '.' && $grille[$y][$x] !== 'W') $poser($x, $y, 'o');
            }
        }
        foreach ($boulesSapin[$k] as [$dx, $dy, $c]) {
            $x = $cx + $dx; $y = $haut + $dy;
            $poser($x, $y, strtolower($c) . '1'); $poser($x + 1, $y, $c); $poser($x, $y + 1, $c); $poser($x + 1, $y + 1, strtolower($c) . '2');
        }
        // Petites lumières qui scintillent.
        for ($d = 1; $d < $nb - 1; $d++) {
            for ($x = $cx - $w1; $x <= $cx + $w1; $x++) {
                if (($grille[$haut + $d][$x] ?? '.') === 'G' && $bruit($x * 3, $haut + $d) % 13 === 0) $poser($x, $haut + $d, 'L' . ($x % 3));
            }
        }
    }
    // Étoile au sommet (reflet blanc au centre).
    foreach (['...Y...', '..YWY..', 'YYYYYYO', '.YYYYO.', '..YYO..', '.YY.YO.', '.Y...O.'] as $j => $ligne) {
        foreach (str_split($ligne) as $i => $c) if ($c !== '.') $poser($cx - 3 + $i, $j, $c === 'W' ? 'E' : $c);
    }
    // Tronc ombré.
    for ($y = 29; $y <= 32; $y++) for ($x = $cx - 2; $x <= $cx + 2; $x++) $poser($x, $y, $x >= $cx + 1 ? 't' : ($x === $cx - 2 ? 'u' : 'T'));

    // Cadeaux : [gauche, haut, largeur, hauteur, papier, papier ombré, ruban, ruban ombré]
    $cadeaux = [[1, 25, 10, 8, 'C', 'c', 'Y', 'O'], [31, 26, 7, 7, 'B', 'b', 'W', 'w'], [38, 29, 5, 4, 'Y', 'O', 'C', 'c'], [10, 29, 6, 4, 'V', 'v', 'C', 'c']];
    foreach ($cadeaux as [$gx, $gy, $lg, $ht, $p, $po, $r, $ro]) {
        $milieu = $gx + intdiv($lg, 2);
        for ($y = $gy; $y < $gy + $ht; $y++) {
            for ($x = $gx; $x < $gx + $lg; $x++) {
                $couvercle = $y <= $gy + 1;
                $ruban = in_array($x, [$milieu - 1, $milieu], true) || $y === $gy + 1;
                $ombre = $x === $gx + $lg - 1 || ($y === $gy + 2 && !$ruban);
                $poser($x, $y, $ruban ? ($ombre ? $ro : $r) : ($ombre ? $po : ($couvercle && $y === $gy ? $p . '+' : $p)));
            }
        }
        // Nœud sur le dessus.
        foreach (['XX..XX', 'X.XX.X', '.XXXX.'] as $j => $ligne) {
            foreach (str_split($ligne) as $i => $c) if ($c === 'X') $poser($milieu - 3 + $i, $gy - 3 + $j, $i >= 4 ? $ro : $r);
        }
    }

    $palette = [
        'G' => '#2f9e44', 'l' => '#51cf66', 'g' => '#237a35', 'd' => '#165c26', 'W' => '#ffffff', 'w' => '#ced4da',
        'Y' => '#fab005', 'O' => '#e67700', 'E' => '#fff9db', 'o' => '#ffd43b',
        'R' => '#e03131', 'r1' => '#ff8787', 'r2' => '#a61e1e', 'B' => '#1c7ed6', 'b1' => '#74c0fc', 'b2' => '#1864ab', 'y1' => '#ffe066', 'y2' => '#e67700',
        'T' => '#8b5a2b', 't' => '#5c3a1a', 'u' => '#a9743f',
        'C' => '#e03131', 'C+' => '#ff6b6b', 'c' => '#b02525', 'b' => '#1864ab', 'B+' => '#4dabf7', 'Y+' => '#ffe066', 'V' => '#2b8a3e', 'V+' => '#40c057', 'v' => '#1e6b30',
        'L0' => '#fff3bf', 'L1' => '#ffd43b', 'L2' => '#ffa8a8',
    ];
    $bosses = [8, 16, 8, 0, 8, 16, 24, 16, 8, 8];
    $brille = fn (string $c) => in_array($c, ['L0', 'L1', 'L2', 'E'], true);
@endphp
<style>
    .noel-bas { position: relative; display: none; height: 190px; margin-top: -16px; overflow: hidden; pointer-events: none; }
    html[data-noel="complet"] .noel-bas, html[data-noel="fixe"] .noel-bas { display: block; }
    .noel-sol { position: absolute; left: 0; right: 0; bottom: 0; height: 46px; background: var(--c-surface, #fff); border-top: 1px solid var(--c-bord, #e6e7e9); }
    .noel-bosses { position: absolute; left: 0; right: 0; bottom: 46px; display: flex; align-items: flex-end; }
    .noel-bosses i { flex: 1; background: var(--c-surface, #fff); }
    .noel-sapin { position: absolute; right: 8%; bottom: 30px; width: 194px; height: 153px; }
    .noel-message { position: absolute; left: 0; right: 0; bottom: 13px; text-align: center; font-size: 13px; color: var(--c-muted, #6c7a91); }
    html[data-noel="complet"] .noel-sapin .brille { animation: noel-scintille 1.6s ease-in-out infinite; }
    @keyframes noel-scintille { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
    @media (prefers-reduced-motion: reduce) { .noel-sapin .brille { animation: none !important; } }
    @media (max-width: 640px) { .noel-sapin { right: 50%; margin-right: -97px; bottom: 40px; transform: scale(.8); transform-origin: bottom center; } .noel-message { bottom: 8px; } }
    /* Variante « fixe » (Floppy Là, écran sans défilement) : bandeau bas collé au bas de l'écran, sous le contenu,
       et grand sapin posé sur la neige, en arrière-plan de la colonne de droite (les cartes laissent voir à travers). */
    .noel-bas.noel-bas--fixe { position: fixed; left: 0; right: 0; bottom: 0; height: 84px; margin-top: 0; z-index: 0; overflow: visible; }
    /* Fond de page blanc sur le Floppy Là : neige légèrement bleutée pour rester visible. */
    .noel-bas--fixe .noel-sol { height: 26px; background: #edf2f8; border-top-color: #dbe4ee; }
    .noel-bas--fixe .noel-bosses i { background: #edf2f8; }
    .noel-bas--fixe .noel-bosses { bottom: 26px; }
    /* Près du bord droit, juste à gauche du bouton « Se connecter » (qui le cacherait sinon). */
    .noel-bas--fixe .noel-sapin { right: 200px; left: auto; bottom: 14px; margin-right: 0; height: min(26vh, 200px); width: calc(min(26vh, 200px) * 194 / 153); transform: none; }
    @media (max-width: 767px) { .noel-bas--fixe .noel-sapin { right: auto; left: 12px; height: 17vh; width: calc(17vh * 194 / 153); } }
    .noel-bas--fixe .noel-message { bottom: 5px; font-size: 12px; }
    #noelNeige { position: fixed; inset: 0; z-index: 1020; pointer-events: none; display: none; image-rendering: pixelated; }
</style>

<div class="noel-bas{{ !empty($fixe) ? ' noel-bas--fixe' : '' }}">
    <div class="noel-bosses" aria-hidden="true">
        @for($i = 0; $i < 40; $i++)<i style="height: {{ $bosses[$i % 10] }}px;"></i>@endfor
    </div>
    <div class="noel-sol" aria-hidden="true"></div>
    <svg class="noel-sapin" viewBox="0 0 {{ $L }} {{ $H }}" shape-rendering="crispEdges" role="img" aria-label="Sapin de Noël et cadeaux en pixels">
        @foreach($grille as $y => $ligne)
            @foreach($ligne as $x => $c)
                @if($c !== '.')<rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" style="fill: {{ $palette[$c] }};{{ $brille($c) ? ' animation-delay: ' . (($x * 7 + $y * 3) % 16) / 10 . 's;' : '' }}"@if($brille($c)) class="brille"@endif/>@endif
            @endforeach
        @endforeach
    </svg>
    <div class="noel-message">Joyeuses fêtes de fin d'année · MDNI Calaisis</div>
</div>

<canvas id="noelNeige" aria-hidden="true"></canvas>
<script>
(function () {
    const html = document.documentElement;
    const toile = document.getElementById('noelNeige');
    const ctx = toile.getContext('2d');
    const moinsAnimer = window.matchMedia('(prefers-reduced-motion: reduce)');
    const TAILLES = [3, 4, 4, 6];
    let flocons = [];
    let boucle = null;
    let precedent = 0;

    const actif = () => html.getAttribute('data-noel') === 'complet' && !moinsAnimer.matches && !document.hidden;

    function flocon(partout) {
        return {
            x: Math.random() * toile.width,
            y: partout ? Math.random() * toile.height : -8,
            s: TAILLES[Math.floor(Math.random() * TAILLES.length)],
            v: 18 + Math.random() * 30,          // pixels par seconde
            phase: Math.random() * Math.PI * 2,
            o: .65 + Math.random() * .35,
        };
    }

    function dimensionner() {
        toile.width = window.innerWidth;
        toile.height = window.innerHeight;
        const nb = Math.round(Math.min(70, toile.width / 22));
        flocons = Array.from({ length: nb }, () => flocon(true));
    }

    function image(t) {
        boucle = requestAnimationFrame(image);
        if (t - precedent < 33) return;          // ~30 images par seconde
        const dt = Math.min((t - precedent) / 1000, .1);
        precedent = t;

        ctx.clearRect(0, 0, toile.width, toile.height);
        for (const f of flocons) {
            f.y += f.v * dt;
            f.phase += dt;
            const x = Math.round(f.x + Math.sin(f.phase) * 12);
            const y = Math.round(f.y);
            if (f.y > toile.height + 8) Object.assign(f, flocon(false));
            ctx.globalAlpha = f.o;
            ctx.fillStyle = 'rgba(90, 110, 150, .2)';
            ctx.fillRect(x - 1, y - 1, f.s + 2, f.s + 2);
            ctx.fillStyle = '#fff';
            ctx.fillRect(x, y, f.s, f.s);
        }
        ctx.globalAlpha = 1;
    }

    function maj() {
        if (actif()) {
            if (boucle) return;
            toile.style.display = 'block';
            if (!flocons.length) dimensionner();
            precedent = performance.now();
            boucle = requestAnimationFrame(image);
        } else {
            if (boucle) cancelAnimationFrame(boucle);
            boucle = null;
            ctx.clearRect(0, 0, toile.width, toile.height);
            toile.style.display = 'none';
        }
    }

    window.addEventListener('resize', () => { if (boucle) dimensionner(); });
    document.addEventListener('visibilitychange', maj);
    moinsAnimer.addEventListener?.('change', maj);
    new MutationObserver(maj).observe(html, { attributes: true, attributeFilter: ['data-noel'] });
    maj();
})();
</script>
