<?php

/*
 | Thèmes saisonniers du site (réglage « Thème du site » du profil).
 |
 | Chaque thème habille le site pour tout le monde entre ses deux dates (incluses), puis reste disponible sous forme de
 | pin's : chacun peut le remettre quand il veut. Le pin's apparaît le premier jour de la saison, pas avant.
 |
 | - la clé est enregistrée dans users.theme_saison : 10 caractères au plus, et ne jamais la changer ensuite ;
 | - decor : l'habillage utilisé (seul « noel » existe pour l'instant : resources/views/layouts/noel) ;
 | - pins : vue Blade du dessin du pin's (SVG de 64 × 64).
 */

return [
    'noel-2026' => [
        'nom' => 'Noël 2026',
        'debut' => '2026-12-01',
        'fin' => '2026-12-31',
        'decor' => 'noel',
        'pins' => 'profile.partials.pins.noel-2026',
    ],
];
