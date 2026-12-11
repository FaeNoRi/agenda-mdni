{{-- <pre>{!! json_encode($formData, JSON_PRETTY_PRINT) !!}</pre> --}}

<form method="POST" action="{{ $route }}" data-event-id="{{ $evenement->id ?? '' }}" x-data='() => ({
        step: 1,
        form: @json($formData),
        premiereDate() {
            return this.form.journee_entiere ? this.form.date_jour : (this.form.date_heure_debut || "").slice(0, 10);
        },
        resumeRecurrence() {
            const debut = this.premiereDate(), fin = this.form.recurrence_fin;
            if (!debut || !fin || fin < debut) return "";
            const pas = { semaine: [0, 7], deux_semaines: [0, 14], mois: [1, 0], annee: [12, 0] }[this.form.frequence] || [0, 7];
            const d0 = new Date(debut + "T12:00"), limite = new Date(fin + "T23:59");
            let n = 0;
            for (let i = 0; i < 200; i++) {
                const d = new Date(d0);
                if (pas[0]) {
                    d.setDate(1); d.setMonth(d.getMonth() + pas[0] * i);
                    const dernier = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
                    d.setDate(Math.min(d0.getDate(), dernier));
                } else {
                    d.setDate(d.getDate() + pas[1] * i);
                }
                if (d > limite) break;
                n++;
            }
            return n + " date" + (n > 1 ? "s" : "") + " au total.";
        }
    })' x-init="
        if (form.animateurs.length === 0) form.animateurs.push('');
        if (form.salles.length === 0) form.salles.push({ id: '' });

        const verifier = () => $nextTick(() => typeof checkDisponibilites === 'function' && checkDisponibilites());
        // Journée entière : la date unique reprend celle du début, et la reporte sur les champs date-heure
        // (on retrouve les horaires d'origine en décochant).
        $watch('form.journee_entiere', (oui) => {
            if (oui && form.date_heure_debut) form.date_jour = form.date_heure_debut.slice(0, 10);
            verifier();
        });
        $watch('form.date_jour', (jour) => {
            if (!jour) return;
            form.date_heure_debut = jour + (form.date_heure_debut || 'T09:00').slice(10);
            form.date_heure_fin = jour + (form.date_heure_fin || 'T10:00').slice(10);
            verifier();
        });
        // Récurrence cochée sans date de fin : trois mois par défaut.
        $watch('form.recurrent', (oui) => {
            const debut = premiereDate();
            if (oui && debut && (!form.recurrence_fin || form.recurrence_fin <= debut)) {
                const d = new Date(debut + 'T12:00');
                d.setMonth(d.getMonth() + 3);
                form.recurrence_fin = d.toISOString().slice(0, 10);
            }
        });
    ">

    @csrf

    @if(isset($evenement))
    @method('PUT')
    @endif

    {{-- ÉTAPE 1 – Détails de l'événement --}}
    <div x-show="step === 1">

        {{-- Nom --}}
        <div class="mb-3">
            <label class="form-label">Nom de l'événement *</label>
            <input type="text" name="nom_event" class="form-control" x-model="form.nom_event" required>
        </div>

        <div class="row g-2 mb-3">
            {{-- Commanditaire --}}
            <div class="col-md-6">
                <label class="form-label">Client *</label>
                <input type="text" name="commanditaire_event" class="form-control" x-model="form.commanditaire_event" required>
            </div>

            {{-- Nombre de participants --}}
            <div class="col-md-6">
                <label class="form-label">Nombre de participants</label>
                <input type="number" name="nbpart" class="form-control" x-model="form.nbpart" value="0" min="0">
            </div>
        </div>

        {{-- Type d'événement + Type de public (conditionnel) --}}
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Type d'événement *</label>
                <select name="type_event" class="form-select" x-model="form.type_event" required>
                    <option value="">-- Sélectionner --</option>
                    <option>Atelier</option>
                    <option>Ateliers - Scolaires</option>
                    <option>Réunion</option>
                    <option>Location</option>
                    <option>Permanence</option>
                    <option>Événement</option>
                    <option>RDV</option>
                    <option>Interne</option>
                    <option>Fonctionnement</option>
                    <option>FN-RDV</option>
                    <option>FN-Atelier</option>
                    <option>Exceptionnel</option>
                    <option>Annule</option>
                </select>
            </div>

            <div class="col-md-6" x-show="['Atelier', 'Ateliers - Scolaires'].includes(form.type_event)" x-transition>
                <label class="form-label">Type de public *</label>
                <select name="type_public" class="form-select" x-model="form.type_public">
                    <option>Autres</option>
                    <option>École Primaire</option>
                    <option>Collège</option>
                    <option>Lycée</option>
                    <option>Post-bac</option>
                    <option>CLSH</option>
                    <option>Grand Public</option>
                </select>
            </div>
            <template x-if="!['Atelier', 'Ateliers - Scolaires'].includes(form.type_event)">
                <input type="hidden" name="type_public" value="Autres">
            </template>
            <template x-effect="if (!['Atelier', 'Ateliers - Scolaires'].includes(form.type_event)) form.type_public = 'Autres'"></template>
        </div>

        {{-- Devis + Num devis --}}
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Devis ?</label>
                <select name="devis" class="form-select" x-model="form.devis">
                    <option>Non</option>
                    <option>Oui</option>
                    <option>A faire</option>
                </select>
            </div>

            <div class="col-md-6" x-show="form.devis === 'Oui'" x-transition>
                <label class="form-label">Numéro de devis</label>
                <input type="text" name="numdevis" class="form-control" x-model="form.numdevis">
            </div>
            <template x-if="form.devis !== 'Oui'">
                <input type="hidden" name="numdevis" value="">
            </template>
            <template x-effect="if (form.devis !== 'Oui') form.numdevis = null"></template>
        </div>

        {{-- Facture + Num facture --}}
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Facture ?</label>
                <select name="facture" class="form-select" x-model="form.facture">
                    <option>Non</option>
                    <option>Oui</option>
                    <option>A faire</option>
                </select>
            </div>

            <div class="col-md-6" x-show="form.facture === 'Oui'" x-transition>
                <label class="form-label">Numéro de facture</label>
                <input type="text" name="numfact" class="form-control" x-model="form.numfact">
            </div>
            <template x-if="form.facture !== 'Oui'">
                <input type="hidden" name="numfact" value="">
            </template>
            <template x-effect="if (form.facture !== 'Oui') form.numfact = null"></template>
        </div>

        {{-- Règlement ? + Type + Numéro --}}
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Règlement ?</label>
                <select name="reglement" class="form-select" x-model="form.reglement">
                    <option>Non</option>
                    <option>Oui</option>
                    <option>A faire</option>
                </select>
            </div>

            <div class="col-md-4" x-show="form.reglement === 'Oui'" x-transition>
                <label class="form-label">Type de règlement</label>
                <select name="type_reglement" class="form-select" x-model="form.type_reglement">
                    <option value="">--</option>
                    <option>CB</option>
                    <option>CH</option>
                    <option>ESP</option>
                </select>
            </div>
            <template x-if="form.reglement !== 'Oui'">
                <input type="hidden" name="type_reglement" value="">
            </template>

            <div class="col-md-4" x-show="form.reglement === 'Oui'" x-transition>
                <label class="form-label">Numéro de règlement</label>
                <input type="text" name="num_reglement" class="form-control" x-model="form.num_reglement">
            </div>
            <template x-if="form.reglement !== 'Oui'">
                <input type="hidden" name="num_reglement" value="">
            </template>

            <template x-effect="if (form.reglement !== 'Oui') {
                form.type_reglement = '';
                form.num_reglement = '';}">
            </template>
        </div>

        {{-- Description --}}
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="desc_event" class="form-control" rows="3" x-model="form.desc_event"></textarea>
        </div>

        {{-- Suivant --}}
        <div class="d-flex justify-content-between mt-4">
            <p class="text-muted small" style="margin: auto;padding-left: 85px;">
                Dernière modification par : {{ $evenement->auteur ?? 'Inconnu' }}@if($evenement?->updated_at), le {{ $evenement->updated_at->translatedFormat('d F Y à H:i') }}@endif
            </p>
            <button type="button" class="btn btn-primary" @click="step = 2">Suivant</button>
        </div>
    </div>

    {{-- ÉTAPE 2 – Réservation & Affectations --}}
    <div x-show="step === 2" x-cloak>
        {{-- Options de date : journée entière / récurrence --}}
        <div class="d-flex flex-wrap gap-4 mb-2">
            <label class="form-check mb-0">
                <input type="hidden" name="journee_entiere" value="0">
                <input type="checkbox" class="form-check-input" name="journee_entiere" value="1" x-model="form.journee_entiere">
                <span class="form-check-label">Journée entière</span>
            </label>
            <label class="form-check mb-0">
                <input type="hidden" name="recurrent" value="0">
                <input type="checkbox" class="form-check-input" name="recurrent" value="1" x-model="form.recurrent">
                <span class="form-check-label">Événement récurrent</span>
            </label>
        </div>

        {{-- Date/heure début/fin (les champs inactifs ne sont pas envoyés) --}}
        <div class="row g-2 mb-3" x-show="!form.journee_entiere">
            <div class="col-md-6">
                <label class="form-label">Date et heure de début *</label>
                <input type="datetime-local" name="date_heure_debut" class="form-control" x-model="form.date_heure_debut" :disabled="form.journee_entiere" :required="!form.journee_entiere">
            </div>
            <div class="col-md-6">
                <label class="form-label">Date et heure de fin *</label>
                <input type="datetime-local" name="date_heure_fin" class="form-control" x-model="form.date_heure_fin" :disabled="form.journee_entiere" :required="!form.journee_entiere">
            </div>
        </div>

        {{-- Journée entière : une seule date ; début et fin envoyés à 00:00 (convention « journée entière ») --}}
        <div class="row g-2 mb-3" x-show="form.journee_entiere" x-cloak>
            <div class="col-md-6">
                <label class="form-label">Date *</label>
                <input type="date" class="form-control" x-model="form.date_jour" :required="form.journee_entiere">
            </div>
            <input type="hidden" name="date_heure_debut" :value="form.date_jour + 'T00:00'" :disabled="!form.journee_entiere">
            <input type="hidden" name="date_heure_fin" :value="form.date_jour + 'T00:00'" :disabled="!form.journee_entiere">
        </div>

        {{-- Occurrence d'une série : portée de la modification --}}
        <div class="mb-3 p-2 border rounded" x-show="form.en_serie" x-cloak>
            <div class="small text-muted mb-1">
                Événement récurrent : <span x-text="form.serie_libelle"></span>
            </div>
            <div class="d-flex flex-wrap gap-4">
                <label class="form-check mb-0">
                    <input type="radio" class="form-check-input" name="portee" value="occurrence" x-model="form.portee">
                    <span class="form-check-label">Cet événement uniquement</span>
                </label>
                <label class="form-check mb-0">
                    <input type="radio" class="form-check-input" name="portee" value="suivantes" x-model="form.portee">
                    <span class="form-check-label">Cet événement et les suivants</span>
                </label>
            </div>
        </div>

        {{-- Récurrence --}}
        <div class="row g-2 mb-3" x-show="form.recurrent && (!form.en_serie || form.portee === 'suivantes')" x-transition x-cloak>
            <div class="col-md-6">
                <label class="form-label">Répéter *</label>
                <select name="frequence" class="form-select" x-model="form.frequence">
                    @foreach (\App\Models\EvenementSerie::FREQUENCES as $valeur => $libelle)
                    <option value="{{ $valeur }}">{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Jusqu'au (inclus) *</label>
                <input type="date" name="recurrence_fin" class="form-control" x-model="form.recurrence_fin"
                       :min="premiereDate()" :required="form.recurrent">
            </div>
            <div class="col-12">
                <small class="text-muted" x-text="resumeRecurrence()"></small>
            </div>
        </div>
        <div class="mb-3" x-show="form.en_serie && form.portee === 'occurrence' && !form.recurrent" x-cloak>
            <small class="text-warning">Cet événement sera retiré de la série ; les autres dates ne changent pas.</small>
        </div>
        <div class="mb-3" x-show="form.en_serie && form.portee === 'suivantes' && !form.recurrent" x-cloak>
            <small class="text-danger">Les dates suivantes de la série seront supprimées.</small>
        </div>

        {{-- Animateurs et Salles côte à côte --}}
        <div class="row mb-3">
            <div class="col-md-6 border-end">
                <label class="form-label d-flex justify-content-between align-items-center">
                    Animateurs *
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="form.animateurs.push(''); $nextTick(() => checkDisponibilites())">Ajouter un animateur
                    </button>

                </label>
                <template x-for="(user, index) in form.animateurs" :key="index">
                    <div class="dispo-row mb-2">
                        <div class="d-flex align-items-center">
                            <select class="form-select me-2" name="users[]" data-type="user" x-model="form.animateurs[index]">
                                @foreach ($users as $groupe => $userList)
                                <optgroup label="{{ $groupe }}">
                                    @foreach ($userList as $userItem)
                                    <option value="{{ $userItem->id }}">{{ $userItem->name }}</option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-danger" @click="form.animateurs.splice(index, 1)">-</button>
                        </div>
                        <small class="dispo-reason text-danger d-none"></small>
                    </div>
                </template>
            </div>

            <div class="col-md-6 ps-3">
                <label class="form-label d-flex justify-content-between align-items-center">
                    Salles
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="form.salles.push({ id: '' }); $nextTick(() => checkDisponibilites())">Ajouter une salle
                    </button>
                </label>
                <template x-for="(salle, index) in form.salles" :key="index">
                    <div class="dispo-row mb-2">
                        <div class="d-flex align-items-center">
                            <select class="form-select me-2" name="salles[]" data-type="salle" x-model="form.salles[index].id">
                                @foreach ($salles as $type => $sallesGroup)
                                <optgroup label="{{ $type }}">
                                    @foreach ($sallesGroup as $salleItem)
                                    <option value="{{ $salleItem->id }}">{{ $salleItem->nom_salle }}</option>
                                    @endforeach
                                </optgroup>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-danger" @click="form.salles.splice(index, 1)">-</button>
                        </div>
                        <small class="dispo-reason text-danger d-none"></small>
                    </div>
                </template>
            </div>
        </div>

        {{-- Matériels --}}
        <div class="mb-3">
            <label class="form-label d-flex justify-content-between align-items-center">
                Matériels
                <button type="button" class="btn btn-sm btn-outline-primary" @click="form.materiels.push({ id: '', quantite: 1 })">Ajouter du matériel</button>
            </label>
            <template x-for="(m, index) in form.materiels" :key="index">
                <div class="row g-2 mb-2 align-items-end">
                    <div class="col-md-6">
                        <select class="form-select" name="materiels[]" x-model="form.materiels[index].id">
                            @foreach ($materiels as $materielItem)
                            <option value="{{ $materielItem->id }}">{{ $materielItem->nom_mat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="number" name="quantites[]" class="form-control" min="1" x-model="form.materiels[index].quantite">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-sm btn-danger" @click="form.materiels.splice(index, 1)">-</button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Photos --}}
        <div class="mb-3 pt-3 border-top">
            <label class="form-check mb-0">
                <input type="hidden" name="prendre_photos" value="0">
                <input type="checkbox" class="form-check-input" name="prendre_photos" value="1" x-model="form.prendre_photos">
                <span class="form-check-label">Prendre des photos</span>
            </label>
        </div>

        {{-- Objets --}}
        <div class="mb-3">
            <label class="form-label">Objets à remettre ?</label>
            <select name="objet" class="form-select" x-model="form.objet">
                <option>Non</option>
                <option>Oui</option>
            </select>
        </div>

        <div x-show="form.objet === 'Oui'" x-transition>
            <label class="form-label d-flex justify-content-between align-items-center">
                Objets
                <button type="button" class="btn btn-sm btn-outline-primary" @click="form.objets.push({ id: '', etat: 'A faire' })">Ajouter un objet</button>
            </label>
            <template x-for="(o, index) in form.objets" :key="index">
                <div class="row mb-2">
                    <div class="col-md-6">
                        <select class="form-select" :name="'objets[' + index + ']'" x-model="form.objets[index].id">
                            <option value="">Sélectionner un objet</option>
                            @foreach ($objets as $objet)
                            <option value="{{ $objet->id }}">{{ $objet->nom_obj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" :name="'etat[' + index + ']'" x-model="form.objets[index].etat">
                            <option value="A faire">A faire</option>
                            <option value="Fait">Fait</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <button type="button" class="btn btn-sm btn-danger" @click="form.objets.splice(index, 1)">-</button>
                    </div>
                </div>
            </template>
        </div>

        <template x-effect="if (form.objet !== 'Oui') { form.objets = [];}"></template>

        {{-- Soumettre --}}
        <div class="d-flex justify-content-between mt-4">
            <button type="button" class="btn btn-secondary" @click="step = 1">Précédent</button>
            <p class="text-muted small" style="margin: auto;">
                Dernière modification par : {{ $evenement->auteur ?? 'Inconnu' }}@if($evenement?->updated_at), le {{ $evenement->updated_at->translatedFormat('d F Y à H:i') }}@endif
            </p>
            <button type="submit" class="btn btn-success">Enregistrer l'événement</button>
        </div>
    </div>

</form>
