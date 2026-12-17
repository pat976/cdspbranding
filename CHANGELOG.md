# Changelog

Toutes les modifications notables apportées au plugin **cdspbranding** sont documentées dans ce fichier.

Le format s'appuie sur [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et ce projet suit le [Gestionnaire de versions sémantique](https://semver.org/lang/fr/).

## [Non publié]

## [0.7.4] - 2026-12-17

### Ajouté
- Réinitialisation individuelle de chaque logo (`↻` en bout de champ fichier, comme pour le titre d'onglet) prise en compte en aperçu direct et côté serveur dans `PluginCdspbrandingConfig::saveForEntity()`, en complément du bouton global *Rétablir tous les visuels GLPI*.

### Modifié
- Compactage du bloc *Titre personnalisé de l'onglet* sur une seule ligne horizontale (switch, champ de saisie en lecture seule quand désactivé pour préserver la valeur, bouton `↻` et aide concise).
- Uniformisation des libellés, badges (*Thème sombre* à gauche, *Thème clair* à droite) et textes d'aide sur les 4 cartes de logos.

### Corrigé
- Application fiable du thème sombre/clair sur le fond de l'onglet navigateur simulé (`.cdspb-browser-tab.is-dark-tab` / `.is-light-tab`) sans assombrir la zone environnante.

## [0.7.3] - 2026-12-17

### Ajouté
- Aperçu temps réel enrichi du **favicon** et du **titre d'onglet** dans la carte *Aperçu en direct des visuels* : rendu canvas 64×64 sur la couleur principale détectée du thème GLPI dès la sélection d'un logo bandeau local, vignette agrandie 32×32 + pastille couleur, affichage en direct du titre connecté et du titre de la page de connexion, et mise à jour immédiate de l'onglet navigateur courant (`document.title` et `<link rel="icon">`).

### Corrigé
- Synchronisation automatique du favicon de l'aperçu en direct avec le favicon dynamique généré par `public/js/cdsp.js.php` selon la palette réelle du thème GLPI.
- Limitation du passage en thème sombre de l'aperçu *Onglet du navigateur* au seul fond de l'onglet simulé (sans noircir la zone environnante).
- Regroupement compact du bloc *Favicon* et du bouton *Rétablir les visuels GLPI* sur une seule barre légère sous la grille des logos.

## [0.7.2] - 2026-12-17

### Ajouté
- Sélecteur interactif *Thème clair / Thème sombre* dans la carte *Aperçu en direct des visuels* pour prévisualiser les variantes claires et foncées (onglet navigateur, bandeau GLPI et écran de connexion) indépendamment du thème actif de la session.

### Modifié
- Suppression du bouton redondant *Exporter JSON* dans le bandeau d'en-tête (conservé dans l'onglet *Héritage & Export JSON* ; le bandeau conserve le sélecteur d'entité et le bouton d'activation/désactivation).
- Déplacement de la carte *Aperçu en direct des visuels* en pleine largeur sous la grille des logos (sur 3 colonnes : onglet, bandeau, connexion) par cohérence avec l'onglet *Liens rapides*.

## [0.7.1] - 2026-12-17

### Corrigé
- Passage en pleine largeur du tableau *Liens rapides* avec largeurs minimales dédiées (`min-width: 260px` sur le champ URL, `175px` sur le libellé) afin d'éviter l'écrasement du champ URL sur les écrans standards.

### Modifié
- Déplacement du bouton *Rétablir les visuels GLPI* dans l'onglet *Visuels* (sous le bloc Favicon).
- Réorganisation de l'onglet *Liens rapides* : bloc dédié en tête pour l'« Affichage global du menu », barre d'ajout directement au-dessus du tableau pleine largeur, et carte *Aperçu en direct du menu* placée sous le tableau.

## [0.7.0] - 2026-12-17

### Ajouté
- Feuille de styles statique dédiée `public/css/cdspbranding-admin.css` (chargée via `add_css` indépendamment de `is_enabled`) pour garantir l'habillage GLPI 12 / Tabler de la page Configuration en thèmes clair et sombre.
- Aperçu visuel en direct dans l'onglet *Visuels* (onglet navigateur, bandeau GLPI, écran de connexion et prévisualisation locale immédiate des images sélectionnées avant enregistrement).
- Aperçu interactif temps réel du menu déroulant *Liens rapides* dans l'onglet dédié avec bascule d'interface *Standard* / *Simplifiée* reproduisant le filtrage serveur.

### Modifié
- Harmonisation visuelle GLPI 12 / Tabler de la page Configuration (`templates/config.html.twig`, `inc/config.class.php`) alignée sur la charte `cdspai` : bandeau d'en-tête unifié avec actions et sélecteur d'entité alignés à gauche, onglets horizontaux dédiés (`.cdspb-tabs`, immunisés contre `.nav-tabs`) regroupant *Visuels*, *Liens rapides* et *Héritage & Export JSON*, boutons sobres compatibles clair/sombre et pied de carte unifié avec bouton `Enregistrer` persistant.
- Mémorisation de l'onglet actif de configuration dans `localStorage`.

## [0.6.1] - 2026-12-16

### Corrigé
- Restauration de la détection dynamique côté navigateur de la couleur principale du thème GLPI pour le fond du favicon (`public/js/cdsp.js.php`), avec prise en charge des formats CSS modernes (`rgba`, `hsl`, `oklch`), mise en cache `sessionStorage` et réactualisation au changement de thème.

## [0.6.0] - 2026-12-16

