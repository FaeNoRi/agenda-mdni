<!-- resources/views/adherents/presence.blade.php — Floppy Là (liste de présence), habillage « borne d'accueil » clair -->
@php
// Décor de saison (même habillage que le Floppy Bord, selon le « Thème du site » du compte connecté).
$noelLa = \App\Support\Saison::noelActif() ? \App\Support\Saison::habillage(auth()->user()) : 'off';

// Couleur d'accent : thème du compte, ou rouge de Noël pendant les fêtes (comme le Floppy Bord, sauf thème « Classique »).
$themeLa = \App\Support\ThemeColors::resolve($noelLa !== 'off' ? \App\Support\Saison::COULEUR_NOEL : auth()->user()->theme);

$nbEquipe   = $equipe->count();
$nbEquipeLa = $equipe->where('isPresent', true)->count();
@endphp

@if($noelLa !== 'off')
    {{-- Posé tout de suite : la barre est affichée avant le gabarit (qui le pose aussi sur <html>). --}}
    <script>document.documentElement.setAttribute('data-noel', @json($noelLa));</script>
@endif

<style>
    :root:root {
        --tblr-primary: {{ $themeLa['hex'] }} !important;
        --tblr-primary-rgb: {{ $themeLa['rgb'] }} !important;
        --tblr-primary-fg: {{ $themeLa['fg'] }} !important;
        --tblr-primary-darken: {{ $themeLa['darken'] }} !important;
        --tblr-primary-lt: {{ $themeLa['lt'] }} !important;
        --tblr-primary-lt-rgb: {{ $themeLa['lt_rgb'] }} !important;
        --fl-page: #f3f5f8; --fl-bord: #e6e7e9; --fl-texte: #182433; --fl-muted: #5b6675; --fl-champ: #f3f5f8;
        --fl-ok: #2fb344; --fl-ko: #d63939; --fl-off: #c4cad3;
        --fl-ressort: cubic-bezier(.2, .8, .2, 1);
    }

    /* ---------- Page : écran fixe, sans défilement global ---------- */
    html, body { height: 100%; overflow: hidden; }
    html, body { overflow-x: hidden; }
    body, body > main, body > main > div { background: var(--fl-page) !important; box-shadow: none !important; color: var(--fl-texte); }
    body > main > div { padding-left: 24px !important; padding-right: 24px !important; }
    /* Le gabarit impose min-h-screen sous la barre : la page dépassait de 76 px et glissait à l'ouverture d'une fiche. */
    body > main { min-height: 0 !important; }

    /* ---------- Barre du haut ---------- */
    /* Barre en couleur pleine (accent du compte, rouge pendant les fêtes), texte et icônes à la couleur lisible dessus (blanc en général). */
    .fl-barre { position: relative; height: 76px; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 16px; padding: 0 24px;
                background: var(--tblr-primary); color: var(--tblr-primary-fg); box-shadow: 0 2px 8px rgba(24, 36, 51, .12); }
    .fl-marque { display: flex; align-items: center; gap: 12px; color: inherit; text-decoration: none; position: relative; z-index: 1; min-width: 0; }
    .fl-marque:hover { color: inherit; text-decoration: none; }
    .fl-logo-fond { width: 56px; height: 56px; flex: none; display: inline-flex; }
    .fl-logo-fond.fg-sombre img { filter: brightness(0); }
    .fl-accueil { display: flex; flex-direction: column; line-height: 1.15; min-width: 0; }
    .fl-accueil-titre { font-weight: 800; font-size: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fl-accueil-sous { font-size: 13px; font-weight: 500; opacity: .85; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fl-horloge { text-align: center; line-height: 1.1; position: relative; z-index: 1; }
    .fl-heure { font-size: 30px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .fl-date { font-size: 12px; opacity: .85; font-weight: 500; }
    .fl-date::first-letter { text-transform: uppercase; }
    .fl-actions { display: flex; gap: 8px; justify-content: flex-end; position: relative; z-index: 1; }
    .fl-action { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 15px; border: 1px solid color-mix(in srgb, currentColor 22%, transparent); border-radius: 12px;
                 background: color-mix(in srgb, currentColor 12%, transparent); color: inherit; font-weight: 600; font-size: 14px; transition: background .15s, border-color .15s, transform .12s; }
    .fl-action:hover { background: color-mix(in srgb, currentColor 22%, transparent); border-color: color-mix(in srgb, currentColor 35%, transparent); }
    .fl-action:active { transform: scale(.97); }
    .fl-action:focus-visible { outline: 3px solid currentColor; outline-offset: 2px; }
    .fl-fab:focus-visible, .adh-card:focus-visible { outline: 3px solid rgba(var(--tblr-primary-rgb), .45); outline-offset: 2px; }
    @media (max-width: 1100px) { .fl-horloge { display: none; } .fl-barre { grid-template-columns: auto 1fr; } }
    @media (max-width: 860px) { .fl-action .fl-lib { display: none; } }

    /* ---------- Les deux colonnes ---------- */
    .main-container { height: calc(100vh - 84px); padding: 16px 0 24px; box-sizing: border-box; }
    .fl-grille { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; height: 100%; }
    @media (max-width: 767px) { .fl-grille { grid-template-columns: 1fr; overflow-y: auto; } .fl-panneau { min-height: 60vh; } }
    .fl-panneau { background: #fff; border: 1px solid var(--fl-bord); border-radius: 20px; box-shadow: 0 1px 2px rgba(24, 36, 51, .05);
                  display: flex; flex-direction: column; min-height: 0; }
    /* Entêtes en bandeau plein, texte blanc (orange Équipe / vert Présents, contraste ≥ 4,5:1). */
    .fl-panneau-tete { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; margin: -1px -1px 0;
                       border-radius: 20px 20px 0 0; color: #fff; }
    .fl-panneau-tete-equipe { background: #c2410c; }
    .fl-panneau-tete-presents { background: #1f7a32; }
    .fl-panneau-titre { margin: 0; font-size: 13px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: inherit; }
    .fl-compteur { font-size: 13px; color: rgba(255, 255, 255, .88); }
    .fl-compteur b { display: inline-block; font-size: 20px; color: #fff; }
    .fl-defile { flex: 1; min-height: 0; overflow-y: auto; }
    #teamContainer { display: flex; flex-direction: column; gap: 6px; padding: 12px; }
    #presentContainer { display: grid; grid-template-columns: repeat(auto-fill, minmax(124px, 1fr)); gap: 12px; padding: 16px; align-content: start; }
    .fl-vide { grid-column: 1 / -1; padding: 40px 0; text-align: center; color: var(--fl-muted); }
    #presentContainer:has(.adh-card) .fl-vide { display: none; }

    /* Décor de Noël : place pour les boules sous la barre (44 px) et pour le bandeau enneigé du bas (84 px). */
    html[data-noel="complet"] .main-container, html[data-noel="fixe"] .main-container { height: calc(100vh - 84px - 128px); margin-top: 44px; position: relative; z-index: 1; }
    /* Le grand sapin est derrière « Coworkers présents » (la page ne défile pas : rien ne doit être masqué) : le panneau, presque opaque,
       le laisse deviner en transparence ; les tuiles restent pleines. */
    html[data-noel="complet"] .fl-panneau-presents, html[data-noel="fixe"] .fl-panneau-presents { background: rgba(255, 255, 255, .84); }
    /* Fond de page gris clair : neige blanche ; sapin décalé à gauche du bouton « Se connecter », plus large qu'avant. */
    .noel-bas--fixe .noel-sol, .noel-bas--fixe .noel-bosses i { background: #fff !important; }
    .noel-bas--fixe .noel-sol { border-top-color: #dbe4ee !important; }
    @media (min-width: 768px) { .noel-bas--fixe .noel-sapin { right: 270px !important; } }

    /* ---------- Équipe MDNI : lignes ---------- */
    .fl-equipe { display: flex; align-items: center; gap: 14px; padding: 10px 12px; border-radius: 14px; cursor: pointer; transition: background .2s; }
    .fl-equipe:hover { background: #f6f8fb; }
    .fl-equipe.is-present { background: #f3f8f4; }
    .fl-equipe.is-present:hover { background: #e9f4ec; }
    .fl-av-wrap { position: relative; flex: none; }
    .fl-av { width: 50px; height: 50px; border-radius: 14px; object-fit: cover; object-position: center 30%; display: block; background: #e9ecef; flex: none; }
    .fl-equipe:not(.is-present) .fl-av { opacity: .55; }
    /* Adhérent sans photo : initiales blanches sur la couleur de sa situation (App\Support\Situations). */
    .fl-initiales { display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; letter-spacing: .02em; user-select: none;
                    text-shadow: 0 1px 2px rgba(0, 0, 0, .22); }
    .fl-av.fl-initiales { font-size: 17px; }
    .fl-absent .fl-av.fl-initiales { font-size: 16px; }
    .fl-tuile-photo > .fl-tuile-img.fl-initiales { display: flex; font-size: 32px; }
    .fl-fiche-photo.fl-initiales { font-size: 42px; }
    .fl-dot { position: absolute; right: -3px; bottom: -3px; width: 14px; height: 14px; border-radius: 50%; background: var(--fl-off); border: 3px solid #fff; }
    .fl-equipe.is-present .fl-dot { background: var(--fl-ok); }
    .fl-equipe.is-expire .fl-dot { background: var(--fl-ko); }
    .fl-txt { min-width: 0; flex: 1; display: flex; flex-direction: column; }
    .fl-nom { font-weight: 600; font-size: 15px; color: var(--fl-texte); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fl-equipe:not(.is-present) .fl-nom { color: #667382; }
    .fl-sous { font-size: 12px; color: var(--fl-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fl-etat { flex: none; font-size: 12px; font-weight: 600; color: #667382; }
    .fl-etat::after { content: "Absent"; }
    .fl-equipe.is-present .fl-etat { color: #1f7a32; }
    .fl-equipe.is-present .fl-etat::after { content: "Présent"; }
    .fl-equipe.is-expire .fl-etat { color: #b42318; }
    .fl-equipe.is-expire .fl-etat::after { content: "Adhésion expirée"; }

    /* ---------- Coworkers présents : tuiles ---------- */
    /* Tuiles volontairement compactes : on pointe sans s'afficher en grand. */
    .fl-tuile { display: flex; flex-direction: column; border-radius: 16px; background: #fff; overflow: hidden; cursor: pointer;
                box-shadow: 0 0 0 2px var(--fl-ok), 0 4px 12px rgba(24, 36, 51, .06); transition: transform .2s var(--fl-ressort), box-shadow .2s; }
    .fl-tuile.is-expire { box-shadow: 0 0 0 2px var(--fl-ko), 0 4px 12px rgba(24, 36, 51, .06); }
    .fl-tuile:hover { transform: scale(1.02); }
    /* Cadre photo fixe en 4:3 : hauteur réservée par padding-top et image en absolu, pour qu'une photo en portrait
       ne puisse pas agrandir la tuile (avec aspect-ratio, la hauteur minimale automatique suivait la taille de l'image). */
    .fl-tuile-photo { position: relative; display: block; height: 0; padding-top: 75%; overflow: hidden; background: #e9ecef; flex: none; }
    .fl-tuile-photo > img, .fl-tuile-photo > .fl-tuile-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; max-width: none;
                                                            object-fit: cover; object-position: center 30%; display: block; }
    .fl-tuile-corps { display: flex; flex-direction: column; min-width: 0; padding: 8px 10px 10px; }
    .fl-tuile .fl-nom { font-weight: 700; font-size: 14px; }
    .fl-tuile .fl-sit { font-size: 10.5px; padding: 1px 7px; }
    /* Mini-badge de situation pro : fond clair et texte à la couleur de la situation (App\Support\Situations). */
    .fl-sit { align-self: flex-start; max-width: 100%; margin-top: 5px; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; line-height: 1.5;
              color: var(--sit, #475467); color: color-mix(in srgb, var(--sit, #475467) 62%, #000);
              background: #f1f3f6; background: color-mix(in srgb, var(--sit, #475467) 16%, #fff);
              white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .fl-tuile .fl-sit + .fl-sous { margin-top: 4px; }

    /* ---------- Bouton « Se connecter » et tiroir ---------- */
    .fl-fab { position: fixed; right: 28px; bottom: 28px; z-index: 1040; display: inline-flex; align-items: center; gap: 12px; height: 64px; padding: 0 30px;
              border: 0; border-radius: 20px; background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); font-weight: 700; font-size: 18px;
              box-shadow: 0 12px 28px rgba(24, 36, 51, .25); transition: transform .12s, filter .12s; }
    .fl-fab:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .fl-fab:active { transform: scale(.97); }
    body.modal-open #btnOpenAbsents { display: none; }
    #offcanvasAbsents { --tblr-offcanvas-width: 420px; --bs-offcanvas-width: 420px; width: 420px; border-left: 0; box-shadow: -20px 0 50px rgba(24, 36, 51, .18);
                        --tblr-offcanvas-transition: transform .32s cubic-bezier(.2, .8, .2, 1); --bs-offcanvas-transition: transform .32s cubic-bezier(.2, .8, .2, 1); }
    #offcanvasAbsents .offcanvas-header { justify-content: space-between; }
    #offcanvasAbsents .offcanvas-title { font-size: 20px; font-weight: 800; }
    #offcanvasAbsents .offcanvas-body { display: flex; flex-direction: column; overflow: hidden; padding: 0; }
    .offcanvas, .offcanvas-body { overflow-x: hidden; }
    .fl-recherche { padding: 0 20px 6px; }
    .fl-recherche-champ { display: flex; align-items: center; gap: 10px; height: 52px; padding: 0 14px; border-radius: 14px; background: var(--fl-champ);
                          border: 2px solid var(--fl-bord); color: var(--fl-muted); transition: border-color .15s, background .15s; }
    .fl-recherche-champ:focus-within { border-color: var(--tblr-primary); background: #fff; }
    .fl-recherche-champ input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 16px; font-weight: 500; color: var(--fl-texte); padding: 0; }
    .fl-recherche-champ input:focus { outline: 0; box-shadow: none !important; }
    #absentsMeta { font-size: 12px; color: var(--fl-muted); margin: 8px 2px 4px; }
    #absentsList { list-style: none; margin: 0; padding: 0 12px 12px; flex: 1; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
    .fl-absent { display: flex; align-items: center; gap: 12px; padding: 9px 10px; border-radius: 14px; cursor: pointer; transition: background .12s; }
    .fl-absent:hover { background: #f1f5fb; }
    .fl-absent .fl-av { width: 46px; height: 46px; border-radius: 13px; }
    .fl-absent-vide { padding: 16px 10px; color: var(--fl-muted); }
    /* Rubriques alphabétiques (première lettre du nom de famille), collées en haut pendant le défilement. */
    .fl-lettre { position: sticky; top: 0; z-index: 1; padding: 10px 10px 4px; background: #fff; font-size: 12px; font-weight: 700;
                 letter-spacing: .06em; color: #8a94a3; }

    /* ---------- Modales ---------- */
    .fl-modale .modal-content { border: 0; border-radius: 24px; box-shadow: 0 30px 70px rgba(17, 24, 39, .3); overflow: hidden; }
    .fl-modale.fade .modal-dialog { transform: translateY(14px) scale(.96); transition: transform .28s var(--fl-ressort); }
    .fl-modale.show .modal-dialog { transform: none; }
    .fl-modale .modal-body { padding: 18px 28px 26px; }
    .fl-modale-tete { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 16px 0; }
    .fl-modale-titre { margin: 0; padding-left: 12px; font-size: 21px; font-weight: 800; }
    .fl-fermer { width: 40px; height: 40px; flex: none; border: 0; border-radius: 12px; background: var(--fl-champ); color: var(--fl-muted);
                 display: inline-flex; align-items: center; justify-content: center; transition: background .15s; }
    .fl-fermer:hover { background: #e9ecef; }
    .fl-modale .form-label { font-size: 12px; font-weight: 600; color: var(--fl-muted); }
    .fl-modale .form-control, .fl-modale .form-select { min-height: 44px; border-radius: 12px; background-color: var(--fl-champ); border-color: var(--fl-bord); }
    .fl-modale .form-control:focus, .fl-modale .form-select:focus { background-color: #fff; }
    .fl-modale .btn { min-height: 46px; border-radius: 12px; font-weight: 600; }
    .fl-modale .form-check-input { width: 1.25rem; height: 1.25rem; }
    .fl-modale .form-check-label { padding-top: 2px; }

    /* Onglets Présence / Gestion : sélecteur à deux positions, fond qui glisse */
    .nav.fl-seg { position: relative; display: grid; flex-wrap: nowrap; box-sizing: border-box; grid-template-columns: 1fr 1fr; width: 240px; margin: 0; padding: 4px; border: 0; border-radius: 12px; background: var(--fl-champ); list-style: none; }
    .fl-seg .nav-item { position: relative; z-index: 1; }
    .fl-seg .nav-link { width: 100%; height: 36px; margin: 0; justify-content: center; border: 0 !important; border-radius: 9px; background: transparent !important;
                        font-weight: 600; font-size: 14px; color: var(--fl-muted); transition: color .2s; }
    .fl-seg .nav-link.active { color: var(--fl-texte); }
    .fl-seg .fl-seg-ind { position: absolute; left: 4px; top: 4px; bottom: 4px; width: calc(50% - 4px); margin: 0; padding: 0; border-radius: 9px; background: #fff;
                  box-shadow: 0 1px 3px rgba(24, 36, 51, .15); transition: transform .25s var(--fl-ressort); }
    .fl-seg:has(#gestion-tab.active) .fl-seg-ind { transform: translateX(100%); }
    @supports not selector(:has(*)) { .fl-seg-ind { display: none; } .fl-seg .nav-link.active { background: #fff !important; box-shadow: 0 1px 3px rgba(24, 36, 51, .15); } }
    .fl-modale .tab-pane.active.show { animation: fl-onglet .28s var(--fl-ressort); }

    /* Fiche Présence */
    .fl-fiche { display: flex; flex-direction: column; align-items: center; text-align: center; }
    .fl-fiche-photo { width: 120px; height: 120px; border-radius: 28px; object-fit: cover; object-position: center 30%; box-shadow: 0 0 0 3px var(--fl-off); }
    .fl-fiche-photo.is-present { box-shadow: 0 0 0 3px var(--fl-ok); }
    .fl-fiche-photo.is-expire { box-shadow: 0 0 0 3px var(--fl-ko); }
    .fl-fiche-nom { margin: 16px 0 0; font-size: 26px; font-weight: 800; }
    .fl-fiche-sous { margin-top: 8px; font-size: 14px; color: var(--fl-muted); display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 8px; }
    .fl-fiche-sous .fl-sit { margin: 0; font-size: 12px; padding: 3px 10px; }
    .fl-adhesion { margin-top: 12px; padding: 6px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; }
    .fl-adhesion.is-ok { color: #1f7a32; background: #e7f6ea; }
    .fl-adhesion.is-ko { color: #b42318; background: #fdecec; }
    .fl-adhesion.is-vide { color: var(--fl-muted); background: #f1f3f6; }
    .fl-fiche-aide { margin: 22px 0 14px; font-size: 15px; color: #3b4654; }
    .fl-ctas { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; width: 100%; }
    .fl-cta { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; min-height: 96px; padding: 12px; border-radius: 18px;
              font-weight: 700; font-size: 18px; transition: transform .12s, filter .12s; }
    .fl-cta:hover { filter: brightness(1.04); transform: translateY(-1px); }
    .fl-cta:active { transform: scale(.97); }
    .fl-cta-arrive { border: 0; background: #2fb344; color: #fff; box-shadow: 0 8px 18px rgba(47, 179, 68, .28); }
    .fl-cta-part { border: 1px solid #f3c7c7; background: #fdecec; color: #b42318; }
    .fl-lien { margin-top: 18px; display: inline-flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 600; color: var(--tblr-primary); text-decoration: none; }
    .fl-lien:hover { text-decoration: underline; }

    /* Gestion */
    .fl-titre-form { margin: 4px 0 16px; font-size: 18px; font-weight: 800; }
    .fl-suppr { margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--fl-bord); }
    .fl-suppr summary { list-style: none; cursor: pointer; color: #b42318; font-weight: 600; font-size: 14px; }
    .fl-suppr summary::-webkit-details-marker { display: none; }
    .fl-suppr[open] summary { margin-bottom: 12px; }

    /* Signature, Reset, Stats */
    .fl-signature { position: relative; border: 2px dashed var(--fl-bord); border-radius: 16px; background: #fff; overflow: hidden; }
    .fl-signature::after { content: "Signez ici"; position: absolute; right: 12px; top: 10px; font-size: 12px; color: #8a94a3; pointer-events: none; }
    .fl-icone-ko { width: 64px; height: 64px; border-radius: 20px; background: #fdecec; color: #b42318; display: inline-flex; align-items: center; justify-content: center; }
    .fl-pastilles { display: flex; flex-wrap: wrap; gap: 8px; max-height: 190px; overflow-y: auto; padding: 2px; }
    .fl-pastilles-groupe { width: 100%; margin-top: 4px; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #8a94a3; }
    .fl-pastille { height: 38px; padding: 0 14px; border-radius: 999px; border: 1px solid var(--fl-bord); background: #fff; color: var(--fl-texte);
                   font-weight: 600; font-size: 13px; transition: background .12s, border-color .12s, color .12s; }
    .fl-pastille:hover { border-color: var(--tblr-primary); }
    .fl-pastille.on { background: var(--tblr-primary); border-color: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); }
    .fl-rgpd { display: flex; gap: 10px; padding: 10px 12px; border-radius: 12px; background: var(--fl-champ); font-size: 12px; line-height: 1.5; color: var(--fl-muted); }
    .fl-rgpd svg { flex: none; margin-top: 1px; }

    /* Notifications */
    #toastContainer .toast { border-radius: 14px; box-shadow: 0 14px 30px rgba(24, 36, 51, .25); font-weight: 600; font-size: 15px; }
    #toastContainer .toast.show { animation: fl-toast .3s var(--fl-ressort); }

    /* ---------- Animations (courtes, coupées si le poste demande moins d'animations) ---------- */
    @keyframes fl-entree { 0% { opacity: 0; transform: scale(.8) translateY(12px); } 60% { opacity: 1; transform: scale(1.05); } 100% { opacity: 1; transform: none; } }
    @keyframes fl-onde-ok { 0% { box-shadow: 0 0 0 2px var(--fl-ok), 0 0 0 2px rgba(47, 179, 68, .55); } 100% { box-shadow: 0 0 0 2px var(--fl-ok), 0 0 0 18px rgba(47, 179, 68, 0); } }
    @keyframes fl-onde-ko { 0% { box-shadow: 0 0 0 2px var(--fl-ko), 0 0 0 2px rgba(214, 57, 57, .55); } 100% { box-shadow: 0 0 0 2px var(--fl-ko), 0 0 0 18px rgba(214, 57, 57, 0); } }
    @keyframes fl-tremble { 0%, 100% { transform: translateX(0); } 20% { transform: translateX(-7px); } 40% { transform: translateX(7px); } 60% { transform: translateX(-4px); } 80% { transform: translateX(4px); } }
    @keyframes fl-sortie { to { opacity: 0; transform: scale(.82) translateY(8px); } }
    @keyframes fl-ligne { from { background: rgba(47, 179, 68, .32); } }
    @keyframes fl-point { 0%, 100% { transform: scale(1); } 40% { transform: scale(1.7); } }
    @keyframes fl-rebond { 0% { transform: scale(1); } 40% { transform: scale(1.35); } 100% { transform: scale(1); } }
    @keyframes fl-toast { from { opacity: 0; transform: translateY(-18px); } }
    /* Contenu des onglets : même mouvement vertical que l'ouverture de la modale (et non plus latéral). */
    @keyframes fl-onglet { from { opacity: 0; transform: translateY(14px); } }
    .fl-tuile.fl-arrivee { animation: fl-entree .45s var(--fl-ressort) both, fl-onde-ok 1s ease-out .35s 2; }
    .fl-tuile.fl-arrivee.is-expire { animation: fl-entree .45s var(--fl-ressort) both, fl-tremble .5s ease .45s, fl-onde-ko 1s ease-out .45s 2; }
    .fl-tuile.fl-depart { animation: fl-sortie .3s ease-in forwards; pointer-events: none; }
    .fl-equipe.fl-arrivee { animation: fl-ligne 1.4s ease-out; }
    .fl-equipe.fl-arrivee .fl-dot { animation: fl-point .6s ease .1s 2; }
    .fl-equipe.fl-arrivee.is-expire { animation: fl-ligne 1.4s ease-out, fl-tremble .5s ease .2s; }
    .fl-rebond { animation: fl-rebond .4s ease; }
    @media (prefers-reduced-motion: reduce) {
        .fl-tuile.fl-arrivee, .fl-tuile.fl-depart, .fl-equipe.fl-arrivee, .fl-equipe.fl-arrivee .fl-dot, .fl-rebond, .fl-modale .tab-pane.active.show, #toastContainer .toast.show {
            animation-duration: .01s !important; animation-delay: 0s !important; animation-iteration-count: 1 !important; }
        .fl-modale.fade .modal-dialog, .fl-seg-ind, .fl-tuile, #offcanvasAbsents { transition-duration: .01s !important; }
    }
    /* ---------- Plein écran : invitation discrète après 15 s d'inactivité hors plein écran ---------- */
    .fl-plein-ecran { position: fixed; left: 50%; bottom: 28px; transform: translateX(-50%); z-index: 1090; display: flex; align-items: center; gap: 12px;
        padding: 12px 22px; border-radius: 999px; background: rgba(24, 36, 51, .88); color: #fff; font-size: 15px; line-height: 1.3;
        box-shadow: 0 8px 24px rgba(24, 36, 51, .25); pointer-events: none; }
    .fl-plein-ecran[hidden] { display: none; }
    .fl-plein-ecran small { display: block; opacity: .75; font-size: 13px; }
</style>

{{-- Barre du haut : logo à gauche, horloge au centre, actions à droite (mêmes emplacements qu'avant). --}}
<header class="fl-barre">
    <a href="{{ route('presence') }}" class="fl-marque">
        <span class="fl-logo-fond{{ $themeLa['sombre'] ? ' fg-sombre' : '' }}"><x-application-logo class="fl-logo" /></span>
        <span class="fl-accueil">
            <span class="fl-accueil-titre">Bienvenue à la MDNI</span>
            <span class="fl-accueil-sous">Ravis de vous voir parmi nous !</span>
        </span>
    </a>

    <div class="fl-horloge" aria-hidden="true">
        <div class="fl-heure" id="flHeure">{{ now()->format('H:i') }}</div>
        <div class="fl-date" id="flDate">{{ now()->locale('fr')->isoFormat('dddd D MMMM') }}</div>
    </div>

    <nav class="fl-actions" aria-label="Actions">
        <button id="btnSignatureReglement" type="button" class="fl-action">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17c3.333 -3.333 5 -6 5 -8c0 -3 -1 -3 -2 -3s-2.032 1.085 -2 3c.034 2.048 1.658 4.877 2.5 6c1.5 2 2.5 2.5 3.5 1l2 -3c.333 2.667 1.333 4 3 4c.53 0 2.639 -2 3 -2c.517 0 1.517 .667 3 2"/></svg>
            <span class="fl-lib">Signature</span>
        </button>
        <button id="btnAddAdherent" type="button" class="fl-action">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0"/><path d="M16 19h6"/><path d="M19 16v6"/><path d="M6 21v-2a4 4 0 0 1 4 -4h4"/></svg>
            <span class="fl-lib">Ajouter</span>
        </button>
        <button id="btnResetAll" type="button" class="fl-action">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14l-4 -4l4 -4"/><path d="M5 10h11a4 4 0 1 1 0 8h-1"/></svg>
            <span class="fl-lib">Reset</span>
        </button>
        <button id="btnStats" type="button" class="fl-action">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/><path d="M8 11h8v7h-8z"/><path d="M8 15h8"/><path d="M11 11v7"/></svg>
            <span class="fl-lib">Stats</span>
        </button>
    </nav>
    @if($noelLa !== 'off')@include('layouts.noel._flocons-nav')@endif
</header>
@if($noelLa !== 'off')@include('layouts.noel._guirlande')@endif

{{-- Contenu principal --}}
<x-guest-layout>
    <div class="main-container">
        <div class="fl-grille">

            {{-- Colonne gauche : équipe MDNI --}}
            <section class="fl-panneau" aria-labelledby="flTitreEquipe">
                <div class="fl-panneau-tete fl-panneau-tete-equipe">
                    <h2 class="fl-panneau-titre fl-titre-equipe" id="flTitreEquipe">Équipe MDNI</h2>
                    <span class="fl-compteur"><b id="flNbEquipe">{{ $nbEquipeLa }}</b> / <span id="flTotalEquipe">{{ $nbEquipe }}</span> sur place</span>
                </div>
                <div class="fl-defile">
                    <div id="teamContainer">
                        @include('adherents.partials.team')
                    </div>
                </div>
            </section>

            {{-- Colonne droite : coworkers présents --}}
            <section class="fl-panneau fl-panneau-presents" aria-labelledby="flTitrePresents">
                <div class="fl-panneau-tete fl-panneau-tete-presents">
                    <h2 class="fl-panneau-titre fl-titre-presents" id="flTitrePresents">Coworkers présents</h2>
                    <span class="fl-compteur"><b id="flNbPresents">{{ $presents->count() }}</b> <span id="flLibPresents">{{ $presents->count() > 1 ? 'personnes' : 'personne' }}</span></span>
                </div>
                <div class="fl-defile">
                    <div id="presentContainer">
                        <div class="fl-vide">Personne pour l'instant : touchez « Se connecter » pour indiquer votre arrivée.</div>
                        @include('adherents.partials.presents')
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Bouton flottant : ouvrir le tiroir des adhérents absents --}}
    <button id="btnOpenAbsents" type="button" class="fl-fab btn-open-absents" aria-label="Ouvrir la liste des adhérents absents">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0"/><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/></svg>
        Se connecter
    </button>

    {{-- Modale : signature du règlement --}}
    <div class="modal fade fl-modale" id="signatureReglementModal" tabindex="-1" aria-labelledby="signatureReglementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 680px;">
            <form class="modal-content" id="signatureReglementForm" autocomplete="off">
                <div class="fl-modale-tete">
                    <h2 class="fl-modale-titre" id="signatureReglementModalLabel">Signature du règlement</h2>
                    <button type="button" class="fl-fermer" data-bs-dismiss="modal" aria-label="Fermer"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg></button>
                </div>

                <div class="modal-body">
                    <a href="{{ route('reglement.lecture') }}" target="_blank" class="fl-lien mt-0 mb-3">Lire le règlement avant signature →</a>

                    <label class="form-label" for="signatureAdherentSearch">Adhérent 2026</label>
                    <div class="d-grid gap-2 mb-3" style="grid-template-columns: 1fr 1.5fr;">
                        <input type="text" class="form-control" id="signatureAdherentSearch" placeholder="Rechercher un nom…">
                        <select class="form-select" id="signatureAdherentId" name="adherent_id" required aria-label="Adhérent">
                            <option value="">Chargement...</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="signatureAdminPassword">Mot de passe administrateur</label>
                        <input type="password" class="form-control" id="signatureAdminPassword" name="admin_password" required>
                    </div>

                    <div class="mb-2 fw-semibold small">Par la présente signature, je certifie avoir pris connaissance du règlement et m'engage à le respecter :</div>
                    <div class="fl-signature">
                        <canvas id="signatureCanvas" style="width:100%; height:200px; display:block;"></canvas>
                    </div>
                    <input type="hidden" name="signature" id="signatureInput">

                    <label class="form-check mt-3 mb-0">
                        <input class="form-check-input" type="checkbox" name="refus_photo" id="refusPhoto" value="1">
                        <span class="form-check-label small text-secondary">
                            Je m'oppose à toute prise de photos/vidéos (en dehors de la photo obligatoire pour la plateforme de suivi des présences - photo non diffusée)
                        </span>
                    </label>
                </div>

                <div class="d-flex justify-content-between gap-2 px-4 pb-4">
                    <button class="btn btn-outline-secondary" type="button" id="clearSignature">Effacer la signature</button>
                    <button class="btn btn-primary px-4" type="submit">Signer et envoyer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modale : réinitialisation des présences --}}
    <div class="modal fade fl-modale" id="resetModal" tabindex="-1" aria-labelledby="resetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <form class="modal-content" id="resetForm" autocomplete="off">
                <div class="d-flex justify-content-end px-3 pt-3">
                    <button type="button" class="fl-fermer" data-bs-dismiss="modal" aria-label="Fermer"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg></button>
                </div>
                <div class="modal-body text-center pt-0">
                    <span class="fl-icone-ko mb-3"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14l-4 -4l4 -4"/><path d="M5 10h11a4 4 0 1 1 0 8h-1"/></svg></span>
                    <h2 class="fl-modale-titre p-0 mb-2" id="resetModalLabel">Réinitialiser les présences</h2>
                    <p class="text-secondary mb-3">
                        Tous les adhérents passeront au statut <strong class="text-body">absent</strong><span id="resetNbTexte"></span>.
                        Confirmez avec le mot de passe administrateur.
                    </p>
                    <input type="password" name="admin_password" class="form-control mb-3" placeholder="Mot de passe administrateur" aria-label="Mot de passe administrateur" required>
                    <div class="d-grid gap-2" style="grid-template-columns: 1fr 1.4fr;">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Annuler</button>
                        <button class="btn btn-danger" type="submit">Déconnecter tout le monde</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modale : export des statistiques --}}
    <div class="modal fade fl-modale" id="statsModal" tabindex="-1" aria-labelledby="statsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
            <form class="modal-content" id="statsForm" autocomplete="off">
                <div class="fl-modale-tete">
                    <h2 class="fl-modale-titre" id="statsModalLabel">Exporter la fréquentation</h2>
                    <button type="button" class="fl-fermer" data-bs-dismiss="modal" aria-label="Fermer"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg></button>
                </div>

                <div class="modal-body">
                    <div class="form-label">Période</div>
                    {{-- Le <select> reste la source de vérité (rempli par loadStatsPeriods) ; les pastilles le pilotent. --}}
                    <select id="statsPeriod" name="period" class="d-none" required aria-hidden="true" tabindex="-1">
                        <option value="all" selected>Toutes les stats</option>
                        <option value="last_30d">30 derniers jours</option>
                    </select>
                    <div id="statsPills" class="fl-pastilles" role="group" aria-label="Période"></div>
                    <div class="form-hint mt-2 mb-3">Seuls les mois où au moins une présence existe apparaissent.</div>

                    <div class="mb-3">
                        <label class="form-label" for="statsEmail">E-mail destinataire</label>
                        <input type="email" class="form-control" id="statsEmail" name="recipient" placeholder="contact@mdnicalaisis.com">
                        <div class="form-hint">Laisser vide pour utiliser l’adresse par défaut : <b>contact@mdnicalaisis.com</b>.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="statsAdminPassword">Mot de passe administrateur</label>
                        <input type="password" class="form-control" id="statsAdminPassword" name="admin_password" required>
                    </div>

                    <small class="fl-rgpd mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a12 12 0 0 0 8.5 3a12 12 0 0 1 -8.5 15a12 12 0 0 1 -8.5 -15a12 12 0 0 0 8.5 -3"/><path d="M9 12l2 2l4 -4"/></svg>
                        <span>Respect de la vie privée : l'export contient seulement le nom de chaque adhérent et son nombre de jours de présence par mois, pour les bilans de fréquentation de l'association. Il n'est accessible qu'avec le mot de passe administrateur et n'est jamais diffusé. Les présences sont conservées 2 ans. Conformément au RGPD, chacun peut consulter, corriger ou faire supprimer ses données en écrivant à contact@mdnicalaisis.com ou en s'adressant à l'accueil de la MDNI.</span>
                    </small>

                    <button class="btn btn-primary w-100" type="submit">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1" aria-hidden="true"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/></svg>
                        Exporter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Sol enneigé, sapin, cadeaux et neige : bandeau fixe en bas de l'écran (la page ne défile pas). --}}
    @if($noelLa !== 'off')
        @push('scripts')
            @include('layouts.noel._bas-de-page', ['fixe' => true])
        @endpush
    @endif
</x-guest-layout>

{{-- Tiroir : adhérents absents --}}
<div class="offcanvas offcanvas-end" id="offcanvasAbsents" tabindex="-1" aria-labelledby="offcanvasAbsentsLabel"
        data-bs-backdrop="false" data-bs-keyboard="false" data-bs-scroll="true">
    <div class="offcanvas-header px-4 pt-4 pb-3">
        <h2 class="offcanvas-title" id="offcanvasAbsentsLabel">Liste des adhérents</h2>
        <button type="button" class="fl-fermer" data-bs-dismiss="offcanvas" aria-label="Fermer"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg></button>
    </div>

    <div class="offcanvas-body">
        <div class="fl-recherche">
            <label class="fl-recherche-champ">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/><path d="M21 21l-6 -6"/></svg>
                <input type="text" id="absentsSearch" placeholder="Rechercher (nom, situation, domaine)…" aria-label="Rechercher un adhérent">
            </label>
            <div id="absentsMeta">{{ $absents->count() }} adhérent(s)</div>
        </div>

        <ul id="absentsList">
            @include('adherents.partials.absents')
        </ul>
    </div>
</div>

{{-- Plein écran : affiché après 15 s sans interaction hors plein écran ; la prochaine action le rétablit (script en bas). --}}
<div class="fl-plein-ecran" id="fl-plein-ecran" role="status" aria-live="polite" hidden>
    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8v-2a2 2 0 0 1 2 -2h2"/><path d="M4 16v2a2 2 0 0 0 2 2h2"/><path d="M16 4h2a2 2 0 0 1 2 2v2"/><path d="M16 20h2a2 2 0 0 0 2 -2v-2"/></svg>
    <span>Plein écran désactivé<small>Il sera rétabli à la prochaine action sur l'écran.</small></span>
</div>

@include('adherents.modale')
<audio id="snd-login"  src="{{ asset('assets/audio/login.wav') }}"  preload="auto"></audio>
<audio id="snd-logout" src="{{ asset('assets/audio/logout.wav') }}" preload="auto"></audio>
<audio id="snd-invalid" src="{{ asset('assets/audio/invalid.wav') }}" preload="auto"></audio>

<script>
    let currentAdherentId = null;
    let _ocBusy = false;
    let _ocPendingOnce = null;
    // Couleur d'avatar par situation : même table que App\Support\Situations (initiales des adhérents sans photo).
    const SITUATION_COULEURS = @json(\App\Support\Situations::COULEURS);
    const SITUATION_COULEUR_DEFAUT = @json(\App\Support\Situations::COULEUR_DEFAUT);
    const couleurSituation = (sit) => SITUATION_COULEURS[sit || ''] || SITUATION_COULEUR_DEFAUT;

    // « Jean DUPONT » → « JD » (comme Situations::initiales()).
    function initiales(nom) {
        const mots = String(nom || '').trim().split(/\s+/u).filter(Boolean);
        if (!mots.length) return '?';
        const prem = Array.from(mots[0])[0] || '';
        const dern = mots.length > 1 ? (Array.from(mots[mots.length - 1])[0] || '') : '';
        return (prem + dern).toUpperCase();
    }

    // Même balisage que resources/views/adherents/partials/_avatar.blade.php
    function avatarHTML(d, classe) {
        if (d.photo) return `<img class="${classe}" src="${esc(d.photo)}" alt="" loading="lazy">`;
        return `<span class="${classe} fl-initiales" style="background: ${esc(couleurSituation(d.situation))};" aria-hidden="true">${esc(initiales(d.nom))}</span>`;
    }

    // Photo de la fiche (modale) : la photo, sinon les initiales colorées ; « + » pour un nouvel adhérent.
    function majFichePhoto(d, classes = {}) {
        const img = document.getElementById('adherentPhoto');
        const ini = document.getElementById('adherentInitiales');
        if (!img || !ini) return;
        if (d.photo) img.src = d.photo;
        img.classList.toggle('d-none', !d.photo);
        ini.classList.toggle('d-none', !!d.photo);
        ini.textContent = d.nouveau ? '+' : initiales(d.nom);
        ini.style.background = d.nouveau ? '#8a94a3' : couleurSituation(d.situation);
        for (const el of [img, ini]) {
            el.classList.toggle('is-present', !!classes.present);
            el.classList.toggle('is-expire', !!classes.expire);
        }
    }

    const sndLogin  = document.getElementById('snd-login');
    const sndLogout = document.getElementById('snd-logout');
    const sndInvalid = document.getElementById('snd-invalid');

    function playSound(el) {
        if (!el) return;
        try {
            el.muted = false;
            el.volume = 1;
            el.pause();
            el.currentTime = 0;
            el.play().catch(() => { });
        } catch (_) {}
    }

    function playPresenceSound(isPresent, forceInvalid = false) {
        if (forceInvalid) return playSound(sndInvalid);
        playSound(isPresent ? sndLogin : sndLogout);
    }

    // Échappe le texte injecté dans les gabarits HTML générés côté navigateur.
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    // Rejoue une animation CSS (classe retirée puis remise), puis la retire après « duree » ms.
    function animer(el, cls, duree) {
        if (!el) return;
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
        clearTimeout(el._flAnim);
        el._flAnim = setTimeout(() => el.classList.remove(cls), duree);
        // La synchronisation attend la fin de l'animation (elle remplacerait la carte en cours d'animation).
        window._flAnimJusqua = Math.max(window._flAnimJusqua || 0, Date.now() + duree);
    }

    function isInvalidMembershipDateStr(ds) {
        // ds = "YYYY-MM-DD" (date de FIN d'adhésion)
        if (!ds || typeof ds !== 'string') return true;

        const end = new Date(ds + 'T00:00:00');
        if (isNaN(end.getTime())) return true;

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        // invalide si la fin d'adhésion est avant aujourd'hui
        return end < today;
    }

    function getEditForm() {
        return document.getElementById('adherentEditForm') || document.querySelector('#formEditWrapper form');
    }

    // Ligne d'état de l'adhésion dans la fiche (valable / expirée / sans date).
    function majAdhesion(ds) {
        const el = document.getElementById('adherentAdhesion');
        if (!el) return;
        el.classList.remove('d-none', 'is-ok', 'is-ko', 'is-vide');
        const fin = ds ? new Date(ds + 'T00:00:00') : null;
        if (!fin || isNaN(fin.getTime())) {
            el.classList.add('is-vide');
            el.textContent = "Pas de date de fin d'adhésion enregistrée";
            return;
        }
        const date = fin.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
        if (isExpiredDateStr(ds)) {
            el.classList.add('is-ko');
            el.textContent = 'Adhésion expirée depuis le ' + date;
        } else if (fin.getMonth() === 11 && fin.getDate() === 31) {
            // Adhésion à l'année civile (fin au 31 décembre) : rien à signaler, la date n'est montrée que pour les durées précises.
            el.classList.add('d-none');
        } else {
            el.classList.add('is-ok');
            el.textContent = "Adhésion valable jusqu'au " + date;
        }
    }

    function fillPresenceHeaderFromCard(card) {
        document.getElementById('adherentNomTab').textContent = card.dataset.nom || '';
        majFichePhoto(
            { photo: card.dataset.photo || '', nom: card.dataset.nom, situation: card.dataset.situation },
            { present: card.dataset.present === '1', expire: isExpiredDateStr(card.dataset.date) }
        );
        document.getElementById('adherentDom').textContent = card.dataset.dom || '';

        const badge = document.getElementById('adherentBadge');
        if (badge) {
            badge.textContent = card.dataset.situation || '';
            badge.style.setProperty('--sit', couleurSituation(card.dataset.situation));
            badge.classList.toggle('d-none', !card.dataset.situation);
        }

        majAdhesion(card.dataset.date);
    }

    function fillFormFromCard(card) {
        const form = getEditForm();
        if (!form) return;

        form.querySelector('input[name="nom_adh"]').value = card.dataset.nom || '';
        form.querySelector('select[name="situation_adh"]').value = card.dataset.situation || '';
        form.querySelector('input[name="dom_adh"]').value = card.dataset.dom || '';
        if (card.dataset.date) form.querySelector('input[name="date_adh"]').value = card.dataset.date;

        const isCGUCheckbox     = form.querySelector('input[type="checkbox"][name="isCGU"]');
        const isPresentCheckbox = form.querySelector('input[type="checkbox"][name="isPresent"]');
        if (isCGUCheckbox)     isCGUCheckbox.checked     = (card.dataset.cgu === "1");
        if (isPresentCheckbox) isPresentCheckbox.checked = (card.dataset.present === "1");
    }

    function resetFormFieldsToCreateDefaults() {
        const form = getEditForm();
        if (!form) return;

        form.reset();

        const spoof = form.querySelector('input[name="_method"]');
        if (spoof) spoof.remove();

        const sel = form.querySelector('select[name="situation_adh"]'); if (sel) sel.value = 'MDNI';
        const cgu = form.querySelector('input[type="checkbox"][name="isCGU"]'); if (cgu) cgu.checked = false;
        const present = form.querySelector('input[type="checkbox"][name="isPresent"]'); if (present) present.checked = false;
        const pwd = form.querySelector('input[name="admin_password"]'); if (pwd) pwd.value = '';
        const file = form.querySelector('input[type="file"][name="photo_adh"]'); if (file) file.value = '';

        majFichePhoto({ photo: '', nouveau: true });
        const nomTab = document.getElementById('adherentNomTab'); if (nomTab) nomTab.textContent = 'Nouvel adhérent';
        const domTab = document.getElementById('adherentDom'); if (domTab) domTab.textContent = '';
        const badge = document.getElementById('adherentBadge'); if (badge) { badge.textContent = ''; badge.classList.add('d-none'); }
        document.getElementById('adherentAdhesion')?.classList.add('d-none');

        const title = document.getElementById('formModeTitle'); if (title) title.textContent = 'Ajouter un adhérent';
        const label      = document.getElementById('formSubmitLabel');
        const iconEdit   = document.getElementById('iconEdit');
        const iconAdd    = document.getElementById('iconAdd');
        const pwdHelp    = document.getElementById('adminPasswordHelp');

        if (label)     label.textContent = 'Créer';
        if (iconEdit)  iconEdit.classList.add('d-none');
        if (iconAdd)   iconAdd.classList.remove('d-none');
        if (pwdHelp)   pwdHelp.textContent = 'Obligatoire pour valider la création.';
    }

    function setFormToCreateMode() {
        const form = getEditForm();
        if (!form) return;

        form.action = "{{ route('presence.adherents.store') }}";
        document.getElementById('presenceCtas')?.classList.add('d-none');
        document.getElementById('deleteSection')?.classList.add('d-none');

        resetFormFieldsToCreateDefaults();

        const gestionTab = document.getElementById('gestion-tab');
        if (gestionTab) new bootstrap.Tab(gestionTab).show();
    }

    function setFormToEditMode(adherentId) {
        const form = getEditForm();
        if (!form) return;

        if (!form.querySelector('input[name="_method"]')) {
            form.insertAdjacentHTML('afterbegin','<input type="hidden" name="_method" value="PUT">');
        }

        form.action = "{{ route('presence.adherents.update', ['adherent' => '__ID__']) }}".replace('__ID__', adherentId);

        document.getElementById('presenceCtas')?.classList.remove('d-none');
        const suppr = document.getElementById('deleteSection');
        if (suppr) { suppr.classList.remove('d-none'); suppr.open = false; }

        const title = document.getElementById('formModeTitle'); if (title) title.textContent = 'Modifier le profil';
        const label      = document.getElementById('formSubmitLabel');
        const iconEdit   = document.getElementById('iconEdit');
        const iconAdd    = document.getElementById('iconAdd');
        const pwdHelp    = document.getElementById('adminPasswordHelp');

        if (label)     label.textContent = 'Enregistrer';
        if (iconEdit)  iconEdit.classList.remove('d-none');
        if (iconAdd)   iconAdd.classList.add('d-none');
        if (pwdHelp)   pwdHelp.textContent = 'Obligatoire pour valider la modification.';
    }

    function setDeleteAction(adherentId) {
        const deleteForm = document.getElementById('deleteAdherentForm');
        if (deleteForm) {
            deleteForm.action = "{{ route('presence.adherents.destroy', ['adherent' => '__ID__']) }}".replace('__ID__', adherentId);
        }
    }

    // Compteurs des en-têtes de colonnes ; le chiffre rebondit quand il change.
    function majCompteurs() {
        const fixer = (id, val) => {
            const el = document.getElementById(id);
            if (!el || el.textContent === String(val)) return;
            el.textContent = val;
            animer(el, 'fl-rebond', 450);
        };
        const equipe = document.querySelectorAll('#teamContainer .adh-card');
        fixer('flNbEquipe', Array.from(equipe).filter(c => c.dataset.present === '1').length);
        const t = document.getElementById('flTotalEquipe'); if (t) t.textContent = equipe.length;
        const nb = document.querySelectorAll('#presentContainer .adh-card:not(.fl-depart)').length;
        fixer('flNbPresents', nb);
        const lib = document.getElementById('flLibPresents'); if (lib) lib.textContent = nb > 1 ? 'personnes' : 'personne';
    }

    function changerPresence(adherentId, isPresent) {
        fetch(`/adherents/${adherentId}/presence`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ isPresent, source: 'presence_ui' })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                showToast("Erreur : " + (data.message || "changement de présence impossible"), 'danger');
                return;
            }

            const srcEl = document.querySelector(`.adh-card[data-id='${adherentId}']`);
            const wasPresent = srcEl?.dataset?.present === "1";
            const nowPresent = !!isPresent;
            const invalidMembership = isInvalidMembershipDateStr(srcEl?.dataset?.date);

            if (wasPresent !== nowPresent) {
                playPresenceSound(nowPresent, nowPresent && invalidMembership);
            }

            showToast(data.message, 'success');

            let payload = srcEl ? cardDataFromEl(srcEl) : null;
            if (!payload) payload = { id: adherentId, nom:'', situation:'', dom:'', date:'', photo:'', color:'gray' };

            const isMDNI = (payload.situation || '').toUpperCase() === 'MDNI';
            let nouvelleTuile = null;

            if (isPresent) {
                if (!isMDNI && !document.querySelector(`#presentContainer .adh-card[data-id='${adherentId}']`)) {
                    removeFromAbsents(adherentId);
                    nouvelleTuile = addToPresents({ ...payload, present:true });
                }
            } else {
                if (!isMDNI) {
                    removeFromPresents(adherentId, true);
                    addToAbsents({ ...payload, present:false });
                }
            }

            // Met à jour l'état sur toutes les occurrences visibles (équipe + présents)
            document.querySelectorAll(`.adh-card[data-id='${adherentId}']:not(.fl-depart)`).forEach(card => {
                setCardPresentState(card, isPresent); // rouge (prioritaire), vert, ou gris
            });

            // Retrie la colonne équipe (présents en haut)
            sortTeamContainerByPresenceThenName();

            // Animations d'arrivée (tuile qui surgit, ligne d'équipe qui s'illumine)
            if (nowPresent && !wasPresent) {
                if (nouvelleTuile) animer(nouvelleTuile, 'fl-arrivee', 2500);
                if (isMDNI) {
                    const ligne = document.querySelector(`#teamContainer .adh-card[data-id='${adherentId}']`);
                    animer(ligne, 'fl-arrivee', 1500);
                    ligne?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } else {
                    nouvelleTuile?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            }
            majCompteurs();

            const modalEl = document.getElementById('adherentModal');
            bootstrap.Modal.getInstance(modalEl)?.hide();
        })
        .catch(() => showToast("Une erreur est survenue.", 'danger'));
    }

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0`;
        toast.role = 'alert';
        toast.ariaLive = 'assertive';
        toast.ariaAtomic = 'true';
        toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${esc(message)}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto"
            data-bs-dismiss="toast" aria-label="Fermer"></button>
        </div>
        `;
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = 1090;
            document.body.appendChild(container);
        }
        container.appendChild(toast);
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
        new bootstrap.Toast(toast, { delay: 3000 }).show();
    }

    function cardDataFromEl(el) {
        return {
            id: el.dataset.id,
            nom: el.dataset.nom || '',
            situation: el.dataset.situation || '',
            dom: el.dataset.dom || '',
            date: el.dataset.date || '',
            photo: el.dataset.photo || '',
            color: el.dataset.color || 'gray',
            cgu: el.dataset.cgu || '0',
            present: el.dataset.present === '1'
        };
    }

    function isExpiredDateStr(ds) {
        if (!ds) return false;
        const today = new Date(); today.setHours(0,0,0,0);
        const end   = new Date(ds + 'T00:00:00');
        return end.getTime() < today.getTime();
    }

    // Même balisage que resources/views/adherents/partials/presents.blade.php
    function makePresentCardHTML(d) {
        return `
        <div class="fl-tuile adh-card is-present${isExpiredDateStr(d.date) ? ' is-expire' : ''}" role="button" tabindex="0"
            data-id="${esc(d.id)}" data-nom="${esc(d.nom)}" data-situation="${esc(d.situation)}" data-dom="${esc(d.dom)}"
            data-date="${esc(d.date)}" data-photo="${esc(d.photo)}" data-present="1" data-cgu="${esc(d.cgu)}" data-color="${esc(d.color)}">
            <span class="fl-tuile-photo">${avatarHTML(d, 'fl-tuile-img')}</span>
            <span class="fl-tuile-corps">
                <span class="fl-nom">${esc(d.nom)}</span>
                ${d.situation ? `<span class="fl-sit" style="--sit: ${esc(couleurSituation(d.situation))};">${esc(d.situation)}</span>` : ''}
                ${d.dom ? `<span class="fl-sous">${esc(d.dom)}</span>` : ''}
            </span>
        </div>`;
    }

    // Même balisage que resources/views/adherents/partials/absents.blade.php
    function makeAbsentLiHTML(d) {
        const sous = d.situation + (d.dom ? ' · ' + d.dom : '');
        return `
        <li class="fl-absent adh-card" role="button" tabindex="0"
            data-id="${esc(d.id)}" data-nom="${esc(d.nom)}" data-situation="${esc(d.situation)}" data-dom="${esc(d.dom)}"
            data-date="${esc(d.date)}" data-photo="${esc(d.photo)}" data-present="0" data-cgu="${esc(d.cgu)}" data-color="${esc(d.color)}"
            data-searchblob="${esc((d.nom + ' ' + d.situation + ' ' + d.dom).toLowerCase())}">
            ${avatarHTML(d, 'fl-av')}
            <span class="fl-txt">
                <span class="fl-nom">${esc(d.nom)}</span>
                <span class="fl-sous">${esc(sous)}</span>
            </span>
        </li>`;
    }

    function nameSortKey(fullName = '') {
        const s = String(fullName || '');
        const m = s.match(/[A-ZÀÂÄÇÉÈÊËÎÏÔÖÙÛÜŸÆŒ' -]{2,}$/u);
        const base = (m ? m[0] : s).trim();
        try {
            return base.normalize('NFD').replace(/\p{Diacritic}/gu,'').toLowerCase();
        } catch {
            return base.normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase();
        }
    }

    // Lettre de rubrique (comme App\Support\NomsAdherents::lettre()).
    function lettreRubrique(nom) {
        const c = nameSortKey(nom).charAt(0).toUpperCase();
        return /^[A-Z]$/.test(c) ? c : '#';
    }

    // Tiroir : trie les adhérents et (re)pose une rubrique par première lettre, seulement pour les lignes visibles (recherche).
    function regrouperAbsents() {
        const list = document.getElementById('absentsList');
        if (!list) return;
        list.querySelectorAll('.fl-lettre').forEach(n => n.remove());
        const cards = Array.from(list.querySelectorAll('.adh-card'));
        cards.sort((a, b) => nameSortKey(a.dataset.nom || '').localeCompare(nameSortKey(b.dataset.nom || ''), 'fr', { sensitivity: 'base' }));
        cards.forEach(c => list.appendChild(c));
        let prec = null;
        cards.forEach(c => {
            if (c.classList.contains('d-none')) return;
            const l = lettreRubrique(c.dataset.nom || '');
            if (l === prec) return;
            const h = document.createElement('li');
            h.className = 'fl-lettre';
            h.setAttribute('aria-hidden', 'true');
            h.textContent = l;
            list.insertBefore(h, c);
            prec = l;
        });
    }

    function sortTeamContainerByPresenceThenName() {
        const container = document.getElementById('teamContainer');
        if (!container) return;

        const items = Array.from(container.querySelectorAll('.adh-card'));
        items.sort((a, b) => {
            const ap = a.dataset.present === '1' ? 0 : 1; // présents d'abord
            const bp = b.dataset.present === '1' ? 0 : 1;
            if (ap !== bp) return ap - bp;

            return nameSortKey(a.dataset.nom || '')
                .localeCompare(nameSortKey(b.dataset.nom || ''), 'fr', { sensitivity: 'base' });
        });
        items.forEach(it => container.appendChild(it));
    }

    // État visuel d'une carte : présent (vert) / absent (gris), adhésion expirée (rouge, prioritaire).
    function setCardPresentState(cardEl, isPresent) {
        cardEl.dataset.present = isPresent ? "1" : "0";
        cardEl.classList.toggle('is-present', !!isPresent);
        cardEl.classList.toggle('is-expire', isExpiredDateStr(cardEl.dataset.date));
    }

    function insertSortedChild(container, newEl, selectorForSiblings, getKey) {
        const newKey = getKey(newEl);
        const siblings = Array.from(container.querySelectorAll(selectorForSiblings));
        const target = siblings.find(el => getKey(el).localeCompare(newKey, 'fr', { sensitivity: 'base' }) > 0);
        if (target) container.insertBefore(newEl, target);
        else container.appendChild(newEl);
    }

    function htmlToElement(html) {
        const tpl = document.createElement('template');
        tpl.innerHTML = html.trim();
        return tpl.content.firstElementChild;
    }

    // Retire une tuile des présents ; avec « anime », elle se rétracte d'abord.
    function removeFromPresents(id, anime = false) {
        document.querySelectorAll(`#presentContainer .adh-card[data-id="${id}"]`).forEach(n => {
            if (!anime || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { n.remove(); return; }
            n.classList.add('fl-depart');
            window._flAnimJusqua = Math.max(window._flAnimJusqua || 0, Date.now() + 350);
            setTimeout(() => { n.remove(); majCompteurs(); }, 300);
        });
    }

    function removeFromAbsents(id) {
        document.querySelectorAll(`#absentsList .adh-card[data-id="${id}"]`).forEach(n => n.remove());
        regrouperAbsents();
    }

    function addToPresents(data) {
        const wrap = document.getElementById('presentContainer');
        const el = htmlToElement(makePresentCardHTML(data));
        insertSortedChild(wrap, el, '.adh-card', (node) => nameSortKey(node.dataset.nom || ''));
        return el;
    }

    function addToAbsents(data) {
        const list = document.getElementById('absentsList');
        list.querySelector('.fl-absent-vide')?.remove();
        const el = htmlToElement(makeAbsentLiHTML(data));
        insertSortedChild(list, el, '.adh-card', (node) => nameSortKey(node.dataset.nom || ''));

        const meta = document.getElementById('absentsMeta');
        if (meta) {
            const count = document.querySelectorAll('#absentsList .adh-card').length;
            meta.textContent = `${count} adhérent(s)`;
        }

        const searchEl = document.getElementById('absentsSearch');
        if (searchEl && searchEl.value.trim() !== '') {
            const q = searchEl.value.trim().toLowerCase();
            const blob = (el.getAttribute('data-searchblob') || '').toLowerCase();
            el.classList.toggle('d-none', !blob.includes(q));
        }
        regrouperAbsents();
    }

    function closeOffcanvasThen(cb) {
        const ocEl = document.getElementById('offcanvasAbsents');
        if (!ocEl) { cb && cb(); return; }

        if (_ocBusy) return;            // évite les appels concurrents
        _ocBusy = true;

        const ocIns = bootstrap.Offcanvas.getOrCreateInstance(ocEl);

        const runCb = () => {
            setTimeout(() => {            // laisse le temps au focus-trap de se libérer
            try { cb && cb(); } finally { _ocBusy = false; }
            }, 20);
        };

        if (_ocPendingOnce) {
            ocEl.removeEventListener('hidden.bs.offcanvas', _ocPendingOnce);
            _ocPendingOnce = null;
        }

        if (ocEl.classList.contains('show')) {
            _ocPendingOnce = function onHiddenOnce() {
            ocEl.removeEventListener('hidden.bs.offcanvas', onHiddenOnce);
            _ocPendingOnce = null;
            runCb();
            };
            ocEl.addEventListener('hidden.bs.offcanvas', _ocPendingOnce, { once: true });
            ocIns.hide();
        } else {
            runCb();
        }
    }

    function openAdherentModalFromCard(card){
        currentAdherentId = card.dataset.id;
        fillPresenceHeaderFromCard(card);
        fillFormFromCard(card);
        setFormToEditMode(currentAdherentId);
        setDeleteAction(currentAdherentId);

        const modalEl = document.getElementById('adherentModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        const presenceTabTrigger = modalEl.querySelector('[data-bs-toggle="tab"][data-bs-target="#tab-presence"]')
                                || document.getElementById('presence-tab');
        if (presenceTabTrigger) new bootstrap.Tab(presenceTabTrigger).show();
    }

    function resetAllLocally() {
        // snapshot des tuiles présentes AVANT modif (on déplacera ces éléments non-MDNI)
        const presentCards = Array.from(document.querySelectorAll('#presentContainer .adh-card'));

        // 1) tout le monde à absent côté UI
        document.querySelectorAll('.adh-card').forEach(card => setCardPresentState(card, false));

        // 2) déplacer les non-MDNI hors de la grille Présents vers la liste Absents
        presentCards.forEach(card => {
            const d = cardDataFromEl(card);
            const isMDNI = (d.situation || '').toUpperCase() === 'MDNI';
            if (isMDNI) return;

            removeFromPresents(d.id, true);
            addToAbsents({ ...d, present: false });
        });

        sortTeamContainerByPresenceThenName();
        majCompteurs();
    }

    // Périodes d'export : le <select> caché reste la source ; il est présenté en pastilles.
    function renderStatsPills() {
        const sel = document.getElementById('statsPeriod');
        const box = document.getElementById('statsPills');
        if (!sel || !box) return;
        box.innerHTML = '';
        const pastille = (opt) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'fl-pastille' + (opt.value === sel.value ? ' on' : '');
            b.textContent = opt.textContent;
            b.setAttribute('aria-pressed', opt.value === sel.value ? 'true' : 'false');
            b.addEventListener('click', () => {
                sel.value = opt.value;
                box.querySelectorAll('.fl-pastille').forEach(x => { x.classList.remove('on'); x.setAttribute('aria-pressed', 'false'); });
                b.classList.add('on');
                b.setAttribute('aria-pressed', 'true');
            });
            box.appendChild(b);
        };
        Array.from(sel.children).forEach(n => {
            if (n.tagName === 'OPTGROUP') {
                const t = document.createElement('div');
                t.className = 'fl-pastilles-groupe';
                t.textContent = n.label;
                box.appendChild(t);
                Array.from(n.children).forEach(pastille);
            } else {
                pastille(n);
            }
        });
    }

    async function loadStatsPeriods() {
        const sel = document.getElementById('statsPeriod');
        if (!sel) return;

        // Nettoyage des anciennes options dynamiques (mois & années)
        Array.from(sel.querySelectorAll('option[data-dynamic="1"], optgroup[data-dynamic="1"]')).forEach(n => n.remove());

        try {
            const r = await fetch("{{ route('presence.stats.periods') }}", { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
            const data = await r.json();

            if (!data.success) throw new Error('Chargement des périodes impossible.');

            const months = data.months || [];
            const years  = data.years  || [];

            if (months.length) {
            const og = document.createElement('optgroup');
            og.label = 'Mois disponibles';
            og.setAttribute('data-dynamic','1');

            months.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.key;        // "YYYY-MM"
                opt.textContent = p.label; // "Octobre 2025"
                opt.setAttribute('data-dynamic','1');
                og.appendChild(opt);
            });
            sel.appendChild(og);
            }

            if (years.length) {
                const og = document.createElement('optgroup');
                og.label = 'Années disponibles';
                og.setAttribute('data-dynamic','1');

                years.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.key;         // "YYYY"
                    opt.textContent = p.label; // "Année 2025"
                    opt.setAttribute('data-dynamic','1');
                    og.appendChild(opt);
                });
                sel.appendChild(og);
            }
        } catch (e) {
            showToast(e.message || 'Erreur lors du chargement des périodes.', 'danger');
        } finally {
            renderStatsPills();
        }
    }

    let signaturePad = null;
    let adherentsSignature = [];

    function resizeSignatureCanvas() {
        const canvas = document.getElementById('signatureCanvas');
        if (!canvas || !signaturePad) return;

        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);

        signaturePad.clear();
    }

    async function loadSignatureAdherents() {
        const select = document.getElementById('signatureAdherentId');
        if (!select) return;

        const response = await fetch("{{ route('reglement.adherentsCurrentYear') }}");
        adherentsSignature = await response.json();

        renderSignatureAdherents('');
    }

    function renderSignatureAdherents(search) {
        const select = document.getElementById('signatureAdherentId');
        const q = search.toLowerCase();

        const filtered = adherentsSignature.filter(a =>
            a.nom_adh.toLowerCase().includes(q)
        );

        select.innerHTML = '';

        filtered.forEach(a => {
            const option = document.createElement('option');
            option.value = a.id;
            option.textContent = a.nom_adh;
            select.appendChild(option);
        });
    }

    // Horloge de la barre (heure et date en français), mise à jour chaque seconde utile.
    (function horloge() {
        const h = document.getElementById('flHeure');
        const d = document.getElementById('flDate');
        const maj = () => {
            const now = new Date();
            if (h) h.textContent = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            if (d) d.textContent = now.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
        };
        maj();
        setInterval(maj, 15000);
    })();

    /* ------------------ init (un seul DOMContentLoaded) ------------------ */
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('btnSignatureReglement')?.addEventListener('click', async () => {
            const modalEl = document.getElementById('signatureReglementModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

            modal.show();
            await loadSignatureAdherents();
        });

        document.getElementById('signatureReglementModal')?.addEventListener('shown.bs.modal', async () => {
            if (!window.SignaturePad) {
                await new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/signature_pad@4/dist/signature_pad.umd.min.js';
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            }

            const canvas = document.getElementById('signatureCanvas');
            signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgb(255,255,255)',
            });

            resizeSignatureCanvas();
        });

        document.getElementById('signatureAdherentSearch')?.addEventListener('input', e => {
            renderSignatureAdherents(e.target.value);
        });

        document.getElementById('clearSignature')?.addEventListener('click', () => {
            signaturePad?.clear();
        });

        document.getElementById('signatureReglementForm')?.addEventListener('submit', async e => {
            e.preventDefault();

            const form = e.currentTarget;
            const btn = form.querySelector('button[type="submit"]');

            if (!signaturePad || signaturePad.isEmpty()) {
                showToast('La signature est obligatoire.', 'danger');
                return;
            }

            document.getElementById('signatureInput').value = signaturePad.toDataURL('image/png');

            btn.disabled = true;

            try {
                const response = await fetch("{{ route('reglement.signature') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: new FormData(form),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Erreur lors de la signature.');
                }

                showToast(data.message, 'success');

                form.reset();
                signaturePad.clear();

                bootstrap.Modal.getInstance(
                    document.getElementById('signatureReglementModal')
                )?.hide();

            } catch (error) {
                showToast(error.message, 'danger');
            } finally {
                btn.disabled = false;
            }
        });

        const searchEl = document.getElementById('absentsSearch');
        const listEl   = document.getElementById('absentsList');
        const metaEl   = document.getElementById('absentsMeta');

        if (searchEl && listEl) {

            const applyFilter = () => {
                const q = (searchEl.value || '').trim().toLowerCase();
                let shown = 0;
                listEl.querySelectorAll('.adh-card').forEach(li => {
                    const hay = li.getAttribute('data-searchblob') || '';
                    const ok = !q || hay.includes(q);
                    li.classList.toggle('d-none', !ok);
                    if (ok) shown++;
                });
                if (metaEl) metaEl.textContent = `${shown} adhérent(s)`;
                regrouperAbsents();
            };

            searchEl.addEventListener('input', applyFilter);

            document.getElementById('offcanvasAbsents')
                ?.addEventListener('shown.bs.offcanvas', () => {
                    searchEl.value = '';
                    applyFilter();
                    setTimeout(() => searchEl.focus(), 100);
            });

            // Ouvrir une fiche : clic, ou Entrée / Espace sur une carte (cartes focalisables au clavier).
            const ouvrirDepuis = (conteneurId) => {
                const ct = document.getElementById(conteneurId);
                if (!ct) return;
                ct.addEventListener('click', (e) => {
                    const card = e.target.closest('.adh-card');
                    if (!card || card.classList.contains('fl-depart')) return;
                    closeOffcanvasThen(() => openAdherentModalFromCard(card));
                });
                ct.addEventListener('keydown', (e) => {
                    if (e.key !== 'Enter' && e.key !== ' ') return;
                    const card = e.target.closest('.adh-card');
                    if (!card) return;
                    e.preventDefault();
                    closeOffcanvasThen(() => openAdherentModalFromCard(card));
                });
            };
            ouvrirDepuis('teamContainer');
            ouvrirDepuis('presentContainer');
            ouvrirDepuis('absentsList');

            document.getElementById('btnAddAdherent')?.addEventListener('click', () => {
                closeOffcanvasThen(() => {
                    currentAdherentId = null;
                    setFormToCreateMode();
                    const modalEl = document.getElementById('adherentModal');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                });
            });

            document.getElementById('offcanvasAbsents')?.addEventListener('hidden.bs.offcanvas', () => {
                const searchEl = document.getElementById('absentsSearch');
                if (searchEl) {
                    searchEl.value = '';
                    const evt = new Event('input');
                    searchEl.dispatchEvent(evt);
                }
            });

            document.getElementById('btnResetAll')?.addEventListener('click', () => {
                // Rappelle combien de personnes sont actuellement sur place.
                const nb = document.querySelectorAll('#presentContainer .adh-card, #teamContainer .adh-card[data-present="1"]').length;
                const txt = document.getElementById('resetNbTexte');
                if (txt) txt.textContent = nb ? `, y compris ${nb === 1 ? 'la personne actuellement sur place' : 'les ' + nb + ' personnes actuellement sur place'}` : '';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('resetModal')).show();
            });

            document.getElementById('resetForm')?.addEventListener('submit', (e) => {
                e.preventDefault();
                const form = e.currentTarget;
                const pwd  = form.querySelector('input[name="admin_password"]').value.trim();
                if (!pwd) return;

                fetch("{{ route('presence.reset') }}", {
                    method: 'POST',
                    headers: {
                    'Content-Type':'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ admin_password: pwd })
                })
                .then(async (r) => {
                    const data = await r.json().catch(() => ({}));
                    if (!r.ok || !data.success) {
                    throw new Error(data.message || 'Échec du reset.');
                    }
                    return data;
                })
                .then((data) => {
                    // maj immédiate du front
                    resetAllLocally();
                    showToast(data.message || 'Reset effectué.', 'success');

                    // ferme et nettoie la modale
                    const modalEl = document.getElementById('resetModal');
                    form.reset();
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                })
                .catch((err) => {
                    showToast(err.message || 'Une erreur est survenue.', 'danger');
                });
            });

            document.getElementById('btnOpenAbsents')?.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const ocEl = document.getElementById('offcanvasAbsents');
                if (!ocEl) return;
                const ocIns = bootstrap.Offcanvas.getOrCreateInstance(ocEl);
                if (!ocEl.classList.contains('show')) {
                    ocIns.show();
                }
            });

            document.getElementById('btnStats')?.addEventListener('click', () => {
                const modalEl = document.getElementById('statsModal');
                const m = bootstrap.Modal.getOrCreateInstance(modalEl);

                // valeurs par défaut à l’ouverture
                document.getElementById('statsPeriod').value = 'all';
                document.getElementById('statsEmail').value = '';
                document.getElementById('statsAdminPassword').value = '';
                renderStatsPills();

                m.show();
                loadStatsPeriods();
            });

            document.getElementById('statsForm')?.addEventListener('submit', async (e) => {
                e.preventDefault();

                const form = e.currentTarget;               // capture la ref du <form> tout de suite
                if (!form) return;

                const period = document.getElementById('statsPeriod').value;
                const recipient = document.getElementById('statsEmail').value.trim();
                const admin_password = document.getElementById('statsAdminPassword').value;

                const btn = form.querySelector('button[type="submit"]');
                btn?.setAttribute('disabled', 'disabled');

                try {
                    const r = await fetch("{{ route('presence.stats.export') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type':'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ period, recipient, admin_password })
                    });

                    const data = await r.json().catch(() => ({}));
                    if (!r.ok || !data.success) {
                    throw new Error(data.message || 'Échec de l’export.');
                    }

                    showToast(data.message || 'Export lancé avec succès.', 'success');

                    // Réinitialiser AVANT de cacher la modale (évite les refs nulles)
                    form.reset();

                    const modalEl = document.getElementById('statsModal');
                    bootstrap.Modal.getInstance(modalEl)?.hide();

                } catch (err) {
                    showToast(err.message || 'Une erreur est survenue.', 'danger');
                } finally {
                    btn?.removeAttribute('disabled');
                }
            });

            const grid = document.getElementById('presentContainer');
            if (grid) {
                const items = Array.from(grid.querySelectorAll('.adh-card'));
                items.sort((a,b) => nameSortKey(a.dataset.nom).localeCompare(nameSortKey(b.dataset.nom), 'fr', { sensitivity:'base' }));
                items.forEach(it => grid.appendChild(it));
            }

            regrouperAbsents();

            sortTeamContainerByPresenceThenName();
        }
    });

    (function () {
        const SYNC_MS = 60000; // 60 s
        let lastSig = null;
        let syncing = false;

        async function fetchJSON(url) {
            const r = await fetch(url, { cache: 'no-store' });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        }

        function sortContainerByName(container, itemSelector) {
            if (!container) return;
            const items = Array.from(container.querySelectorAll(itemSelector));
            items.sort((a,b) => nameSortKey(a.dataset.nom || '')
            .localeCompare(nameSortKey(b.dataset.nom || ''), 'fr', { sensitivity:'base' }));
            items.forEach(it => container.appendChild(it));
        }

        function applyCurrentSearchFilter() {
            const searchEl = document.getElementById('absentsSearch');
            const listEl   = document.getElementById('absentsList');
            const metaEl   = document.getElementById('absentsMeta');
            if (!searchEl || !listEl) return;

            const q = (searchEl.value || '').trim().toLowerCase();
            let shown = 0;
            listEl.querySelectorAll('.adh-card').forEach(li => {
            const hay = (li.getAttribute('data-searchblob') || '').toLowerCase();
            const ok = !q || hay.includes(q);
            li.classList.toggle('d-none', !ok);
            if (ok) shown++;
            });
            if (metaEl) metaEl.textContent = `${shown} adhérent(s)`;
            regrouperAbsents();
        }

        async function replacePartials() {
            const data = await fetchJSON('{{ route('presence.partials') }}');

            const teamCt    = document.getElementById('teamContainer');
            const presentCt = document.getElementById('presentContainer');
            const absList   = document.getElementById('absentsList');

            // préserver scroll du tiroir
            const prevScroll = absList ? absList.scrollTop : 0;

            if (teamCt && typeof data.team === 'string')      teamCt.innerHTML = data.team;
            if (presentCt && typeof data.presents === 'string') {
                const vide = presentCt.querySelector('.fl-vide');
                presentCt.innerHTML = data.presents;
                if (vide) presentCt.prepend(vide);
            }
            if (absList && typeof data.absents === 'string')  absList.innerHTML = data.absents;

            // tri alpha
            sortTeamContainerByPresenceThenName();
            sortContainerByName(presentCt, '.adh-card');
            regrouperAbsents();

            // maj compteurs + filtre saisi
            applyCurrentSearchFilter();
            majCompteurs();

            if (absList) absList.scrollTop = prevScroll;
        }

        function offcanvasOpen() {
            const oc = document.getElementById('offcanvasAbsents');
            return !!oc && oc.classList.contains('show');
        }

        async function poll() {
            if (syncing || document.hidden) return;
            const attente = (window._flAnimJusqua || 0) - Date.now();
            if (attente > 0) { setTimeout(poll, attente + 100); return; }
            syncing = true;
            try {
            const v = await fetchJSON('{{ route('sync.version', ['scope' => 'presence']) }}');
            const sig = v?.presence?.sig || null;

            if (sig && sig !== lastSig) {
                // ne maj que si aucune modale/tiroir ouverts (évite les conflits focus)
                if (!document.body.classList.contains('modal-open') && !offcanvasOpen()) {
                await replacePartials();
                lastSig = sig;
                }
                // sinon: on attend le prochain tour (pour ne pas perdre la mise à jour)
            }
            } catch (e) {
            console.debug('presence sync error:', e);
            } finally {
            syncing = false;
            }
        }

        // relancer juste après fermeture modale/tiroir pour rattraper une MAJ
        document.getElementById('adherentModal')
            ?.addEventListener('hidden.bs.modal', () => setTimeout(poll, 150));
        document.getElementById('offcanvasAbsents')
            ?.addEventListener('hidden.bs.offcanvas', () => setTimeout(poll, 150));

        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });

        setInterval(poll, SYNC_MS);
        poll(); // premier tir
    })();

</script>

<script>
    // Plein écran du Floppy Là. Le navigateur n'autorise le plein écran qu'à la suite d'un geste de l'utilisateur :
    // après 15 s sans interaction hors plein écran, on affiche un avis et la prochaine action (toucher, clic, touche) le rétablit.
    (() => {
        const DELAI_MS = 15000;
        const avis = document.getElementById('fl-plein-ecran');
        const racine = document.documentElement;
        if (!avis || !racine.requestFullscreen) return;

        let minuteur = null;
        let arme = false;

        // Plein écran de la page (API) ou du navigateur (F11 : la fenêtre occupe tout l'écran).
        const enPleinEcran = () => !!document.fullscreenElement
            || (window.innerHeight >= screen.height - 1 && window.innerWidth >= screen.width - 1);

        function desarmer() {
            arme = false;
            avis.hidden = true;
        }

        function relancer() {
            clearTimeout(minuteur);
            minuteur = setTimeout(() => {
                if (!document.hidden && !enPleinEcran()) { arme = true; avis.hidden = false; }
            }, DELAI_MS);
        }

        function surGeste(e) {
            // Échap / F11 : l'utilisateur veut quitter ou gère lui-même le plein écran.
            if (arme && !(e.type === 'keydown' && (e.key === 'Escape' || e.key === 'F11')) && !enPleinEcran()) {
                racine.requestFullscreen().catch(() => {});
            }
            desarmer();
            relancer();
        }

        // pointerup et keydown donnent au navigateur l'« activation utilisateur » requise (souris comme écran tactile).
        document.addEventListener('pointerup', surGeste, true);
        document.addEventListener('keydown', surGeste, true);
        ['pointermove', 'wheel'].forEach(t => document.addEventListener(t, () => { if (!arme) relancer(); }, { capture: true, passive: true }));
        document.addEventListener('fullscreenchange', () => { desarmer(); relancer(); });
        window.addEventListener('resize', () => { if (enPleinEcran()) desarmer(); relancer(); });
        document.addEventListener('visibilitychange', () => { if (!document.hidden) relancer(); });

        relancer();
    })();
</script>
