# Agenda MDNI — « Floppy Bord » (guide de contribution)

Agenda de l'association MDNI Calaisis (événements, salles, animateurs, congés, horaires). Application **Laravel 12**,
Blade + Bootstrap 5 / thème **Tabler** + Alpine.js, FullCalendar, Yajra DataTables. Dépôt :
`github.com/FaeNoRi/agenda-mdni` (branche `main`). Outil frère : « Floppy là » (liste de présence, lien dans la barre de navigation).
Tout est **en français** (interface, commentaires, messages de commit).

## Environnement local (Windows / Laragon)

- Le `php` du PATH est 8.2 : **utiliser PHP 8.4** — `C:\laragon\bin\php\php-8.4.7-nts-Win32-vs17-x64\php.exe`.
  Le serveur OVH tourne en **PHP 8.5** (Laragon a `php-8.5.12-nts-Win32-vs17-x64`, sans `mbstring` activé par défaut :
  `-d extension_dir=… -d extension=mbstring -d extension=openssl …`).
- Tests : `php artisan test` (PHPUnit, SQLite en mémoire, ~20 s). Tous les tests doivent passer avant tout commit.
- Le `.env` du dépôt = **configuration de production** (MySQL OVH, injoignable depuis le poste). Ne jamais lancer de commande
  destructive (`migrate:fresh`…) dessus. **Ne jamais afficher de valeur du `.env`** (ni `cat`, ni `Read`, ni `grep` sans `-o`) :
  uniquement les noms de variables (`grep -oE "^[A-Z_]+=" .env`).

## Vérifier un changement en local (rituel)

