# cdspbranding

Plugin **GLPI** (`>= 12.0.0`) dédié à la personnalisation visuelle et ergonomique (branding) d'une instance GLPI : titre d'onglet personnalisable, identité visuelle en thèmes clair et sombre (logos bandeau/connexion téléversables, favicon généré automatiquement), bloc d'accueil sur la page de connexion, liens rapides contextuels par interface et héritage multi-entités.

## Fonctionnalités principales

- **Identité visuelle et titres :** définition optionnelle du titre d'onglet navigateur, téléversement de logos bandeau et connexion en variantes fond clair / fond foncé (`PNG/JPG/WEBP`, max 2 Mo) et génération automatique du favicon à la couleur principale du thème GLPI (avec mise en cache serveur). Sans logo personnalisé téléversé, les visuels natifs de GLPI sont conservés.
- **Page de connexion :** injection sécurisée du logo personnalisé et du titre sur l'écran de connexion GLPI (hook `display_login`), avec adaptation automatique au thème clair/sombre.
- **Liens rapides & visibilité :** menu déroulant configurable dans le bandeau avec sous-groupes, indentation, séparateurs et contrôle de visibilité global et par lien (`both`, `helpdesk`, `central`, `none`).
- **Multi-entités & Export/Import JSON autonome :** gestion de l'héritage descendant (`inherit_parent`, `apply_to_children`), export JSON complet embarquant automatiquement les logos personnalisés en base64 (restauration autonome en un seul fichier jusqu'à 12 Mo) et réinitialisation rapide des visuels ou de l'héritage.
- **Configuration harmonisée GLPI 12 / Tabler :** bandeau d'en-tête unifié, navigation par onglets horizontaux (*Visuels*, *Liens rapides*, *Héritage & Export JSON*), aperçu visuel en direct (onglet navigateur, bandeau, écran de connexion) et prévisualisation temps réel du menu *Liens rapides* par interface, compatibles thèmes clair et sombre.
- **Assets dynamiques & statiques GLPI 12 :** exposition des feuilles de styles, scripts et images via le répertoire `public/` (`css/cdspbranding-admin.css`, `css/cdsp.css.php`, `js/cdsp.js.php`, `img/`) avec en-têtes `Cache-Control: private, no-store` et stratégie `Glpi\Http\Firewall`.

## Prérequis

- **GLPI :** version `>= 12.0.0`
- **PHP :** version `>= 8.2`
  - Extensions recommandées : `gd` (génération serveur du favicon) et `fileinfo` (validation MIME des images téléversées)

## Structure du plugin

```text
cdspbranding/
├── .gitattributes
├── .gitignore
├── CHANGELOG.md
├── README.md
├── hook.php
├── setup.php
├── front/
│   └── config.php
├── inc/
│   ├── bootstrap.php
│   └── config.class.php
├── public/
│   ├── css/
│   │   ├── cdsp.css.php
│   │   └── cdspbranding-admin.css
│   ├── img/
│   │   └── .gitkeep
│   └── js/
│       └── cdsp.js.php
└── templates/
    └── config.html.twig
```

## Installation

1. Copier le dossier `cdspbranding` dans le répertoire des plugins GLPI (ex. `/var/lib/glpi/plugins/cdspbranding` ou `<glpi>/plugins/cdspbranding`).
2. Vérifier que le serveur web dispose des droits d'écriture sur `public/img/` pour le téléversement des logos personnalisés (ex. `www-data:www-data`, `755` sur les dossiers, `644` sur les fichiers).
3. Installer et activer le plugin dans GLPI (`Configuration -> Plugins`).
4. Ouvrir la page de configuration du plugin pour téléverser vos logos, personnaliser le titre d'onglet et configurer vos liens rapides par entité.

## Licence

Ce plugin est distribué sous licence **GPLv3+**.
