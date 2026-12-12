<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title text-xl font-semibold">Exporter des données</h2>
    </x-slot>

    @push('styles')
    <style>
        /* Page Exporter : couleurs d'accent = couleur de thème de l'utilisateur (et habillage de Noël) via --tblr-primary. */
        /* x-show masque par un style en ligne, que les classes Bootstrap d-* (display !important) écrasent. */
        .ex [style*="display: none"] { display: none !important; }
        .ex { --ex-bord: var(--tblr-border-color, #dadfe5); --ex-sourd: var(--tblr-secondary, #5f6b7c); --ex-fond: var(--tblr-bg-surface, #fff); --ex-gris: var(--tblr-bg-surface-secondary, #f6f8fb); }
        .ex-bloc { background: var(--ex-fond); border: 1px solid var(--ex-bord); border-radius: 8px; overflow: hidden; }
        .ex-tete { background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); padding: 14px 20px; }
        .ex-tete h2, .ex-tete h3 { margin: 0; font-size: 16px; font-weight: 600; color: inherit; }
        .ex-sourd { color: var(--ex-sourd); }
        .ex-titre-groupe { margin: 0 0 10px; font-size: 12px; font-weight: 600; color: var(--ex-sourd); text-transform: uppercase; letter-spacing: .05em; }

        .ex-onglets { display: flex; flex-wrap: wrap; gap: 4px; padding: 4px; background: var(--ex-gris); border: 1px solid var(--ex-bord); border-radius: 10px; align-self: flex-start; }
        .ex-onglet { height: 44px; padding: 0 18px; border: 0; border-radius: 8px; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; background: transparent; color: var(--ex-sourd); }
        .ex-onglet[aria-selected="true"] { background: var(--ex-fond); color: var(--tblr-primary); box-shadow: 0 1px 2px rgba(0, 0, 0, .15); }

        .ex-pastille { height: 36px; padding: 0 14px; border-radius: 18px; font-size: 13px; font-weight: 500; background: var(--ex-fond); color: inherit; border: 1px solid var(--ex-bord); }
        .ex-pastille[aria-pressed="true"] { background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); border-color: var(--tblr-primary); }
        .ex-puce { height: 32px; padding: 0 12px; border-radius: 16px; font-size: 13px; background: var(--ex-gris); color: inherit; border: 1px solid var(--tblr-primary); }
        .ex-puce[aria-pressed="false"] { background: var(--ex-fond); color: var(--ex-sourd); border-color: var(--ex-bord); text-decoration: line-through; }
        .ex-choix { text-align: left; width: 100%; padding: 12px 14px; border-radius: 8px; background: var(--ex-fond); border: 1px solid var(--ex-bord); color: inherit; min-height: 44px; }
        .ex-choix[aria-pressed="true"] { background: var(--ex-gris); border: 2px solid var(--tblr-primary); padding: 11px 13px; }
        .ex-choix strong { display: block; font-size: 14px; }
        .ex-choix span { display: block; font-size: 12px; color: var(--ex-sourd); margin-top: 2px; }
        .ex-badge { padding: 3px 8px; border-radius: 10px; background: var(--ex-gris); border: 1px solid var(--ex-bord); font-size: 12px; }

        .ex-grille-prets { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; }
        .ex-pret { position: relative; outline: none; border: 1px solid var(--ex-bord); border-radius: 8px; padding: 16px; display: flex; flex-direction: column; gap: 10px; min-height: 132px; }
        .ex-pret:focus-visible { box-shadow: 0 0 0 2px var(--tblr-primary); }
        .ex-voile { position: absolute; inset: 0; border-radius: 8px; background: rgba(255, 255, 255, .55); background: color-mix(in srgb, var(--ex-fond) 55%, transparent);
            display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 8px; padding: 12px; opacity: 0; pointer-events: none; transition: opacity .15s; }
        .ex-pret:hover .ex-voile, .ex-pret:focus-within .ex-voile { opacity: 1; pointer-events: auto; }
        .ex-voile .btn { width: 72%; height: 40px; box-shadow: 0 2px 6px rgba(0, 0, 0, .15); }
        .ex-voile .ex-btn-secondaire { background: var(--ex-fond); }
        /* Écrans tactiles : pas de survol, les boutons restent visibles sous la description. */
        @media (hover: none) {
            .ex-voile { position: static; opacity: 1; pointer-events: auto; background: none; flex-direction: row; flex-wrap: wrap; padding: 0; }
            .ex-voile .btn { width: auto; flex: 1 1 120px; box-shadow: none; }
        }

        .ex-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13px; }
        .ex-table th { text-align: left; font-weight: 600; color: var(--ex-sourd); font-size: 11px; text-transform: uppercase; letter-spacing: .04em; padding: 8px 10px; background: var(--ex-gris); border-bottom: 1px solid var(--ex-bord); }
        .ex-table td, .ex-table tbody th { padding: 9px 10px; border-bottom: 1px solid var(--ex-bord); vertical-align: middle; text-transform: none; letter-spacing: 0; font-size: 13px; color: inherit; background: none; }
        .ex-table tbody th { font-weight: 600; }
        .ex-table tbody tr:last-child td, .ex-table tbody tr:last-child th { border-bottom: 0; }

        .ex-etape-tete { width: 100%; display: flex; align-items: center; gap: 12px; padding: 0 20px; min-height: 52px; border: 0; background: var(--tblr-primary); color: var(--tblr-primary-fg, #fff); font-size: 16px; font-weight: 600; }
        .ex-etape-tete[aria-expanded="false"] { opacity: .92; }
        .ex-etape-num { width: 26px; height: 26px; border-radius: 50%; background: var(--tblr-primary-fg, #fff); color: var(--tblr-primary); font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex: none; }
        .ex-etape-resume { font-size: 13px; font-weight: 500; opacity: .9; text-align: right; }
        .ex-champ { height: 40px; padding: 0 10px; border: 1px solid var(--ex-bord); border-radius: 6px; font: inherit; background: var(--ex-fond); color: inherit; }
        .ex-aside { flex: 1 1 400px; min-width: 0; }
        .ex-etapes { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 12px; }
        .ex-alerte { margin: 0 20px 16px; padding: 10px 12px; background: #fff4e5; border-radius: 6px; font-size: 13px; color: #7a4100; }
        .ex-info { margin: 0 20px 16px; padding: 10px 12px; border-radius: 6px; font-size: 13px; background: var(--ex-gris); border: 1px solid var(--ex-bord); }
        .ex-info.ex-ko { background: #fdecec; color: #8a1c1c; border-color: #f3b4b4; }
        .ex-chiffre { font-size: 28px; font-weight: 700; line-height: 1.1; }
    </style>
    @endpush

    <div class="container-xl px-4 py-4 ex" x-data="exportPage(@js($config))" x-cloak>
        <div class="d-flex flex-column gap-3">

            @if($errors->any())
                <div class="alert alert-danger mb-0" role="alert">
                    <strong>Cet export n'a pas pu être produit :</strong>
                    <ul class="mb-0">@foreach($errors->all() as $erreur)<li>{{ $erreur }}</li>@endforeach</ul>
                </div>
            @endif

            <p class="ex-sourd mb-0">Un export tout prêt en un clic, ou un export sur mesure en cinq étapes.</p>

            <div role="tablist" aria-label="Pôles" class="ex-onglets">
                <button type="button" role="tab" class="ex-onglet" :aria-selected="pole === 'modeles'" @click="pole = 'modeles'">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="7" height="7" rx="1"></rect><rect x="13" y="4" width="7" height="7" rx="1"></rect><rect x="4" y="13" width="7" height="7" rx="1"></rect><rect x="13" y="13" width="7" height="7" rx="1"></rect></svg>
                    Modèles
                </button>
                <button type="button" role="tab" class="ex-onglet" :aria-selected="pole === 'mesure'" @click="pole = 'mesure'">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"></path><path d="M7 12h10"></path><path d="M10 18h4"></path></svg>
                    Export sur mesure
                </button>
            </div>

            {{-- ============ PÔLE MODÈLES ============ --}}
            <div x-show="pole === 'modeles'" role="tabpanel" class="d-flex flex-column gap-3">

                <section class="ex-bloc" aria-labelledby="h-prets">
                    <div class="ex-tete"><h2 id="h-prets">Exports tout prêts</h2></div>

                    <div class="px-4 py-3 d-flex flex-wrap align-items-center gap-2" style="border-bottom: 1px solid var(--ex-bord)">
                        <span class="fw-semibold me-1" style="font-size: 13px">Période :</span>
                        <template x-for="p in periodes" :key="p.id">
                            <button type="button" class="ex-pastille" :aria-pressed="commune.periode === p.id" @click="commune.periode = p.id" x-text="p.label"></button>
                        </template>
                        <span class="ex-sourd ms-1" style="font-size: 13px" x-text="texteCommun()"></span>
                    </div>
                    <div x-show="commune.periode === 'perso'" class="px-4 pt-3 d-flex flex-wrap gap-3">
                        <label class="d-flex flex-column gap-1 fw-medium" style="font-size: 13px">Du <input type="date" class="ex-champ" x-model="commune.du"></label>
                        <label class="d-flex flex-column gap-1 fw-medium" style="font-size: 13px">Au <input type="date" class="ex-champ" x-model="commune.au"></label>
                    </div>

                    <div class="p-4 d-flex flex-column gap-4">
                        <template x-for="g in groupesPrets()" :key="g.nom">
                            <div>
                                <h3 class="ex-titre-groupe" x-text="g.nom"></h3>
                                <div class="ex-grille-prets">
                                    <template x-for="p in g.items" :key="p.cle">
                                        <div class="ex-pret" tabindex="0">
                                            <div>
                                                <div class="fw-semibold" style="font-size: 15px" x-text="p.titre"></div>
                                                <div class="ex-sourd mt-1" style="font-size: 13px" x-text="p.description"></div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 mt-auto">
                                                <template x-for="b in p.badges" :key="b"><span class="ex-badge" x-text="b"></span></template>
                                                <span class="ex-badge" x-text="p.format_label"></span>
                                            </div>
                                            <div class="ex-voile">
                                                <a class="btn btn-primary" :href="urlPret(p)" @click="apresTelechargement()" :class="{ 'disabled': !communeValide() }">Télécharger</a>
                                                <button type="button" class="btn btn-outline-primary ex-btn-secondaire" @click="personnaliser(p)">Personnaliser</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <section class="ex-bloc" aria-labelledby="h-mes">
                    <div class="ex-tete d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                        <h2 id="h-mes">Modèles de l'équipe</h2>
                        <span style="font-size: 13px; opacity: .9">Créés depuis « Export sur mesure » › Enregistrer comme modèle</span>
                    </div>
                    <p class="px-4 pt-3 mb-0" x-show="messageModele" x-text="messageModele" role="status" style="font-size: 13px"></p>
                    <div style="overflow-x: auto">
                        <table class="ex-table" style="min-width: 760px">
                            <thead><tr>
                                <th scope="col" style="width: 28%">Nom</th>
                                <th scope="col" style="width: 18%">Source</th>
                                <th scope="col" style="width: 18%">Période</th>
                                <th scope="col" style="width: 8%">Format</th>
                                <th scope="col" style="width: 10%">Créé par</th>
                                <th scope="col" style="width: 18%; text-align: right">Actions</th>
                            </tr></thead>
                            <tbody>
                                <template x-for="m in modeles" :key="m.id">
                                    <tr>
                                        <th scope="row" x-text="m.nom"></th>
                                        <td x-text="m.source"></td>
                                        <td x-text="m.periode"></td>
                                        <td x-text="m.format"></td>
                                        <td x-text="m.auteur"></td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-end flex-wrap">
                                                <a class="btn btn-primary btn-sm" :href="m.url" @click="apresTelechargement()">Télécharger</a>
                                                <button type="button" class="btn btn-outline-primary btn-sm" x-show="peutGererModeles" @click="modifier(m)">Modifier</button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" x-show="peutGererModeles" :aria-label="'Supprimer le modèle ' + m.nom" @click="supprimer(m)">
                                                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"></path><path d="M9 7V4h6v3"></path></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="modeles.length === 0"><td colspan="6" class="ex-sourd">Aucun modèle pour le moment.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="ex-bloc" aria-labelledby="h-recents">
                    <div class="ex-tete"><h2 id="h-recents">Mes derniers exports</h2></div>
                    <div style="overflow-x: auto">
                        <table class="ex-table" style="min-width: 640px">
                            <thead><tr>
                                <th scope="col" style="width: 34%">Export</th>
                                <th scope="col" style="width: 26%">Période</th>
                                <th scope="col" style="width: 20%">Le</th>
                                <th scope="col" style="width: 20%; text-align: right">Action</th>
                            </tr></thead>
                            <tbody>
                                <template x-for="h in historique" :key="h.id">
                                    <tr>
                                        <th scope="row" x-text="h.libelle"></th>
                                        <td x-text="h.periode"></td>
                                        <td x-text="h.date"></td>
                                        <td style="text-align: right"><a class="btn btn-outline-primary btn-sm" :href="h.url" @click="apresTelechargement()">Refaire</a></td>
                                    </tr>
                                </template>
                                <tr x-show="historique.length === 0"><td colspan="4" class="ex-sourd">Vos exports apparaîtront ici.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- ============ PÔLE EXPORT SUR MESURE ============ --}}
            <div x-show="pole === 'mesure'" role="tabpanel" class="d-flex flex-wrap gap-4 align-items-start">

                <div class="ex-etapes">
                    <div class="ex-info" x-show="modeleEdite" style="margin: 0">
                        Modification du modèle « <strong x-text="modeleEdite ? modeleEdite.nom : ''"></strong> ».
                        <button type="button" class="btn btn-link btn-sm p-0 ms-2" @click="modeleEdite = null">Ne plus modifier ce modèle</button>
                    </div>

                    {{-- 1. Source --}}
                    <section class="ex-bloc">
                        <h2 class="m-0"><button type="button" class="ex-etape-tete" :aria-expanded="etape === 1" @click="basculer(1)">
                            <span class="ex-etape-num">1</span><span class="flex-fill text-start">Que voulez-vous exporter ?</span>
                            <span class="ex-etape-resume" x-show="etape !== 1" x-text="resume(1)"></span><span aria-hidden="true" style="font-size: 12px" x-text="etape === 1 ? '▲' : '▼'"></span>
                        </button></h2>
                        <div class="p-4" x-show="etape === 1">
                            <div class="d-flex flex-wrap gap-4">
                                <template x-for="bloc in [{cle: 'bord', titre: 'FLOPPY BORD — l\'agenda'}, {cle: 'la', titre: 'FLOPPY LÀ — l\'accueil'}]" :key="bloc.cle">
                                    <div style="flex: 1 1 300px; min-width: 0" x-show="sources.some(s => s.pole === bloc.cle)">
                                        <div class="ex-sourd fw-semibold mb-2" style="font-size: 12px" x-text="bloc.titre"></div>
                                        <div class="d-flex flex-column gap-2">
                                            <template x-for="s in sources.filter(s => s.pole === bloc.cle)" :key="s.cle">
                                                <button type="button" class="ex-choix" :aria-pressed="spec.source === s.cle" @click="choisirSource(s.cle)">
                                                    <strong x-text="s.label"></strong><span x-text="s.description"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-primary" @click="suivant(1)">Suivant</button></div>
                        </div>
                    </section>

                    {{-- 2. Période --}}
                    <section class="ex-bloc">
                        <h2 class="m-0"><button type="button" class="ex-etape-tete" :aria-expanded="etape === 2" @click="basculer(2)">
                            <span class="ex-etape-num">2</span><span class="flex-fill text-start">Sur quelle période ?</span>
                            <span class="ex-etape-resume" x-show="etape !== 2" x-text="resume(2)"></span><span aria-hidden="true" style="font-size: 12px" x-text="etape === 2 ? '▲' : '▼'"></span>
                        </button></h2>
                        <div class="p-4" x-show="etape === 2">
                            <p class="ex-sourd" style="font-size: 13px" x-show="!source().periode">La période ne s'applique pas à cette source : c'est la liste actuelle des adhérents.</p>
                            <div class="d-flex flex-wrap gap-2" x-show="source().periode">
                                <template x-for="p in periodes" :key="p.id">
                                    <button type="button" class="ex-pastille" :aria-pressed="spec.periode === p.id" @click="spec.periode = p.id" x-text="p.label"></button>
                                </template>
                            </div>
                            <div class="d-flex flex-wrap gap-3 mt-3" x-show="source().periode && spec.periode === 'perso'">
                                <label class="d-flex flex-column gap-1 fw-medium" style="font-size: 13px">Du <input type="date" class="ex-champ" x-model="spec.du"></label>
                                <label class="d-flex flex-column gap-1 fw-medium" style="font-size: 13px">Au <input type="date" class="ex-champ" x-model="spec.au"></label>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                                <p class="ex-sourd mb-0" style="font-size: 13px" x-show="source().periode">Période retenue : <strong style="color: var(--tblr-body-color)" x-text="texteSpec()"></strong></p>
                                <button type="button" class="btn btn-primary" @click="suivant(2)">Suivant</button>
                            </div>
                        </div>
                    </section>

                    {{-- 3. Filtres --}}
                    <section class="ex-bloc">
                        <h2 class="m-0"><button type="button" class="ex-etape-tete" :aria-expanded="etape === 3" @click="basculer(3)">
                            <span class="ex-etape-num">3</span><span class="flex-fill text-start">Affiner (facultatif)</span>
                            <span class="ex-etape-resume" x-show="etape !== 3" x-text="resume(3)"></span><span aria-hidden="true" style="font-size: 12px" x-text="etape === 3 ? '▲' : '▼'"></span>
                        </button></h2>
                        <div class="p-4" x-show="etape === 3">
                            <p class="ex-sourd" style="font-size: 13px">Tout est inclus par défaut. Cliquez pour retirer un élément.</p>
                            <div class="d-flex flex-column gap-3">
                                <template x-for="f in source().filtres" :key="spec.source + f.cle">
                                    <div>
                                        <div class="fw-semibold mb-1" style="font-size: 13px" x-text="f.label"></div>
                                        <template x-if="f.type === 'select'">
                                            <select class="ex-champ" style="min-width: 260px; max-width: 100%" :aria-label="f.label" x-model="spec.filtres[f.cle]">
                                                <option value="" x-text="f.tous"></option>
                                                <template x-for="o in f.options" :key="o.v"><option :value="o.v" x-text="o.l"></option></template>
                                            </select>
                                        </template>
                                        <template x-if="f.type === 'chips'">
                                            <div class="d-flex flex-wrap gap-1">
                                                <template x-for="o in f.options" :key="o.v">
                                                    <button type="button" class="ex-puce" :aria-pressed="spec.filtres[f.cle].includes(o.v)" @click="basculerPuce(f.cle, o.v)" x-text="o.l"></button>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-primary" @click="suivant(3)">Suivant</button></div>
                        </div>
                    </section>

                    {{-- 4. Colonnes --}}
                    <section class="ex-bloc">
                        <h2 class="m-0"><button type="button" class="ex-etape-tete" :aria-expanded="etape === 4" @click="basculer(4)">
                            <span class="ex-etape-num">4</span><span class="flex-fill text-start">Colonnes du fichier</span>
                            <span class="ex-etape-resume" x-show="etape !== 4" x-text="resume(4)"></span><span aria-hidden="true" style="font-size: 12px" x-text="etape === 4 ? '▲' : '▼'"></span>
                        </button></h2>
                        <div class="p-4" x-show="etape === 4">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px">
                                <template x-for="g in source().groupes" :key="spec.source + g.groupe">
                                    <fieldset style="border: 0; margin: 0; padding: 0">
                                        <legend class="ex-sourd fw-semibold text-uppercase mb-1 p-0" style="font-size: 12px; letter-spacing: .04em; float: none; width: auto" x-text="g.groupe"></legend>
                                        <template x-for="c in g.colonnes" :key="c.cle">
                                            <label class="d-flex align-items-center gap-2" style="min-height: 32px; font-size: 14px; cursor: pointer">
                                                <input type="checkbox" class="form-check-input m-0" :checked="spec.colonnes.includes(c.cle)" @change="basculerColonne(c.cle)">
                                                <span x-text="c.label"></span>
                                            </label>
                                        </template>
                                    </fieldset>
                                </template>
                            </div>
                            <p class="text-danger mt-2 mb-0" style="font-size: 13px" x-show="spec.colonnes.length === 0">Cochez au moins une colonne.</p>
                            <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-primary" @click="suivant(4)">Suivant</button></div>
                        </div>
                    </section>

                    {{-- 5. Format --}}
                    <section class="ex-bloc">
                        <h2 class="m-0"><button type="button" class="ex-etape-tete" :aria-expanded="etape === 5" @click="basculer(5)">
                            <span class="ex-etape-num">5</span><span class="flex-fill text-start">Format</span>
                            <span class="ex-etape-resume" x-show="etape !== 5" x-text="resume(5)"></span><span aria-hidden="true" style="font-size: 12px" x-text="etape === 5 ? '▲' : '▼'"></span>
                        </button></h2>
                        <div class="p-4" x-show="etape === 5">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px">
                                <template x-for="f in formats" :key="f.cle">
                                    <button type="button" class="ex-choix" :aria-pressed="spec.format === f.cle" @click="spec.format = f.cle">
                                        <strong x-text="f.label"></strong><span x-text="f.desc"></span>
                                    </button>
                                </template>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-3" style="column-gap: 24px !important; font-size: 14px">
                                <label class="d-flex align-items-center gap-2" style="min-height: 32px" x-show="source().synthese">
                                    <input type="checkbox" class="form-check-input m-0" x-model="spec.synthese" :disabled="spec.format !== 'xlsx'">
                                    Ajouter une feuille « Synthèse » (totaux par type, par mois ; Excel seulement)
                                </label>
                                <label class="d-flex align-items-center gap-2" style="min-height: 32px">
                                    <input type="checkbox" class="form-check-input m-0" x-model="spec.dates_fr"> Dates au format français (jj/mm/aaaa)
                                </label>
                            </div>
                            <div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-primary" @click="suivant(5)">Terminer</button></div>
                        </div>
                    </section>
                </div>

                {{-- Aperçu --}}
                <aside class="ex-bloc ex-aside" aria-labelledby="h-apercu">
                    <div class="ex-tete"><h2 id="h-apercu">Aperçu</h2></div>
                    <div class="p-4" style="border-bottom: 1px solid var(--ex-bord)">
                        <div class="d-flex flex-wrap gap-4">
                            <div><div class="ex-chiffre" x-text="apercu ? apercu.nombre : '…'"></div><div class="ex-sourd" style="font-size: 12px" x-text="source().unite"></div></div>
                            <div><div class="ex-chiffre" x-text="spec.colonnes.length"></div><div class="ex-sourd" style="font-size: 12px">colonnes</div></div>
                            <div><div class="ex-chiffre" x-text="formatCourt()"></div><div class="ex-sourd" style="font-size: 12px">format</div></div>
                        </div>
                        <p class="ex-sourd mt-3 mb-0" style="font-size: 13px"><span x-text="source().label"></span> · <span x-text="texteSpec()"></span></p>
                    </div>
                    <div class="ex-info ex-ko mt-3" x-show="erreurApercu" x-text="erreurApercu" role="alert"></div>
                    <div style="overflow-x: auto" x-show="apercu && apercu.lignes.length">
                        <table class="ex-table">
                            <thead><tr><template x-for="e in (apercu ? apercu.entetes.slice(0, 5) : [])"><th scope="col" x-text="e"></th></template></tr></thead>
                            <tbody>
                                <template x-for="(l, i) in (apercu ? apercu.lignes : [])" :key="i">
                                    <tr><template x-for="v in l.slice(0, 5)"><td x-text="v"></td></template></tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="px-4 py-2 ex-sourd" style="font-size: 12px; border-top: 1px solid var(--ex-bord)">
                        <span x-show="apercu && apercu.lignes.length">Les <span x-text="apercu ? apercu.lignes.length : 0"></span> premières lignes<span x-show="spec.colonnes.length > 5"> (5 premières colonnes sur <span x-text="spec.colonnes.length"></span>)</span>.</span>
                        <span x-show="apercu && !apercu.lignes.length">Aucune donnée sur cette période.</span>
                    </div>
                    <div class="ex-alerte mt-3" x-show="apercu && apercu.personnel">Ce fichier contient des données personnelles d'adhérents : ne le diffusez pas en dehors de l'association.</div>
                    <div class="ex-info ex-ko" x-show="problemes().length" role="alert" x-text="problemes()[0]"></div>

                    <div class="px-4 pb-4 d-flex flex-column gap-2">
                        <button type="button" class="btn btn-primary d-flex align-items-center justify-content-center gap-2" style="height: 44px" :disabled="problemes().length > 0" @click="telecharger()">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v12"></path><path d="M7 11l5 5 5-5"></path><path d="M4 20h16"></path></svg>
                            Télécharger le fichier
                        </button>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary flex-fill" style="height: 44px" x-show="peutEnvoyer" :disabled="problemes().length > 0 || mail.envoi" @click="envoyer()" x-text="'Envoyer à ' + destinataire"></button>
                            <button type="button" class="btn btn-outline-primary flex-fill" style="height: 44px" x-show="peutGererModeles" :disabled="problemes().length > 0" @click="enreg.ouvert = !enreg.ouvert; if (enreg.ouvert && modeleEdite) enreg.nom = modeleEdite.nom">Enregistrer comme modèle</button>
                        </div>

                        <form class="d-flex flex-column gap-2 mt-1" x-show="peutGererModeles && enreg.ouvert" @submit.prevent="enregistrer(false)">
                            <label class="fw-semibold" style="font-size: 13px" for="ex-nom">Nom du modèle (visible par toute l'équipe)</label>
                            <div class="d-flex flex-wrap gap-2">
                                <input id="ex-nom" type="text" maxlength="100" class="ex-champ flex-fill" style="min-width: 0" x-model="enreg.nom" required>
                                <button type="submit" class="btn btn-primary" :disabled="enreg.envoi" x-text="modeleEdite ? 'Mettre à jour' : 'Enregistrer'"></button>
                                <button type="button" class="btn btn-outline-primary" x-show="modeleEdite" :disabled="enreg.envoi" @click="enregistrer(true)">Comme nouveau</button>
                            </div>
                        </form>
                        <div class="ex-info mt-1" style="margin: 0" x-show="message" :class="{ 'ex-ko': messageErreur }" x-text="message" role="status"></div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function exportPage(config) {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const jsonHeaders = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
            const clone = (v) => JSON.parse(JSON.stringify(v));
            const fr = (iso) => { const [a, m, j] = iso.split('-'); return j + '/' + m + '/' + a; };

            return {
                pole: 'modeles',
                etape: 1,
                sources: config.sources,
                periodes: config.periodes,
                formats: config.formats,
                prets: config.prets,
                modeles: config.modeles,
                historique: config.historique,
                commune: { periode: 'mois_prec', du: '', au: '' },
                spec: null,
                modeleEdite: null,
                apercu: null,
                erreurApercu: '',
                peutEnvoyer: config.peutEnvoyer,
                peutGererModeles: config.peutGererModeles,
                destinataire: config.destinataire,
                mail: { envoi: false },
                enreg: { ouvert: false, nom: '', envoi: false },
                message: '',
                messageErreur: false,
                messageModele: '',
                minuteur: null,

                init() {
                    this.spec = this.specParDefaut(this.sources[0].cle);
                    this.$watch(() => JSON.stringify(this.spec), () => this.planifierApercu());
                    this.$watch('pole', () => this.planifierApercu());
                    this.$watch('spec.format', (f) => { if (f !== 'xlsx') this.spec.synthese = false; });
                },

                // ---------- Sources, filtres, colonnes ----------
                source() { return this.sources.find((s) => s.cle === this.spec.source) || this.sources[0]; },
                defautsFiltres(src) {
                    const f = {};
                    src.filtres.forEach((x) => { f[x.cle] = x.type === 'chips' ? clone(x.defaut) : ''; });
                    return f;
                },
                specParDefaut(cle) {
                    const src = this.sources.find((s) => s.cle === cle);
                    return { source: cle, periode: 'mois_prec', du: '', au: '', filtres: this.defautsFiltres(src), colonnes: clone(src.colonnes_defaut), format: 'xlsx', synthese: false, dates_fr: true };
                },
                choisirSource(cle) {
                    if (cle === this.spec.source) return;
                    const p = { periode: this.spec.periode, du: this.spec.du, au: this.spec.au, format: this.spec.format, dates_fr: this.spec.dates_fr };
                    this.spec = Object.assign(this.specParDefaut(cle), p);
                },
                // Reprend une spécification enregistrée (modèle, export tout prêt) en la complétant par les valeurs par défaut.
                charger(parametres) {
                    const base = this.specParDefaut(parametres.source);
                    const spec = Object.assign(base, {
                        periode: parametres.periode || base.periode, du: parametres.du || '', au: parametres.au || '',
                        format: parametres.format || 'xlsx', synthese: !!parametres.synthese, dates_fr: parametres.dates_fr !== false,
                    });
                    Object.keys(parametres.filtres || {}).forEach((k) => {
                        if (k in spec.filtres) spec.filtres[k] = parametres.filtres[k] === null ? '' : clone(parametres.filtres[k]);
                    });
                    if (parametres.colonnes) spec.colonnes = this.ordonner(base.source, parametres.colonnes);
                    this.spec = spec;
                    this.etape = 1;
                    this.message = '';
                    this.pole = 'mesure';
                },
                ordonner(cleSource, colonnes) {
                    const src = this.sources.find((s) => s.cle === cleSource);
                    return src.groupes.flatMap((g) => g.colonnes.map((c) => c.cle)).filter((c) => colonnes.includes(c));
                },
                basculerPuce(filtre, valeur) {
                    const liste = this.spec.filtres[filtre];
                    this.spec.filtres[filtre] = liste.includes(valeur) ? liste.filter((v) => v !== valeur) : liste.concat([valeur]);
                },
                basculerColonne(cle) {
                    const choisies = this.spec.colonnes.includes(cle) ? this.spec.colonnes.filter((c) => c !== cle) : this.spec.colonnes.concat([cle]);
                    this.spec.colonnes = this.ordonner(this.spec.source, choisies);
                },
                problemes() {
                    const p = [];
                    if (this.spec.colonnes.length === 0) p.push('Cochez au moins une colonne (étape 4).');
                    this.source().filtres.forEach((f) => {
                        if (f.type === 'chips' && !f.vide_permis && this.spec.filtres[f.cle].length === 0) p.push('Cochez au moins une valeur dans « ' + f.label + ' » (étape 3).');
                    });
                    if (this.source().periode && this.spec.periode === 'perso' && !this.datesValides(this.spec.du, this.spec.au)) p.push('Indiquez des dates valides (étape 2).');
                    return p;
                },
                datesValides(du, au) { return !!du && !!au && du <= au; },

                // ---------- Périodes ----------
                texteCatalogue(id) { const p = this.periodes.find((x) => x.id === id); return p ? p.texte : ''; },
                texteDates(du, au) {
                    if (!this.datesValides(du, au)) return 'dates à compléter';
                    return du.slice(0, 4) === au.slice(0, 4) ? 'du ' + fr(du).slice(0, 5) + ' au ' + fr(au) : 'du ' + fr(du) + ' au ' + fr(au);
                },
                texteCommun() { return this.commune.periode === 'perso' ? this.texteDates(this.commune.du, this.commune.au) : this.texteCatalogue(this.commune.periode); },
                texteSpec() {
                    if (!this.source().periode) return 'toute la liste';
                    return this.spec.periode === 'perso' ? this.texteDates(this.spec.du, this.spec.au) : this.texteCatalogue(this.spec.periode);
                },
                communeValide() { return this.commune.periode !== 'perso' || this.datesValides(this.commune.du, this.commune.au); },

                // ---------- Exports tout prêts ----------
                groupesPrets() {
                    const groupes = [];
                    this.prets.forEach((p) => {
                        let g = groupes.find((x) => x.nom === p.groupe);
                        if (!g) { g = { nom: p.groupe, items: [] }; groupes.push(g); }
                        g.items.push(p);
                    });
                    return groupes;
                },
                urlPret(p) {
                    const q = new URLSearchParams({ periode: this.commune.periode });
                    if (this.commune.periode === 'perso') { q.set('du', this.commune.du); q.set('au', this.commune.au); }
                    return p.url + '?' + q.toString();
                },
                personnaliser(p) {
                    this.modeleEdite = null;
                    this.charger({ source: p.source, periode: this.commune.periode, du: this.commune.du, au: this.commune.au, filtres: p.filtres, colonnes: p.colonnes, format: p.format, synthese: p.synthese, dates_fr: true });
                },
                modifier(m) {
                    this.charger(m.parametres);
                    this.modeleEdite = m;
                    this.enreg.nom = m.nom;
                },
                async supprimer(m) {
                    if (!window.confirm('Supprimer le modèle « ' + m.nom + ' » ? Il disparaîtra pour toute l\'équipe.')) return;
                    const r = await fetch(m.url_suppr, { method: 'DELETE', headers: jsonHeaders });
                    if (r.ok) {
                        this.modeles = this.modeles.filter((x) => x.id !== m.id);
                        if (this.modeleEdite && this.modeleEdite.id === m.id) this.modeleEdite = null;
                        this.messageModele = 'Modèle « ' + m.nom + ' » supprimé.';
                    } else {
                        this.messageModele = 'Suppression impossible pour le moment.';
                    }
                },

                // ---------- Tiroirs ----------
                basculer(i) { this.etape = this.etape === i ? 0 : i; },
                suivant(i) { this.etape = i < 5 ? i + 1 : 0; },
                formatCourt() { const f = this.formats.find((x) => x.cle === this.spec.format); return f ? f.label : ''; },
                nbFiltres() {
                    let n = 0;
                    this.source().filtres.forEach((f) => {
                        if (f.type === 'select') { if (this.spec.filtres[f.cle] !== '') n++; return; }
                        n += f.defaut.filter((v) => !this.spec.filtres[f.cle].includes(v)).length;
                        n += this.spec.filtres[f.cle].filter((v) => !f.defaut.includes(v)).length;
                    });
                    return n;
                },
                resume(i) {
                    switch (i) {
                        case 1: return this.source().label;
                        case 2: return this.texteSpec();
                        case 3: { const n = this.nbFiltres(); return n ? n + ' réglage' + (n > 1 ? 's' : '') + ' modifié' + (n > 1 ? 's' : '') : 'Tout inclus'; }
                        case 4: return this.spec.colonnes.length + ' colonne' + (this.spec.colonnes.length > 1 ? 's' : '');
                        default: return this.formatCourt() + (this.spec.synthese ? ' + synthèse' : '');
                    }
                },

                // ---------- Aperçu ----------
                planifierApercu() {
                    clearTimeout(this.minuteur);
                    if (this.pole !== 'mesure' || this.problemes().length) { return; }
                    this.minuteur = setTimeout(() => this.rafraichirApercu(), 350);
                },
                async rafraichirApercu() {
                    this.erreurApercu = '';
                    try {
                        const r = await fetch(config.routes.apercu, { method: 'POST', headers: jsonHeaders, body: JSON.stringify(this.spec) });
                        if (!r.ok) throw new Error();
                        this.apercu = await r.json();
                    } catch (e) {
                        this.apercu = null;
                        this.erreurApercu = "L'aperçu n'a pas pu être calculé. Vérifiez vos choix.";
                    }
                },

                // ---------- Actions ----------
                charge() { const s = clone(this.spec); if (!this.source().periode || s.periode !== 'perso') { s.du = null; s.au = null; } return s; },
                telecharger() {
                    // Formulaire classique : le navigateur télécharge le fichier sans quitter la page.
                    const f = document.createElement('form');
                    f.method = 'POST'; f.action = config.routes.telecharger; f.style.display = 'none';
                    const ajouter = (nom, valeur) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = nom; i.value = valeur; f.appendChild(i); };
                    ajouter('_token', csrf);
                    const s = this.charge();
                    ['source', 'periode', 'format'].forEach((k) => ajouter(k, s[k]));
                    if (s.du) { ajouter('du', s.du); ajouter('au', s.au); }
                    ajouter('synthese', s.synthese ? '1' : '0');
                    ajouter('dates_fr', s.dates_fr ? '1' : '0');
                    s.colonnes.forEach((c) => ajouter('colonnes[]', c));
                    Object.keys(s.filtres).forEach((k) => {
                        if (Array.isArray(s.filtres[k])) {
                            // Liste vide : un marqueur (valeur vide) évite que le serveur retombe sur la valeur par défaut.
                            if (s.filtres[k].length === 0) ajouter('filtres[' + k + '][]', '');
                            else s.filtres[k].forEach((v) => ajouter('filtres[' + k + '][]', v));
                        }
                        else ajouter('filtres[' + k + ']', s.filtres[k]);
                    });
                    document.body.appendChild(f); f.submit(); f.remove();
                    this.apresTelechargement();
                },
                apresTelechargement() {
                    setTimeout(async () => {
                        try {
                            const r = await fetch(config.routes.historique, { headers: { 'Accept': 'application/json' } });
                            if (r.ok) this.historique = await r.json();
                        } catch (e) { /* l'historique se rafraîchira au prochain chargement */ }
                    }, 2500);
                },
                async envoyer() {
                    this.mail.envoi = true; this.message = ''; this.messageErreur = false;
                    try {
                        const r = await fetch(config.routes.envoyer, { method: 'POST', headers: jsonHeaders, body: JSON.stringify(this.charge()) });
                        const d = await r.json().catch(() => ({}));
                        this.message = d.message || (r.ok ? 'Export envoyé.' : "L'envoi a échoué.");
                        this.messageErreur = !r.ok;
                        if (r.ok) this.apresTelechargement();
                    } catch (e) {
                        this.message = "L'envoi a échoué."; this.messageErreur = true;
                    }
                    this.mail.envoi = false;
                },
                async enregistrer(commeNouveau) {
                    this.enreg.envoi = true; this.message = ''; this.messageErreur = false;
                    const maj = this.modeleEdite && !commeNouveau;
                    try {
                        const r = await fetch(maj ? this.modeleEdite.url_maj : config.routes.modeles, { method: maj ? 'PUT' : 'POST', headers: jsonHeaders, body: JSON.stringify(Object.assign(this.charge(), { nom: this.enreg.nom })) });
                        const d = await r.json().catch(() => ({}));
                        if (r.ok && d.modele) {
                            this.modeles = maj ? this.modeles.map((m) => (m.id === d.modele.id ? d.modele : m)) : this.modeles.concat([d.modele]).sort((a, b) => a.nom.localeCompare(b.nom, 'fr'));
                            this.modeleEdite = d.modele;
                            this.enreg.ouvert = false;
                            this.message = d.message;
                        } else {
                            this.message = (d.errors && Object.values(d.errors)[0][0]) || d.message || "Le modèle n'a pas pu être enregistré.";
                            this.messageErreur = true;
                        }
                    } catch (e) {
                        this.message = "Le modèle n'a pas pu être enregistré."; this.messageErreur = true;
                    }
                    this.enreg.envoi = false;
                },
            };
        }
    </script>
    @endpush
</x-app-layout>
