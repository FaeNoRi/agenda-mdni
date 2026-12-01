{{--
    Encart « Site mis à jour » : la page connaît la version avec laquelle elle a été affichée ; toutes les 2 minutes
    (et au retour sur l'onglet) elle demande celle en ligne (/version-site). Si elle a changé (envoi FTP), l'encart
    propose d'actualiser. Rien n'est rechargé sans le clic de la personne (un formulaire en cours n'est pas perdu).
--}}
<style>
    .maj { position: fixed; left: 20px; bottom: calc(20px + env(safe-area-inset-bottom, 0px)); z-index: 1040; display: flex; align-items: center; gap: 14px;
           max-width: calc(100vw - 40px); padding: 12px 12px 12px 16px; border-radius: 14px; background: var(--c-surface); color: var(--c-text);
           border: 1px solid var(--c-bord); box-shadow: 0 10px 30px rgba(24, 36, 51, .22); animation: maj-entree .25s ease-out both; }
    .maj[hidden] { display: none; }
    .maj-ico { flex: none; display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%;
               background: color-mix(in srgb, var(--tblr-primary) 14%, var(--c-surface)); color: var(--tblr-primary); }
    html[data-bs-theme="dark"] .maj-ico { color: var(--c-accent); }
    .maj-titre { font-size: 14px; font-weight: 700; line-height: 1.2; }
    .maj-texte { font-size: 13px; color: var(--c-muted); line-height: 1.3; }
    .maj-btn { flex: none; display: inline-flex; align-items: center; gap: 7px; padding: 9px 14px; border: 0; border-radius: 9px; font-weight: 600; font-size: 14px;
               background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); cursor: pointer; }
    .maj-btn:hover { background: var(--tblr-primary-darken, var(--tblr-primary)); }
    .maj-btn:focus-visible { outline: 3px solid color-mix(in srgb, var(--tblr-primary) 40%, transparent); outline-offset: 2px; }
    body.modal-open .maj { opacity: 0; pointer-events: none; }
    @keyframes maj-entree { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .maj { animation: none; } }
    /* Téléphone : au-dessus du speed dial, sur toute la largeur. */
    @media (max-width: 991.98px) { .maj { left: 12px; right: 12px; bottom: calc(88px + env(safe-area-inset-bottom, 0px)); max-width: none; } }
</style>

<div class="maj" id="miseAJour" role="status" aria-live="polite" data-version="{{ \App\Support\VersionSite::actuelle() }}" hidden>
    <span class="maj-ico" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 18a2 2 0 0 1 2 2a2 2 0 0 1 2-2a2 2 0 0 1-2-2a2 2 0 0 1-2 2zm0-12a2 2 0 0 1 2 2a2 2 0 0 1 2-2a2 2 0 0 1-2-2a2 2 0 0 1-2 2zM9 18a6 6 0 0 1 6-6a6 6 0 0 1-6-6a6 6 0 0 1-6 6a6 6 0 0 1 6 6z"/></svg>
    </span>
    <span style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
        <span class="maj-titre">Site mis à jour</span>
        <span class="maj-texte">Une nouvelle version du Floppy Bord est en ligne.</span>
    </span>
    <button type="button" class="maj-btn" id="miseAJourBtn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11A8.1 8.1 0 0 0 4.5 9M4 5v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/></svg>
        Actualiser
    </button>
</div>

<script>
(function () {
    const encart = document.getElementById('miseAJour');
    const maVersion = encart.dataset.version;
    const INTERVALLE = 2 * 60 * 1000;
    let derniere = 0;

    async function verifier() {
        if (!encart.hidden || document.hidden) return;
        derniere = Date.now();
        try {
            const r = await fetch('/version-site', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!r.ok) return;
            const { version } = await r.json();
            if (version && version !== maVersion) encart.hidden = false;
        } catch (e) { /* hors ligne : on réessaiera */ }
    }

    document.getElementById('miseAJourBtn').addEventListener('click', () => window.location.reload());
    setInterval(verifier, INTERVALLE);
    // Retour sur l'onglet après un moment : on vérifie tout de suite.
    document.addEventListener('visibilitychange', () => { if (!document.hidden && Date.now() - derniere > 30000) verifier(); });
})();
</script>