1. Sauvegarder `.env`, le remplacer par un `.env` temporaire (`APP_ENV=local`, `DB_CONNECTION=sqlite` + fichier
   `database/session-temp.sqlite`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`,
   même `APP_KEY`), puis `artisan migrate --force` et semer quelques données via `artisan tinker`.
2. Lancer `artisan serve --port=8391` (via `.claude/launch.json` + `preview_start`) et piloter le navigateur intégré.
   Un utilisateur déjà connecté est redirigé par `/login` : se déconnecter avant de changer de compte.
3. **Tout restaurer** : `.env` d'origine, supprimer le sqlite/la sauvegarde/le `launch.json`, `artisan view:clear`, relancer les tests.

## Déploiement (aucune automatisation)

Pas d'accès SSH, **FTP uniquement**, et l'utilisateur ne modifie plus jamais le serveur en direct. Après chaque changement :
commit + push sur `main`, puis **donner la liste exacte des fichiers à envoyer en FTP**. Si une migration est nécessaire,
fournir le SQL équivalent (phpMyAdmin) et rappeler de l'appliquer **avant** l'envoi des fichiers. Ne pas toucher à
`.vscode/sftp.json` / upload automatique (supprimé volontairement).

Une fois l'envoi FTP confirmé par l'utilisateur, poser un tag annoté local `livraison-AAAA-MM-JJ` sur le commit livré :
la liste de la livraison suivante se calcule depuis ce tag (`git diff --name-status <tag>..HEAD`). Aucun tag avant le
2026-12-10 : pour la première livraison, demander à l'utilisateur le commit de la dernière livraison.

Dossier à envoyer : `bash C:/Users/ClementDeloison/.claude/tools/livraison-ftp.sh agenda-mdni` produit `_livraisons/<AAAA-MM-JJ>/` (ignoré par git) :
`fichiers/` (arborescence du serveur, à glisser d'un bloc dans FileZilla), `A-SUPPRIMER.txt`, `MIGRATIONS.txt`, `LISEZMOI.txt`.
Un dossier par jour (reconstruit, cumulé), 10 gardés ; `vendor/composer/autoload_*.php` ajoutés si une classe est créée,
renommée ou supprimée ; si `composer.lock` change, le dossier ne suffit pas (alerte en tête de `LISEZMOI.txt`).
Paquet ajouté : envoyer aussi les dossiers `vendor/<paquet>` concernés, tout `vendor/composer/` **et `vendor/autoload.php`**,
et `bootstrap/cache/packages.php` + `services.php` régénérés en local (ignorés par Git) — sinon le service provider du paquet
n'est pas découvert en production.
- **`vendor/autoload.php` et `vendor/composer/autoload_real.php` partent toujours ensemble** : le premier appelle
  `ComposerAutoloaderInit<suffixe>` défini par le second, et le suffixe est propre à chaque installation (celui du serveur
  diffère de celui du poste). Livrer l'un sans l'autre = erreur 500 sur tout le site, sans rien dans `laravel.log`
  (incident du 12/12/2026). `livraison-ftp.sh` les joint désormais et vérifie le suffixe.
- `vendor/composer/` : régénérer avec `dump-autoload --optimize --no-dev --no-scripts`. `bootstrap/cache/*.php` : sans les paquets
  de dev (filtrer temporairement `vendor/composer/installed.json` des `packages-dev`, supprimer les deux fichiers,
  `artisan package:discover`, puis tout restaurer), sinon le site plante sur un fournisseur absent du serveur.
- Avant d'envoyer du `vendor/`, démarrer une copie « comme en production » : code du commit livré + `composer install --no-dev`
  + contenu de `fichiers/` par-dessus, en **PHP 8.5** (version du serveur OVH), et appeler `/login`.
- dompdf : si le PDF échoue en production, créer `storage/fonts/` (inscriptible).

## Conventions et pièges propres au projet

- **Couleur de thème par utilisateur** : `users.theme` → `--tblr-primary` (`layouts/app.blade.php`). Utiliser `btn-primary` /
  `btn-outline-primary`, jamais une couleur fixe pour l'accent de l'interface.
- **Icônes** : la police d'icônes Tabler n'est **pas** chargée → SVG en ligne (`resources/views/dashboard/partials/icon-*.blade.php`).
- **Pas de build front en production** : préférer utilitaires Bootstrap/Tabler ou CSS dans la vue plutôt que de nouvelles classes Tailwind.
- **« Toute l'équipe »** = un seul utilisateur d'`id = 0` (pas un envoi à chaque membre) ; `is_equipe` identifie les vrais membres.
  Dans les formulaires, l'utilisateur 16 et la salle 0 sont les premières options par défaut.
- **Types d'événement** : couleurs dans `EvenementController::EVENT_TYPE_COLORS` ; l'annulation est stockée `Annule`
  (le modèle accepte aussi `Annulé`, voir `Evenements::isCancelled()`). Un événement annulé n'affiche aucune pastille et ne génère aucun conflit.
  Un nouveau type se déclare à trois endroits : `EVENT_TYPE_COLORS`, `SendEventEmailService::getColor` et l'`<option>` de
  `evenements/_form.blade.php` (plus la liste des types « atelier » qui affichent « Type de public » : `Atelier`, `Ateliers - Scolaires`).
  `AventBilan::ATELIERS` est volontairement limité à `Atelier` et `FN-Atelier`.
- **Formulaire événement** (`evenements/_form.blade.php`) : création et modification passent par `validateEvent()` +
  `syncRelations()` (lignes vides ignorées, doublons fusionnés). La disponibilité (`/evenements/disponibilites`) exclut l'événement édité (`exclude`).
- **Pastilles** (participation / photos / objets à remettre) : partial `dashboard/partials/event-flags.blade.php`, couleur du type,
  rouge si un objet reste « A faire ». CSS dans `dashboard/dashboard.blade.php`.
- **E-mails d'événement** : `SendEventEmailService` (situations created/updated/cancelled/added/removed/reinstated, ne lève jamais
  d'exception), ICS via `App\Services\IcsBuilder` (RFC 5545 : METHOD, SEQUENCE, UID stable), envoi par Brevo.
- **Page Exporter** (`/export`, route `export.form`) : tout passe par `App\Services\Export\ExportRegistre`, en **liste blanche**
  (sources, filtres, valeurs, colonnes, formats, périodes) ; une nouvelle source = une classe `Sources/*` déclarée dans
  `ExportRegistre::sources()`. Aucun nom de champ ni de modèle ne vient de la requête. Modèles et historique (`tolerant: true`)
  ignorent les valeurs devenues invalides ; un filtre à pastilles qui peut être vide porte `vide_permis`. Protection anti-formule
  (`ExportService::proteger()`) seulement pour xlsx/csv. PDF via `barryvdh/laravel-dompdf`.
  Envoi par e-mail : destinataire **fixe** `config('services.brevo.export_destinataire')` (défaut `contact@mdnicalaisis.com`),
  jamais d'adresse libre. Le Service civique peut exporter mais ni envoyer ni gérer les modèles (`RestrictCivique`).
- **Brevo avec pièce jointe** : `App\Services\BrevoMailer` (utilisé par la page Exporter et `PresenceController::exportStats`).
- **« FN »** = Fracture numérique : en toutes lettres dans les intitulés, `FN-RDV` / `FN-Atelier` dans les badges et les valeurs exportées.
- **x-show + classes Bootstrap `d-*`** : `d-flex` & co. sont en `!important` et empêchent Alpine de masquer l'élément ; envelopper
  ou ajouter une règle comme `.ex [style*="display: none"] { display: none !important; }` (voir `export/index.blade.php`).
- **Thèmes saisonniers** : déclarés dans `config/saisons.php` (dates incluses, clé de 10 caractères au plus, dessin du pin's dans
  `profile/partials/pins/`), logique dans `App\Support\Saison`. Pendant sa saison, un thème s'applique à tous (sauf « Classique ») ;
  ensuite il reste en pin's dans le profil. Rien ne revient tout seul l'année suivante : une nouvelle saison = une nouvelle entrée.
  Seul le décor `noel` existe : un autre décor demande ses vues et son branchement dans les layouts et Floppy Là.
  Les personnes restées sur un ancien pin's reçoivent `site.saison` (via `notifications:rappels`, 7 premiers jours de la saison).
- Modales du dashboard : pas de `modal-blur` (flou GPU coûteux en 2K).
- Tests : chaque correctif ou fonctionnalité s'accompagne d'un test (`tests/Feature`).
