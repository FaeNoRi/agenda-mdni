{{--
    Bas de page de Noël : sol enneigé en marches de pixels et sapin en pixel art (habillages « complet » et « fixe »),
    et neige qui tombe (habillage « complet » seulement) : un seul <canvas>, ~60 pixels, 30 images/s,
    en pause quand l'onglet est caché ou si le système demande moins d'animations. Ne bloque aucun clic.
--}}
@php
    $bosses = [8, 16, 8, 0, 8, 16, 24, 16, 8, 8];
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
    @include('layouts.noel._sapin', ['classe' => 'noel-sapin'])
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