### Ajouté
- Export JSON autonome : le fichier JSON téléchargé embarque désormais les logos personnalisés de l'entité encodés en base64 (`assets`) afin de permettre une restauration complète (titre, liens rapides, icônes Tabler, visibilité et logos) en un seul fichier.
- Restauration automatique des logos embarqués lors de l'import JSON avec validation stricte de sécurité (`base64_decode` strict, taille max 2 Mo par image, vérification MIME réelle `finfo`/`getimagesizefromstring`, dimensions max 4096 px, nettoyage des anciens fichiers).

### Modifié
- Augmentation de la limite d'import JSON de 1 Mo à 12 Mo dans `front/config.php` pour accueillir jusqu'à 4 logos encodés en base64.
- Conservation d'un aperçu JSON léger (sans base64) dans la zone texte de `templates/config.html.twig` et gestion fluide des fichiers JSON volumineux (> 512 Ko) sans blocage navigateur.

## [0.5.3] - 2026-12-16

### Ajouté
- Ajout de `README.md` et `CHANGELOG.md` à la racine du dépôt.
- Mise en cache serveur du favicon généré par GD (`getFaviconFromBanner()`).
- Confirmation utilisateur avant réinitialisation de l'héritage ou des visuels.

### Sécurité
- Suppression de l'endpoint legacy `front/config.form.php` dépourvu de contrôle de droits.
- Validation stricte des schémas d'URL des liens rapides (`http://`, `https://` ou chemin relatif `/`) côté serveur et client afin d'empêcher les injections XSS (`javascript:`, `data:`).
- Contrôle d'accès par entité (`Session::haveAccessToEntity`) dans `front/config.php` et filtrage de la liste des entités accessibles dans `getEntitiesOptions()`.
- Passage de l'export JSON en `POST` (suppression du jeton CSRF de l'URL `GET`) et limitation de taille (1 Mo) à l'import JSON.
- Validation renforcée des images téléversées (`UPLOAD_ERR_OK`, taille max 2 Mo, vérification MIME `finfo`/`getimagesize`, dimensions max, nettoyage des anciens fichiers).
- Encodage sécurisé `json_encode(..., JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)` dans `setup.php` et `public/js/cdsp.js.php`, et construction DOM sécurisée sans `innerHTML`.
- Durcissement de la validation des chemins d'assets (protection anti-traversée et liste blanche d'extensions image).

### Corrigé
- Correction d'une erreur SQL lors de la réinitialisation des visuels (`resetDefaultVisuals()`) sur une entité sans enregistrement propre.
- Correction de la résolution d'héritage multi-entités (`resolveForEntity()`) : prise en compte effective de `apply_to_children` et parcours des ancêtres du parent le plus proche vers la racine.
- Correction du contraste du menu déroulant *Liens rapides* et des blocs de configuration en thème sombre, ainsi que du positionnement dans la barre latérale (`aside`).
- Correction des faux positifs de masquage au clic sur un lien contenant « déconnexion » ou « logout », de la fuite d'écouteurs `click` sous Turbo/HTMX, de la resynchronisation du titre sous Turbo et du bouton *Copier* hors HTTPS.

### Modifié
- Alignement GLPI `>= 12.0.0` : déclaration `Glpi\Http\Firewall` pour `css/cdsp.css.php` et `js/cdsp.js.php`, chemins d'assets sans préfixe `/public/`, migration DDL via `Migration` dans `hook.php`, en-têtes `Cache-Control: private, no-store` et suppression du monkey-patch global `HTMLImageElement.prototype.src`.
- Neutralisation des valeurs par défaut (titre vide, liens rapides génériques désactivés, conservation des visuels natifs GLPI tant qu'aucun logo personnalisé n'est téléversé) pour publication open-source.
- Mise à jour de `.gitignore` (`public/img/*` hors `.gitkeep`, `*.tar.gz`, `backups/`, `releases/`) et `.gitattributes` (`*.twig`, `*.png binary`).

### Supprimé
- Suppression des logos personnalisés par défaut dans `public/img/` et des URLs / références organisationnelles internes du code et de la documentation.
- Suppression de `front/config.form.php` et de la constante erronée `GLPI_SKIP_HELPDRESK_CHECK` dans `inc/bootstrap.php`.

## [0.5.2] - 2026-12-15

### Modifié
- Évolutions de la configuration (`inc/config.class.php`, `front/config.php`, `templates/config.html.twig`), du hook (`hook.php`) et des assets (`public/css/cdsp.css.php`, `public/js/cdsp.js.php`) pour GLPI `>= 12.0.0`.

[Non publié]: https://github.com/pat976/cdspbranding/compare/v0.7.4...HEAD
[0.7.4]: https://github.com/pat976/cdspbranding/compare/v0.7.3...v0.7.4
[0.7.3]: https://github.com/pat976/cdspbranding/compare/v0.7.2...v0.7.3
[0.7.2]: https://github.com/pat976/cdspbranding/compare/v0.7.1...v0.7.2
[0.7.1]: https://github.com/pat976/cdspbranding/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/pat976/cdspbranding/compare/v0.6.1...v0.7.0
[0.6.1]: https://github.com/pat976/cdspbranding/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/pat976/cdspbranding/compare/v0.5.3...v0.6.0
[0.5.3]: https://github.com/pat976/cdspbranding/releases/tag/v0.5.3
[0.5.2]: https://github.com/pat976/cdspbranding/releases/tag/v0.5.2
