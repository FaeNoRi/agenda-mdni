{{--
    Thème du site (saisons) : « Automatique » suit la saison (Noël du 1er décembre au 6 janvier), « Classique » ne la suit
    jamais. Habillage de la saison : complet, sans les animations, ou discret. Appliqué tout de suite et enregistré
    (POST /user/saison). Variables : $user.
--}}
@php
    $themeSaison = in_array($user->theme_saison, \App\Support\Saison::THEMES, true) ? $user->theme_saison : 'auto';
    $habillageSaison = in_array($user->habillage_saison, \App\Support\Saison::HABILLAGES, true) ? $user->habillage_saison : 'complet';
    $noelEnCours = \App\Support\Saison::noelActif();

    $themes = [
        'auto' => ['Automatique', 'Les couleurs et le décor de la saison en cours (Noël), puis votre couleur habituelle.'],
        'classique' => ['Classique', "Votre couleur habituelle, sans décor, toute l'année. Le calendrier de l'avent reste accessible."],
    ];
    $habillages = [
        'complet' => ['Complet', 'Rouge, vert et blanc, guirlande, boules qui se balancent, neige qui tombe et sapin en bas de page.'],
        'fixe' => ['Sans les animations', 'Les couleurs et tout le décor, mais immobile : ni neige qui tombe, ni scintillement.'],
        'discret' => ['Couleurs seulement', "Le rouge, le vert et le blanc de Noël, sans autre décor que le bouton du calendrier."],
    ];
@endphp

<style>
    .ps-groupe { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .ps-groupe--deux { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ps-choix { display: flex; flex-direction: column; gap: 6px; min-height: 96px; padding: 14px 16px; border: 2px solid var(--c-bord); border-radius: 14px;
                background: var(--c-surface); color: var(--c-text); text-align: left; cursor: pointer; transition: border-color .15s, background .15s; }
    .ps-choix:hover { border-color: color-mix(in srgb, var(--tblr-primary) 55%, var(--c-bord)); }
    .ps-choix:focus-visible { outline: 3px solid color-mix(in srgb, var(--tblr-primary) 40%, transparent); outline-offset: 2px; }
    .ps-choix[aria-pressed="true"] { border-color: var(--tblr-primary); background: color-mix(in srgb, var(--tblr-primary) 9%, var(--c-surface)); }
    .ps-choix-titre { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 15px; font-weight: 700; }
    .ps-choix-titre svg { flex: none; opacity: 0; color: var(--tblr-primary); }
    html[data-bs-theme="dark"] .ps-choix-titre svg { color: var(--c-accent); }
    .ps-choix[aria-pressed="true"] .ps-choix-titre svg { opacity: 1; }
    .ps-choix-texte { font-size: 13px; line-height: 1.4; color: var(--c-muted); }
    .ps-sous-titre { margin: 20px 0 10px; font-size: 14px; font-weight: 700; color: var(--c-text); }
    .ps-habillage[data-inactif] .ps-choix { opacity: .5; }
    .ps-etat-saison { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600;
                      background: color-mix(in srgb, #2f9e44 14%, var(--c-surface)); color: var(--c-text); }
    @media (max-width: 760px) { .ps-groupe, .ps-groupe--deux { grid-template-columns: 1fr; } }
</style>

<header>
    <h2 class="text-lg font-medium text-gray-900">Thème du site</h2>
    <p class="pf-sous" style="margin-top: 4px;">
        Pendant les fêtes (du 1er décembre au 6 janvier), le site passe en rouge, vert et blanc et s'habille de guirlandes, de neige
        et d'un sapin pour tout le monde. Vous pouvez garder votre couleur habituelle, ou choisir jusqu'où va l'habillage.
    </p>
</header>

<span class="ps-etat-saison">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 2v20M3.3 7l17.4 10M3.3 17l17.4-10"/></svg>
    {{ $noelEnCours ? 'En ce moment : la saison de Noël' : 'Prochaine saison : Noël, à partir du 1er décembre' }}
</span>

@php $coche = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>'; @endphp

<div class="ps-groupe ps-groupe--deux" role="group" aria-label="Thème du site">
    @foreach($themes as $cle => [$titre, $texte])
        <button type="button" class="ps-choix" data-theme-saison="{{ $cle }}" aria-pressed="{{ $themeSaison === $cle ? 'true' : 'false' }}">
            <span class="ps-choix-titre">{{ $titre }}{!! $coche !!}</span>
            <span class="ps-choix-texte">{{ $texte }}</span>
        </button>
    @endforeach
</div>

<div class="ps-habillage" id="psHabillage" @if($themeSaison === 'classique') data-inactif @endif>
    <div class="ps-sous-titre">Habillage de la saison</div>
    <div class="ps-groupe" role="group" aria-label="Habillage de la saison">
        @foreach($habillages as $cle => [$titre, $texte])
            <button type="button" class="ps-choix" data-habillage-saison="{{ $cle }}" aria-pressed="{{ $habillageSaison === $cle ? 'true' : 'false' }}">
                <span class="ps-choix-titre">{{ $titre }}{!! $coche !!}</span>
                <span class="ps-choix-texte">{{ $texte }}</span>
            </button>
        @endforeach
    </div>
</div>

<div style="margin-top: 10px; min-height: 20px;"><span class="pf-etat" id="psEtat" role="status" style="margin-left: 0;"></span></div>

<script>
(function () {
    const html = document.documentElement;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const etat = document.getElementById('psEtat');
    const blocHabillage = document.getElementById('psHabillage');
    const themes = [...document.querySelectorAll('[data-theme-saison]')];
    const habillages = [...document.querySelectorAll('[data-habillage-saison]')];
    let enregistre = { theme_saison: @json($themeSaison), habillage_saison: @json($habillageSaison) };

    function afficher(choix) {
        themes.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.themeSaison === choix.theme_saison)));
        habillages.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.habillageSaison === choix.habillage_saison)));
        blocHabillage.toggleAttribute('data-inactif', choix.theme_saison === 'classique');
        // Le décor n'existe qu'en période de Noël (attribut posé par le serveur) : on le met à jour en direct.
        if (html.hasAttribute('data-noel')) {
            html.setAttribute('data-noel', choix.theme_saison === 'classique' ? 'off' : choix.habillage_saison);
        }
    }

    async function choisir(modif) {
        const choix = Object.assign({}, enregistre, modif);
        if (choix.theme_saison === enregistre.theme_saison && choix.habillage_saison === enregistre.habillage_saison) return;
        const precedent = enregistre;
        afficher(choix);
        etat.textContent = 'Enregistrement…';
        try {
            const r = await fetch('/user/saison', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(choix),
            });
            if (!r.ok) throw new Error(r.status);
            enregistre = choix;
            etat.textContent = 'Thème enregistré.';
        } catch (e) {
            afficher(precedent);
            etat.textContent = 'Impossible d’enregistrer, réessayez.';
        }
    }

    themes.forEach((b) => b.addEventListener('click', () => choisir({ theme_saison: b.dataset.themeSaison })));
    // Choisir un habillage repasse en « Automatique » : sinon le choix n'aurait aucun effet.
    habillages.forEach((b) => b.addEventListener('click', () => choisir({ theme_saison: 'auto', habillage_saison: b.dataset.habillageSaison })));
})();
</script>
