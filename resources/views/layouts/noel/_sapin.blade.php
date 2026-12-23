{{--
    Sapin et cadeaux en pixel art (SVG). Variable : $classe (la taille et la position viennent du CSS de l'appelant).
    Les lumières portent la classe « brille ».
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
    $brille = fn (string $c) => in_array($c, ['L0', 'L1', 'L2', 'E'], true);
@endphp
<svg class="{{ $classe }}" viewBox="0 0 {{ $L }} {{ $H }}" shape-rendering="crispEdges" role="img" aria-label="Sapin de Noël et cadeaux en pixels">
    @foreach($grille as $y => $ligne)
        @foreach($ligne as $x => $c)
            @if($c !== '.')<rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" style="fill: {{ $palette[$c] }};{{ $brille($c) ? ' animation-delay: ' . (($x * 7 + $y * 3) % 16) / 10 . 's;' : '' }}"@if($brille($c)) class="brille"@endif/>@endif
        @endforeach
    @endforeach
</svg>
