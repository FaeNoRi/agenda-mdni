{{-- Floppy Là — fiche adhérent (onglets Présence / Gestion). Styles : bloc <style> de presence.blade.php (préfixe fl-). --}}
<div class="modal fade fl-modale" id="adherentModal" tabindex="-1" aria-labelledby="adherentNomTab" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 620px;">
        <div class="modal-content">

            {{-- En-tête : onglets en sélecteur à deux positions + fermeture --}}
            <div class="fl-modale-tete">
                <ul class="nav fl-seg" id="adherentTabs" role="tablist">
                    <li class="fl-seg-ind" aria-hidden="true"></li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="presence-tab" data-bs-toggle="tab" data-bs-target="#tab-presence" type="button" role="tab" aria-controls="tab-presence" aria-selected="true">Présence</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="gestion-tab" data-bs-toggle="tab" data-bs-target="#tab-gestion" type="button" role="tab" aria-controls="tab-gestion" aria-selected="false">Gestion</button>
                    </li>
                </ul>
                <button type="button" class="fl-fermer" data-bs-dismiss="modal" aria-label="Fermer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="modal-body tab-content">

                {{-- Onglet Présence --}}
                <div class="tab-pane fade show active" id="tab-presence" role="tabpanel" aria-labelledby="presence-tab">
                    <div class="fl-fiche">
                        <img id="adherentPhoto" src="" class="fl-fiche-photo d-none" alt="Photo de l'adhérent">
                        <span id="adherentInitiales" class="fl-fiche-photo fl-initiales" aria-hidden="true">+</span>
                        <h2 class="fl-fiche-nom" id="adherentNomTab"></h2>
                        <div class="fl-fiche-sous"><span id="adherentBadge" class="fl-sit d-none"></span><span id="adherentDom"></span></div>
                        <div id="adherentAdhesion" class="fl-adhesion d-none"></div>

                        <p class="fl-fiche-aide">Indiquez votre arrivée ou votre départ de la MDNI.</p>

                        <div id="presenceCtas" class="fl-ctas">
                            <button type="button" class="fl-cta fl-cta-arrive" onclick="changerPresence(currentAdherentId, 1)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2"/><path d="M21 12h-13l3 -3"/><path d="M11 15l-3 -3"/></svg>
                                J’arrive à la MDNI
                            </button>
                            <button type="button" class="fl-cta fl-cta-part" onclick="changerPresence(currentAdherentId, 0)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2"/><path d="M9 12h12l-3 -3"/><path d="M18 15l3 -3"/></svg>
                                Je pars de la MDNI
                            </button>
                        </div>

                        <a href="{{ asset('assets/files/reglement_interieur.pdf') }}" target="_blank" class="fl-lien">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 4v16h-12a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12z"/><path d="M19 16h-12a2 2 0 0 0 -2 2"/><path d="M9 8h6"/></svg>
                            Consulter le règlement intérieur
                        </a>
                    </div>
                </div>

                {{-- Onglet Gestion --}}
                <div class="tab-pane fade" id="tab-gestion" role="tabpanel" aria-labelledby="gestion-tab">
                    <div id="formEditWrapper">
                        <h2 id="formModeTitle" class="fl-titre-form">Modifier le profil</h2>
                        @include('adherents._form_presence')
                    </div>

                    <details id="deleteSection" class="fl-suppr">
                        <summary>Supprimer le profil…</summary>
                        <form id="deleteAdherentForm" method="POST" onsubmit="return confirm('Confirmer la suppression de ce profil ?');">
                            @csrf
                            @method('DELETE')
                            <label for="deletePassword" class="form-label">Mot de passe administrateur</label>
                            <div class="d-flex gap-2">
                                <input type="password" name="admin_password" id="deletePassword" class="form-control" required>
                                <button type="submit" class="btn btn-danger flex-shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1" aria-hidden="true"><path d="M4 7h16"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/><path d="M10 12l4 4m0 -4l-4 4"/></svg>
                                    Supprimer
                                </button>
                            </div>
                            <small class="form-hint">Obligatoire pour valider la suppression. Action définitive.</small>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </div>
</div>
