{{--
    Thème du site (saisons) : « Automatique » suit la saison en cours, « Classique » ne la suit jamais, un pin's remet le
    thème d'une saison (config/saisons.php) quand on veut. Pin's coloré = thème appliqué ; cadenas = allumé par « Automatique ».
    Habillage de la saison : complet, sans les animations, ou discret. Appliqué tout de suite et enregistré (POST /user/saison). Variables : $user.
--}}
@php
    $themeSaison = in_array($user->theme_saison, \App\Support\Saison::choixPossibles(), true) ? $user->theme_saison : 'auto';
    $habillageSaison = in_array($user->habillage_saison, \App\Support\Saison::HABILLAGES, true) ? $user->habillage_saison : 'complet';
    $pins = \App\Support\Saison::pins();
    $enCours = \App\Support\Saison::enCours();
    $appliquee = \App\Support\Saison::appliquee($user);

    $themes = [
        'auto' => ['Automatique', "Le thème de la saison en cours quand il y en a une, sinon votre couleur habituelle."],
        'classique' => ['Classique', "Votre couleur habituelle, sans habillage, toute l'année. Les contenus de saison restent accessibles."],
    ];
    $habillages = [
        'complet' => ['Complet', 'Les couleurs de la saison, son décor et ses animations.'],
        'fixe' => ['Sans les animations', 'Les couleurs et le décor de la saison, sans rien qui bouge.'],
        'discret' => ['Couleurs seulement', 'Les couleurs de la saison, sans décor ni animation.'],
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
    .ps-sous-titre small { margin-left: 6px; font-size: 13px; font-weight: 400; color: var(--c-muted); }
    .ps-pins { display: flex; flex-wrap: wrap; gap: 10px; }
    .ps-pin { width: 92px; padding: 4px; border: 0; background: none; color: var(--c-muted); font-size: 12.5px; line-height: 1.3; text-align: center; cursor: pointer; }
    .ps-pin-rond { display: block; position: relative; width: 64px; height: 64px; margin: 0 auto 7px; border-radius: 50%; }
    .ps-pin-rond > svg { display: block; width: 64px; height: 64px; border-radius: 50%; filter: grayscale(1); opacity: .45; transition: filter .2s, opacity .2s; }
    .ps-pin:hover .ps-pin-rond > svg { opacity: .7; }
    .ps-pin:focus-visible { outline: none; }
    .ps-pin:focus-visible .ps-pin-rond { outline: 3px solid color-mix(in srgb, var(--tblr-primary) 55%, transparent); outline-offset: 3px; }
    .ps-pin[aria-pressed="true"] { color: var(--c-text); font-weight: 600; }
    .ps-pin[aria-pressed="true"] .ps-pin-rond > svg { filter: none; opacity: 1; }
    .ps-pin-cadenas { display: none; position: absolute; right: -5px; bottom: -3px; width: 24px; height: 24px; border-radius: 50%; background: #343a40; color: #fff; box-shadow: 0 0 0 2px var(--c-surface); }
    html[data-bs-theme="dark"] .ps-pin-cadenas { background: #5c6673; }
    .ps-pin[data-verrou], .ps-pin--avenir { cursor: default; }
    .ps-pin--avenir .ps-pin-rond { border: 2px dashed color-mix(in srgb, var(--c-muted) 60%, transparent); }
    .ps-pin[data-verrou] .ps-pin-cadenas { display: grid; place-items: center; }
    @media (max-width: 760px) { .ps-sous-titre small { display: block; margin: 2px 0 0; } }
    @media (max-width: 760px) { .ps-groupe, .ps-groupe--deux { grid-template-columns: 1fr; } }
</style>

<header>
    <h2 class="text-lg font-medium text-gray-900">Thème du site</h2>
    <p class="pf-sous" style="margin-top: 4px;">
        À certaines périodes de l'année, le site change d'habillage pour tout le monde : couleurs, décor et petites animations de saison.
        Vous pouvez garder votre couleur habituelle, ou choisir jusqu'où va l'habillage.
    </p>
</header>

<span class="ps-etat-saison">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 2v20M3.3 7l17.4 10M3.3 17l17.4-10"/></svg>
    {{ $enCours ? 'En ce moment : ' . $pins[$enCours]['nom'] : 'Aucune saison en cours' }}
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

@if($pins)
    <div class="ps-sous-titre">Thèmes saisonniers <small>Les anciens thèmes saisonniers, applicables quand vous voulez</small></div>
    <div class="ps-pins" role="group" aria-label="Thèmes saisonniers">
        @foreach($pins as $cle => $pin)
            <button type="button" class="ps-pin" data-pin="{{ $cle }}" aria-pressed="{{ $appliquee === $cle ? 'true' : 'false' }}"
                    @if($themeSaison === 'auto' && $enCours === $cle) data-verrou title="Allumé par « Automatique »" @endif>
                <span class="ps-pin-rond">
                    @include($pin['pins'])
                    <span class="ps-pin-cadenas"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/></svg></span>
                </span>
                {{ $pin['nom'] }}
            </button>
        @endforeach
        {{-- Emplacement vide : d'autres thèmes viendront s'ajouter ici. --}}
        <div class="ps-pin ps-pin--avenir"><span class="ps-pin-rond"></span>À venir…</div>
    </div>
@endif

<div class="ps-habillage" id="psHabillage" @if($appliquee === null) data-inactif @endif>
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
    const pins = [...document.querySelectorAll('[data-pin]')];
    const enCours = @json($enCours);
    const habillages = [...document.querySelectorAll('[data-habillage-saison]')];
    let enregistre = { theme_saison: @json($themeSaison), habillage_saison: @json($habillageSaison) };

    // Thème saisonnier appliqué pour un choix donné : le pin's porté, sinon la saison en cours ; aucun avec « Classique ».
    const appliquee = (theme) => theme === 'classique' ? null : (theme === 'auto' ? enCours : theme);

    function afficher(choix) {
        const active = appliquee(choix.theme_saison);
        pins.forEach((b) => {
            const verrou = choix.theme_saison === 'auto' && b.dataset.pin === enCours;
            b.setAttribute('aria-pressed', String(b.dataset.pin === active));
            b.toggleAttribute('data-verrou', verrou);
            b.title = verrou ? 'Allumé par « Automatique »' : '';
        });
        themes.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.themeSaison === choix.theme_saison)));
        habillages.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.habillageSaison === choix.habillage_saison)));
        blocHabillage.toggleAttribute('data-inactif', active === null);
        // Décor déjà dans la page (attribut posé par le serveur) : mis à jour en direct. Sinon, choisir() recharge la page.
        if (html.hasAttribute('data-noel')) {
            html.setAttribute('data-noel', active === null ? 'off' : choix.habillage_saison);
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
            const data = await r.json();
            enregistre = choix;
            etat.textContent = 'Thème enregistré.';
            if (data.habillage !== 'off' && !html.hasAttribute('data-noel')) location.reload();
        } catch (e) {
            afficher(precedent);
            etat.textContent = 'Impossible d’enregistrer, réessayez.';
        }
    }

    themes.forEach((b) => b.addEventListener('click', () => choisir({ theme_saison: b.dataset.themeSaison })));
    // Pin's : recliquer dessus l'enlève (retour à « Automatique »). Verrouillé quand « Automatique » l'a allumé.
    pins.forEach((b) => b.addEventListener('click', () => {
        if (b.hasAttribute('data-verrou')) {
            etat.textContent = 'Ce thème est allumé par « Automatique ». Pour l’éteindre, choisissez « Classique ».';
            return;
        }
        choisir({ theme_saison: enregistre.theme_saison === b.dataset.pin ? 'auto' : b.dataset.pin });
    }));
    // Avec « Classique », choisir un habillage repasse en « Automatique » : sinon le choix n'aurait aucun effet.
    habillages.forEach((b) => b.addEventListener('click', () => choisir({
        theme_saison: enregistre.theme_saison === 'classique' ? 'auto' : enregistre.theme_saison,
        habillage_saison: b.dataset.habillageSaison,
    })));
})();
</script>
