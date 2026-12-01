{{--
    Bas de page de Noël : sol enneigé en marches de pixels et sapin en pixel art (habillages « complet » et « fixe »),
    et neige qui tombe (habillage « complet » seulement) : un seul <canvas>, ~60 pixels, 30 images/s,
    en pause quand l'onglet est caché ou si le système demande moins d'animations. Ne bloque aucun clic.
--}}
@php
    $sapin = [
        '........Y........', '.......YYY.......', '........Y........', '........G........', '.......GGG.......',
        '......GGRGG......', '.....GGGGGGG.....', '......GGGGG......', '.....GOGGGGG.....', '....GGGGGGRGG....',
        '...GGGGGGGGGGG...', '.....GGGGGGG.....', '....GGRGGGGOG....', '...GGGGGGGGGGG...', '..GGOGGGGGGGRGG..',
        '.GGGGGGGGGGGGGGG.', '.......TTT.......', '..AAA..TTT.BBBB..', '..AYA......BWBB..', '..AAA......BBBB..',
    ];
    $palette = ['G' => '#2f9e44', 'Y' => '#fab005', 'R' => '#e03131', 'O' => '#ff922b', 'T' => '#8b5a2b', 'A' => '#fab005', 'B' => '#e03131', 'W' => '#ffffff'];
    $bosses = [8, 16, 8, 0, 8, 16, 24, 16, 8, 8];
@endphp
<style>
    .noel-bas { position: relative; display: none; height: 190px; margin-top: -16px; overflow: hidden; pointer-events: none; }
    html[data-noel="complet"] .noel-bas, html[data-noel="fixe"] .noel-bas { display: block; }
    .noel-sol { position: absolute; left: 0; right: 0; bottom: 0; height: 46px; background: var(--c-surface); border-top: 1px solid var(--c-bord); }
    .noel-bosses { position: absolute; left: 0; right: 0; bottom: 46px; display: flex; align-items: flex-end; }
    .noel-bosses i { flex: 1; background: var(--c-surface); }
    .noel-sapin { position: absolute; right: 9%; bottom: 30px; width: 136px; height: 160px; }
    .noel-message { position: absolute; left: 0; right: 0; bottom: 13px; text-align: center; font-size: 13px; color: var(--c-muted); }
    html[data-noel="complet"] .noel-sapin .brille { animation: noel-scintille 1.6s ease-in-out infinite; }
    @keyframes noel-scintille { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
    @media (prefers-reduced-motion: reduce) { .noel-sapin .brille { animation: none !important; } }
    @media (max-width: 640px) { .noel-sapin { right: 50%; margin-right: -68px; bottom: 40px; transform: scale(.8); transform-origin: bottom center; } .noel-message { bottom: 8px; } }
    #noelNeige { position: fixed; inset: 0; z-index: 1020; pointer-events: none; display: none; image-rendering: pixelated; }
</style>

<div class="noel-bas">
    <div class="noel-bosses" aria-hidden="true">
        @for($i = 0; $i < 40; $i++)<i style="height: {{ $bosses[$i % 10] }}px;"></i>@endfor
    </div>
    <div class="noel-sol" aria-hidden="true"></div>
    <svg class="noel-sapin" viewBox="0 0 17 20" shape-rendering="crispEdges" role="img" aria-label="Sapin de Noël en pixels">
        @foreach($sapin as $y => $ligne)
            @foreach(str_split($ligne) as $x => $c)
                @if($c !== '.')<rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" style="fill: {{ $palette[$c] }};{{ in_array($c, ['R', 'O'], true) || ($c === 'Y' && $y < 3) ? ' animation-delay: ' . (($x * 7 + $y * 3) % 16) / 10 . 's;' : '' }}"@if(in_array($c, ['R', 'O'], true) || ($c === 'Y' && $y < 3)) class="brille"@endif/>@endif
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
