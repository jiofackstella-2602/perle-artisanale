# Architecture technique — Site vitrine STELLBAGS

> Document produit par l'**Agent Architecte**. Les noms techniques écrits ici sont
> **contraignants** pour les agents Front-end, Back-end, QA et DevOps. Un agent qui a
> besoin d'un autre nom le signale, il ne le change pas de son côté.

- **Version** : 0.9
- **Dernière mise à jour** : 28/12/2026
- **Statut** : rédigé
- **Changements de la v0.9** : alignement sur la documentation de B-31 dans l'en-tête de
  `inc/mail.php` (commit `2ded278`, rapport QA `docs/qa/2026-12-28-correction-b31.md`, points
  I-37 à I-42) : B-31 clos sous réserve de `php -l` (constat documentaire seulement, risque
  suivi par T-22 et Q-A14) ; lignes de B-30 et B-31 décalées ; 12.6 ne cite plus que B-32 ;
  B-34 ajouté ; 10.1 précisé (600 s pour la fin du message).
- **Historique** : v0.8 du 28/12/2026 (alignement sur la correction des commentaires de
  `inc/mail.php`, B-29, B-30, commit `0f0aa79`, points I-29 à I-36 : B-29 et B-30 clos sous
  réserve de `php -l`, exception écrite pour les corrections de commentaires seuls ; 10.1
  précisé [B-32, B-33]). v0.7 du 28/12/2026 (alignement sur les corrections R-4 et R-5, commits
  `9deb660` et `fdc79c8`, points I-17 à I-28 : constante `STELLBAGS_SMTP_DELAI`, fonctions
  `stellbags_remettre_jeton()`, `stellbags_filet_envoi()`, `stellbags_filet_envoi_arret()`,
  `stellbags_smtp()` nommée ; règle de réglage du délai (10.1) ; tests T-18 à T-22 ; Q-A14,
  Q-A15 ; B-25 à B-31 ouverts). v0.6 du 22/12/2026 (alignement sur les corrections E-1, E-2, B-1, B-2 et
  R-1, commits `38ef095`, `8fc4d18`, `9bda3d0`, points I-1 à I-16 : `stellbags_logo_complet()`,
  `stellbags_pages_sans_cache()`, `stellbags_signer_instant()`, `stellbags_titre_brut()`,
  `stellbags_empreinte_saisie()`, champ `stellbags_signature`, clé `instant`, paramètre
  `$envoyer`, contenu du transient du jeton ; S14 et B-14 en attente de décision). v0.5 du
  22/12/2026 (alignement sur `docs/specifications.md` v1.1 : trois
  catégories, une seule formation, plus de texte T6 ; « thème autonome » ; noms du code
  reportés ; règle de cache des pages à formulaire ; écarts E-1 à E-25). v0.4 du 20/12/2026
  (catégorie Cérémonie et taxonomie couleur retirées).
- **Sources** : `CLAUDE.md` (relu le 28/12/2026), `docs/specifications.md` v1.1,
  `docs/charte.md` v0.3, `docs/Cahier des charges - Site vitrine STELLBAGS.pdf`, code du thème
  `wordpress/wp-content/themes/stellbags/` relu le 28/12/2026 au commit `2ded278`
  (`inc/mail.php` relu en entier pour la v0.9 ; `inc/formulaires.php` relu en entier pour la
  v0.7, inchangé depuis ; le reste du thème n'a pas changé depuis `9bda3d0`), rapports
  `docs/qa/2026-12-22-corrections-e1-e2.md`, `docs/qa/2026-12-22-corrections-b1-b2.md`,
  `docs/qa/2026-12-22-correction-r1.md`, `docs/qa/2026-12-22-correction-r4.md`,
  `docs/qa/2026-12-28-correction-r5.md`, `docs/qa/2026-12-28-corrections-b29-b30.md`,
  `docs/qa/2026-12-28-correction-b31.md`.
- **Dépend de** : `docs/charte.md` v0.3, dont le gabarit d'image est figé. Les tailles de la
  section 9.2 en sont reprises telles quelles.

**Conventions de lecture**

| Marque | Signification |
|---|---|
| `À COMPLÉTER` | Information que l'Architecte ne peut pas décider seul. Regroupées en section 12. |
| `À VÉRIFIER` | Nom d'extension, de fonction ou de comportement à confirmer avant d'écrire du code. |
| [S-x] | Renvoi à la section x de `docs/specifications.md`. |
| [E-n] | Renvoi à l'écart n entre ce document et le code (section 12.5). |
| [B-n], [R-n] | Renvoi à un bug relevé par la QA, suivi en section 12.5. |
| Sn (sans tiret ni crochets) | Scénario n des rapports QA sur les formulaires (S14 : retour arrière après une confirmation). |

---

## 1. Vue d'ensemble

### 1.1 Principe

**WordPress sur hébergement mutualisé**, **thème autonome** léger écrit à la main, sans
constructeur de pages et sans framework CSS. Décision validée, non rediscutée (`CLAUDE.md`
section 2, décision du 18/12/2026, voir 1.3).

Le site est entièrement **servi en pages HTML mises en cache**, sauf les deux pages qui
portent un formulaire (Sur mesure et Formation, voir 9.3). Le PHP ne s'exécute à chaque
visite que pour l'administration, pour ces deux pages et pour le traitement des envois.
Aucune page publique ne dépend de JavaScript pour afficher son contenu : le JavaScript
n'ajoute que du confort (agrandissement des photos, fermeture du menu au clavier ou au clic
extérieur).

Le site n'est **pas une boutique** : ni panier, ni paiement, ni compte client, ni stock
[S-8.1, RG-06]. Le parcours clé est accueil → catalogue → fiche produit → WhatsApp [S-2.2].

### 1.2 Les trois couches

| Couche | Ce qu'elle contient | Agent responsable |
|---|---|---|
| Contenu | CPT, taxonomie, champs personnalisés, réglages du site | Back-end |
| Gabarits | Fichiers PHP du thème, HTML produit | Front-end, à partir des maquettes UX/UI |
| Exploitation | Hébergement, cache, https, sauvegardes, statistiques | DevOps |

### 1.3 Thème autonome — décision tranchée

**Décision de la direction de projet, 18/12/2026 : thème autonome, pas thème enfant.**
Un thème enfant suppose un thème parent : il nous rendrait dépendants de ses mises à jour et
chargerait sa feuille de style entière, ce qui coûte directement sur le budget de 3 secondes
en 3G. Nous écrivons un thème **autonome** dans `wordpress/wp-content/themes/stellbags/`.

Conséquence : les mises à jour de sécurité portent sur le cœur de WordPress et les
extensions, pas sur le thème, qui est notre code. C'est cohérent avec RG-45 (reprise du site
par un autre développeur) [S-6.6].

`CLAUDE.md` section 2 dit « thème autonome léger » depuis le 18/12/2026. Q-A1 est close.
La fiche de l'Agent Architecte (`.claude/agents/`) parle encore de « thème enfant » : c'est
`CLAUDE.md` qui fait foi (voir 12.6).

### 1.4 Versions

| Élément | Version visée | Remarque |
|---|---|---|
| WordPress | 6.4 ou plus | Images `lazy` et `fetchpriority` gérées par le cœur |
| PHP | 8.1 ou plus | Le code utilise `str_starts_with` (PHP 8.0 minimum). À confirmer avec l'hébergeur retenu (Q-A2) |
| MySQL ou MariaDB | version standard de l'hébergeur | Aucun besoin particulier |

### 1.5 Constantes du thème

| Constante | Valeur | Fichier |
|---|---|---|
| `STELLBAGS_VERSION` | `'0.1.0'` : sert au numéro de version des fichiers CSS et JS. À augmenter à chaque livraison, sinon les navigateurs gardent l'ancienne feuille [E-23] | `functions.php` |
| `STELLBAGS_DIR` | `get_template_directory()` | `functions.php` |
| `STELLBAGS_DELAI_MINIMAL` | `3` secondes entre affichage et envoi d'un formulaire | `inc/formulaires.php` |
| `STELLBAGS_TAILLE_MAX` | `8388608` octets (8 Mo), photo d'inspiration | `inc/formulaires.php` |
| `STELLBAGS_SMTP_*` | voir 10.2 : déclarées dans `wp-config.php`, **jamais dans le dépôt**. Dont `STELLBAGS_SMTP_DELAI`, facultative (délai SMTP, 15 s si absente) | — |

---

## 2. Arborescence du thème

```
wordpress/wp-content/themes/stellbags/
├── style.css                     en-tête du thème + styles (fichier unique)
├── functions.php                 point d'entrée : constantes + require_once des fichiers de inc/
├── README.md                     notes du Back-end (installation, points de vigilance)
├── screenshot.png                À COMPLÉTER : absent du code au 22/12/2026 (facultatif)
│
├── header.php                    en-tête commun : logo, menu (balise details), lien d'évitement
├── footer.php                    pied de page, réseaux, pages légales, bouton WhatsApp flottant
├── index.php                     gabarit de secours exigé par WordPress
├── front-page.php                accueil
├── archive-produit.php           catalogue /creations/
├── taxonomy-categorie-produit.php  page d'une catégorie /creations/<slug>/
├── single-produit.php            fiche produit
├── page.php                      pages de texte : Atelier, Mentions légales, Données personnelles
├── page-sur-mesure.php           Sur mesure + formulaire de devis
├── page-formation.php            Formation + formulaire d'inscription
├── page-realisations.php         galerie Réalisations
├── page-contact.php              Contact, horaires, livraison
├── 404.php                       page introuvable
│
├── inc/                          code PHP, un fichier par sujet
│   ├── setup.php                 supports du thème, menus, pages créées à l'activation
│   ├── assets.php                chargement des styles, scripts et polices
│   ├── images.php                tailles déclarées, galerie, photo principale, visuel neutre
│   ├── post-types.php            CPT produit, formation, session, realisation
│   ├── taxonomies.php            catégorie de produit, ses trois termes, liste déroulante
│   ├── meta-produit.php          champs d'un produit, contrôles de publication, Dupliquer
│   ├── meta-formation.php        champs formation et session
│   ├── meta-realisation.php      champs d'une réalisation
│   ├── reglages.php              page Réglages → STELLBAGS
│   ├── roles.php                 rôle « gerante » et capacités
│   ├── requetes.php              pre_get_posts, produits masqués, sessions, plan de site, cache
│   ├── whatsapp.php              fabrication des liens wa.me
│   ├── affichage.php             fonctions d'aide des gabarits (prix, menu, textes T1-T8, logos)
│   ├── seo.php                   titre, description, balises de partage
│   ├── mail.php                  réglage SMTP, envoi des demandes
│   └── formulaires.php           devis et inscription : validation et envoi
│
├── gabarits/                     fragments réutilisables (get_template_part)
│   ├── carte-produit.php
│   ├── liste-produits.php        corps commun du catalogue et des catégories
│   ├── bloc-filtres.php
│   ├── bloc-produits-similaires.php
│   ├── formulaire-devis.php
│   └── formulaire-inscription.php
│
├── js/
│   ├── menu.js                   Échap et clic extérieur referment le menu
│   └── lightbox.js               agrandissement des photos
│
├── fonts/                        deux fichiers WOFF2, licence SIL OFL (charte 2.1)
│   ├── cormorant-garamond-600.woff2
│   ├── dancing-script-600.woff2
│   └── README.md
│
└── img/
    ├── produit-sans-photo.svg    visuel neutre quand un produit n'a pas de photo (US-30)
    ├── logo-marque.png           emblème 96 px : barre du haut, icône d'onglet
    ├── logo-stellbags.png        emblème en grand, accueil
    ├── logo-stellbags.svg        filet de secours si un PNG manque
    └── partage-defaut.jpg        À CRÉER : aperçu de partage par défaut, 1200 × 630 [E-4]
```

**Règle** : `functions.php` ne contient que des constantes et des `require_once`. Aucune
logique n'y est écrite. Chaque fichier de `inc/` est autonome et porte un commentaire
d'en-tête de quelques lignes disant ce qu'il fait.

**Emplacements de menu** déclarés dans `inc/setup.php` : `principal` (Accueil + six
rubriques) et `pied`. Sans menu réglé dans l'administration, `stellbags_menu_principal()`
affiche les sept entrées dans l'ordre de [S-3.1]. L'emplacement `pied` est déclaré mais pas
utilisé par `footer.php` [E-24].

**Pages créées à l'activation** (`stellbags_pages_obligatoires()`, `inc/setup.php`) :
`accueil`, `sur-mesure`, `formation`, `realisations`, `atelier`, `contact`,
`mentions-legales`, `donnees-personnelles`. La page `accueil` devient la page d'accueil
statique (`show_on_front = page`). L'activation ne remplace jamais un texte déjà saisi.

---

## 3. Types de contenu et taxonomies

### 3.1 Tableau de synthèse

| Type | Nom technique | Public | Archive | Pourquoi |
|---|---|---|---|---|
| Produit | `produit` | oui | `/creations/` | Le catalogue [S-3.2] |
| Niveau de formation | `formation` | non | — | Une seule formation aujourd'hui [S-4.6] ; la structure en accepte plusieurs |
| Session de formation | `session` | non | — | Une date de début par session ; aucune publiée par choix de la cliente [S-4.6] |
| Réalisation | `realisation` | non | — | Galerie d'inspiration [S-4.7] |

`Public : non` signifie que le contenu n'a pas de page à lui : il est affiché à l'intérieur
d'une page, et son adresse directe renvoie une 404. C'est voulu : le CDC ne demande pas de
page par session ni par photo de galerie.

### 3.2 CPT `produit`

| Argument | Valeur | Raison |
|---|---|---|
| `public` | `true` | Fiche produit publique |
| `has_archive` | `'creations'` | L'archive devient `/creations/` |
| `rewrite` | `[ 'slug' => 'creations/produit', 'with_front' => false ]` | Sépare définitivement l'adresse d'un produit de celle d'une catégorie [S-3.2] |
| `menu_icon` | `'dashicons-products'` | Icône du cœur de WordPress |
| `menu_position` | `20` | — |
| `supports` | `[ 'title', 'editor', 'thumbnail' ]` | Titre = nom du produit ; éditeur = description ; image mise en avant = photo principale |
| `show_in_rest` | `true` | Édition moderne, et administration utilisable sur téléphone |
| `capability_type` | `[ 'produit', 'produits' ]` | Forme singulier/pluriel : donne `edit_produits`, `publish_produits`, etc. [E-6] |
| `map_meta_cap` | `true` | Obligatoire avec un `capability_type` personnalisé |
| `exclude_from_search` | `false` | — |
| `labels` | tous en français | US-100 : écrans en français |

Les CPT `formation`, `session` et `realisation` utilisent **le même `capability_type`**
`[ 'produit', 'produits' ]` : la gérante qui peut gérer les produits peut gérer la formation,
les sessions et la galerie, sans liste de droits supplémentaire. `session` est rangé sous le
menu de `formation` (`show_in_menu => 'edit.php?post_type=formation'`).

| CPT | `supports` |
|---|---|
| `formation` | `[ 'title', 'editor', 'page-attributes' ]` (l'ordre sert à trier les niveaux) |
| `session` | `[ 'title' ]` |
| `realisation` | `[ 'title', 'thumbnail' ]` |

### 3.3 Taxonomie

| Taxonomie | Nom technique | Hiérarchique | Rewrite | Variable de requête | Termes |
|---|---|---|---|---|---|
| Catégorie de produit | `categorie-produit` | `true` | `[ 'slug' => 'creations', 'with_front' => false ]` | `categorie` | Trois, fixés [S-6.1 RG-01] |

Autres arguments, fixés par le code et retenus [E-7] :

| Argument | Valeur | Raison |
|---|---|---|
| `query_var` | `'categorie'` | Nom court et sans tiret pour le filtre en `GET` : `/creations/?categorie=sacs` |
| `capabilities` | `manage_terms`, `edit_terms`, `delete_terms` → `manage_categories_produit` ; `assign_terms` → `assign_categories_produit` | La gérante classe un produit mais ne crée, ne renomme ni ne supprime une catégorie |
| `meta_box_cb` | `'stellbags_meta_box_categorie'` | Liste déroulante : une seule catégorie par produit |
| `show_admin_column` | `true` | Catégorie visible dans la liste des produits |

**La taxonomie `couleur` a été retirée le 20/12/2026** à la demande de Dakris, avec son
filtre, son gabarit `taxonomy-couleur.php` et ses capacités `manage_couleurs` /
`assign_couleurs`. **La catégorie Cérémonie a été retirée le même jour** : les sacs de
mariée sont rangés dans Sacs. Ne réintroduire ni l'une ni l'autre sans le demander à Dakris
(`CLAUDE.md` section 2).

**Termes de `categorie-produit`**, définis une fois dans `stellbags_categories()`
(`inc/taxonomies.php`), créés à l'activation du thème par `stellbags_creer_categories()` et
non modifiables par la gérante. L'ordre du tableau est l'ordre d'affichage partout (accueil,
filtre, formulaire de devis).

| Nom affiché | Slug | Source |
|---|---|---|
| Sacs | `sacs` | [S-3.2]. Reçoit les sacs de mariée et de cérémonie depuis le 20/12/2026 |
| Porte-clés | `porte-cles` | [S-3.2] |
| Accessoires | `accessoires` | [S-3.2] |

**Slug interdit** : un terme de `categorie-produit` ne peut jamais avoir le slug `produit`,
sinon son adresse entrerait en conflit avec celle des fiches produit. Le filtre
`pre_term_slug` (fonction `stellbags_refuser_slug_produit`) le remplace par `produit-2`.
Seul un administrateur peut créer un terme, donc le cas ne se présente qu'à lui [E-8].

**Catégorie unique et obligatoire** : la taxonomie est hiérarchique, donc WordPress
afficherait des cases à cocher. Le thème les remplace par une **liste déroulante** et ne
conserve qu'un terme à l'enregistrement. Un produit sans catégorie ne peut pas être publié
(4.2). Décision du 18/12/2026 sur Q4 [S-9.1].

**Un produit par coloris** : décidé le 18/12/2026 pour que le filtre couleur ne soit pas
menteur. **Ce filtre ayant été retiré le 20/12/2026, la règle n'est plus obligatoire** : la
gérante crée une fiche par coloris si elle veut montrer chaque couleur en photo, sinon une
seule fiche suffit. La liste des produits garde l'action **Dupliquer**
(`admin.php?action=stellbags_dupliquer`) : la copie reprend la catégorie, les champs et les
photos, laisse la référence vide et part en brouillon.

**Volume attendu** : 40 à 60 produits (décision du 18/12/2026 sur Q3), soit 4 à 5 pages de
12. La pagination ne change pas.

### 3.4 Rôle et capacités

| Capacité | Rôle `gerante` | `administrator` | Sert à |
|---|---|---|---|
| `edit_produits`, `edit_others_produits`, `edit_published_produits`, `edit_private_produits` | oui | oui | Modifier produits, formations, sessions, réalisations |
| `publish_produits`, `read_private_produits`, `create_produits` | oui | oui | Publier, créer, Dupliquer |
| `delete_produits`, `delete_others_produits`, `delete_published_produits`, `delete_private_produits` | oui | oui | Supprimer |
| `assign_categories_produit` | oui | oui | Choisir la catégorie d'un produit |
| `manage_categories_produit` | **non** | oui | Créer, renommer, supprimer une catégorie |
| `manage_stellbags` | oui | oui | Page Réglages → STELLBAGS |
| `upload_files` | oui | oui | Envoyer des photos |
| `edit_pages`, `edit_others_pages`, `edit_published_pages`, `publish_pages` | oui | oui | Modifier les textes des pages (Atelier, Contact, pages légales…) |

Le rôle est créé par `stellbags_creer_role_gerante()` à l'activation. Il n'a ni
`install_plugins`, ni `edit_themes`, ni `create_users`. Les menus Articles, Commentaires et
Outils sont retirés de son administration.

---

## 4. Champs personnalisés

### 4.1 Comment les champs sont faits

**Décision : champs écrits à la main**, en boîtes d'édition natives de WordPress
(`add_meta_box`), et déclarés avec `register_post_meta` pour être disponibles partout.
C'est ce que fait le code (`inc/meta-produit.php`).

Pourquoi pas une extension de champs (type ACF) : elle ajoute une dépendance pour une
douzaine de champs simples, et RG-45 demande qu'un autre développeur puisse reprendre le
site. Les écrans natifs de WordPress sont utilisables sur un téléphone de 360 px, ce qui est
l'exigence réelle (US-100), **à une exception près** : le choix des photos supplémentaires,
qui doit passer par le sélecteur de médias de WordPress et non par une saisie d'identifiants
[E-3].

Q-A3 est appliquée dans le code ; sa confirmation par la direction reste à acter (12.1).

### 4.2 Champs d'un produit

Tous préfixés `stb_`, stockés en méta de type `string`. « Obligatoire » reprend [S-5.1] :
**Oui** bloque la publication (le produit repasse en brouillon et un message nomme le champ),
**Attendu** est demandé sans bloquer, **Non** est facultatif.

| Nom technique | Type | Obligatoire | Défaut | Où il s'affiche |
|---|---|---|---|---|
| *titre du contenu* | texte | Oui | — | Fiche, carte, message WhatsApp, balise de partage |
| *terme de `categorie-produit`* | un des 3 termes | Oui | aucun | Fil d'ariane, fiche, choix du message WhatsApp, produits similaires |
| `stb_reference` | texte, unique | Oui | vide | Fiche, carte, message WhatsApp |
| *image mise en avant* | média | Oui à la publication | — | Carte, fiche, balise de partage |
| `stb_galerie` | ID de médias séparés par des virgules, 5 au maximum | Non | vide | Fiche : photos 2 à 6 |
| *texte alternatif* (champ natif du média) | texte | Non | nom du produit si vide | Attribut `alt` de la photo principale |
| `stb_mode_prix` | choix : `fixe`, `a_partir_de` | Oui | `fixe` | Carte, fiche |
| `stb_montant` | entier, > 0 | Oui | vide | Carte, fiche |
| *contenu de l'éditeur* | texte long | Attendu | — | Fiche : description |
| `stb_dimensions` | texte, en centimètres | Attendu | vide | Fiche |
| `stb_delai` | texte | Attendu | vide | Fiche |
| `stb_personnalisable` | `0` ou `1` | Attendu | `0` | Fiche |
| `stb_epuise` | `0` ou `1` | Attendu | `0` | Carte, fiche |
| `stb_masque` | `0` ou `1` | Attendu | `0` | Nulle part : retire le produit du site |
| *date de publication* | date | automatique | maintenant | Tri du catalogue et des nouveautés |

Le champ **couleur** de produit n'existe plus depuis le 20/12/2026 [S-5.1].

**Liste des champs en un seul endroit** : `stellbags_champs_produit()` renvoie la définition
de chaque champ (libellé, type, caractère obligatoire, aide). Les contrôles, l'affichage de
la boîte et la duplication la lisent tous ; un champ ajouté ailleurs serait ignoré.

**Photos** : une photo au moins à la publication (image mise en avant). Moins de trois :
avertissement sans blocage. Plus de six au total : [S-5.1] demande un **refus avec message** ;
le code tronque aujourd'hui en silence [E-20].

**Unicité de `stb_reference`** : contrôlée à l'enregistrement par une requête sur la méta
(`stellbags_reference_en_double()`). En cas de doublon, le produit repasse en brouillon et le
message cite la référence en double [S-5.1].

**`stb_masque` et la publication** : le produit reste au statut « publié » dans
l'administration. C'est l'affichage public qui l'exclut : par `pre_get_posts` sur le
catalogue et les catégories, par `stellbags_condition_visible()` dans toute requête du
thème, par le filtre `wp_sitemaps_posts_query_args` sur le plan de site, et par
`stellbags_404_si_masque()` sur la fiche elle-même, qui renvoie une 404 [S-4.11 US-101].
Deux réglages distincts et réversibles, comme demandé.

### 4.3 Champs d'un niveau de formation (`formation`)

Une seule formation est décrite aujourd'hui, dans le **texte de la page Formation**
[S-4.6]. Le CPT reste en place si un second niveau revient. Tant qu'aucun `formation` n'est
publié, la page n'affiche que son texte.

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *titre* | texte | Oui | Page Formation, choix du niveau dans le formulaire |
| *contenu* | texte long | Oui | Programme |
| `stb_duree` | texte | Oui | Page Formation |
| `stb_tarif` | entier FCFA | Oui | Page Formation |
| `stb_materiel` | texte long | Attendu | Page Formation |

Le caractère « Oui » vient de [S-5.3] ; le code ne le contrôle pas encore [E-21].

### 4.4 Champs d'une session (`session`)

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *titre* | texte | Oui | Usage interne |
| `stb_date_debut` | date, format `AAAA-MM-JJ` | Oui | Page Formation, choix du formulaire |
| `stb_formation_id` | ID d'un `formation` | Oui | Rattachement au niveau |

Le format `AAAA-MM-JJ` est imposé parce qu'il se trie comme du texte : la requête des
sessions à venir (`stellbags_sessions_a_venir()`) et leur tri ne demandent aucune conversion
[S-4.6 US-50]. Une date dans un autre format est vidée à l'enregistrement.

### 4.5 Champs d'une réalisation (`realisation`)

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *image mise en avant* | média | Oui | Galerie |
| `stb_accord` | `0` ou `1` | Oui, doit valoir `1` | Jamais affiché |
| `stb_legende` | texte | Non | Sous la photo |
| *texte alternatif* (champ natif du média) | texte | Attendu | Attribut `alt` |

Tant que `stb_accord` ne vaut pas `1` ou qu'il n'y a pas de photo, la réalisation repasse en
brouillon [S-6.4 RG-25]. Le message qui l'explique à la gérante n'est pas affiché par le code
actuel [E-19]. La forme de l'accord (écrit, message WhatsApp, cas des enfants) reste à
définir par la cliente (Q31).

### 4.6 Réglages du site

Une page d'administration unique, `Réglages → STELLBAGS` (slug d'écran `stellbags`, groupe
`stellbags_reglages`, capacité `manage_stellbags`), qui répond à US-104 : chaque information
se modifie à un seul endroit. Lecture par `stellbags_reglage( $cle )`, qui rend la valeur de
départ si l'option n'existe pas.

| Option | Contenu | Valeur de départ |
|---|---|---|
| `stb_whatsapp` | Numéro au format international, sans espace ni `+` | `237681701156` |
| `stb_telephone` | Numéro d'appel, s'il diffère du WhatsApp | vide ; À COMPLÉTER (Q-A4, Q24) |
| `stb_email` | Adresse de réception des formulaires | `jiofackstella@gmail.com` [S-6.3 RG-20] ; le code part de vide [E-11] |
| `stb_facebook`, `stb_instagram`, `stb_tiktok` | Adresses des comptes | vide (Q26) |
| `stb_horaires` | Texte libre, plusieurs lignes | vide ; À COMPLÉTER (Q24) |
| `stb_quartier` | Ville et quartier | `Yaoundé` ; quartier À COMPLÉTER (Q24) |
| `stb_carte_url` | Lien Google Maps | vide ; À COMPLÉTER (Q24) |
| `stb_accroche` | Phrase d'accroche de l'accueil | « L'art du perlage, au service de votre style ! » [S-7.3, citation de la cliente] |
| `stb_devise` | Devise, en cercle autour du logo de l'accueil et dans le pied de page | « Créativité – Élégance – Savoir-faire » [S-7.3, citation de la cliente] |
| `stb_bienvenue` | Message d'accueil à côté de la photo | Texte version A de `docs/charte.md` 3.3 bis, **à faire valider par la cliente** |

Un lien de réseau social vide n'affiche aucun lien : aucun lien mort ni factice
[S-4.1 US-03]. Un réglage de texte vide fait disparaître son bloc.

### 4.7 Champs de référencement

Boîte « Référencement » sur les **pages** et les **produits** (`inc/seo.php`).

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| `stb_seo_titre` | texte, 70 caractères au maximum | Non : vide, le titre du contenu est repris | Balise `<title>`, `og:title` |
| `stb_seo_description` | texte, 160 caractères au maximum | Non : vide, début du contenu | `meta description`, `og:description` |

---

## 5. Table des routes

Slugs proposés par l'analyste [S-3], à valider avant mise en ligne (Q1) : les changer après
casserait les liens partagés.

| Adresse | Gabarit | Contenu | User story |
|---|---|---|---|
| `/` | `front-page.php` (page `accueil`) | Accueil | US-10 à US-13 |
| `/creations/` | `archive-produit.php` | Catalogue complet, 12 par page | US-20 à US-22 |
| `/creations/?categorie=<slug>` | `archive-produit.php` ou `taxonomy-categorie-produit.php` | Vue filtrée par le formulaire du catalogue | US-21 |
| `/creations/sacs/` | `taxonomy-categorie-produit.php` | Catégorie Sacs, avec son texte sur la cérémonie (description du terme) et un bouton vers `#devis` | US-11, US-110, Q11 |
| `/creations/porte-cles/` | `taxonomy-categorie-produit.php` | Catégorie Porte-clés | US-11 |
| `/creations/accessoires/` | `taxonomy-categorie-produit.php` | Catégorie Accessoires | US-11 |
| `/creations/page/<n>/`, `/creations/<slug>/page/<n>/` | idem | Pages suivantes | US-20 |
| `/creations/produit/<nom>/` | `single-produit.php` | Fiche produit | US-30 à US-35 |
| `/sur-mesure/` | `page-sur-mesure.php` | Texte de la cliente, formulaire de devis (`#devis`) | US-40 à US-42 |
| `/formation/` | `page-formation.php` | Texte de la cliente, dates si publiées, inscription (`#inscription`) | US-50, US-51 |
| `/realisations/` | `page-realisations.php` | Galerie d'inspiration | US-60 |
| `/atelier/` | `page.php` | Texte de l'atelier, photo de Stella, engagements | US-70 |
| `/contact/` | `page-contact.php` | Coordonnées, plan, horaires, livraison (`#livraison`) | US-80 à US-82 |
| `/mentions-legales/` | `page.php` | Page légale | US-90 |
| `/donnees-personnelles/` | `page.php` | Page légale | US-90 |
| toute autre adresse | `404.php` | Page introuvable, code 404 | US-04 |
| `/creations/produit/<nom>/` d'un produit masqué | `404.php` | Vraie 404, pas une page vide | US-101 |
| `/wp-sitemap.xml` | cœur de WordPress | Plan de site pour Google, sans produit masqué | US-110 |

**Ancres internes** [S-3.4] : `#devis` (Sur mesure), `#inscription` (Formation),
`#livraison` (Contact). L'ancre `#commandes-en-gros` n'existe plus depuis le 19/12/2026.

**Le filtre par catégorie passe par un formulaire en méthode `GET`**, champ `categorie` :
une vue filtrée a sa propre adresse et reste utilisable sans JavaScript [S-4.3 US-21]. Une
seule catégorie à la fois. Le filtre par couleur, qui passait par `?couleur=`, a été retiré
le 20/12/2026 avec sa taxonomie.

**À recetter sur le serveur réel** : la cohabitation de `/creations/` (archive),
`/creations/<slug>/` (catégorie) et `/creations/produit/<nom>/` (fiche) dépend des règles de
réécriture ; les adresses sont régénérées à l'activation (`flush_rewrite_rules`).

---

## 6. Contrat d'affichage par gabarit

Ce que chaque gabarit reçoit, et sous quel nom. Le Front-end n'invente aucune autre variable.

### 6.1 Fonctions d'aide communes (`inc/`)

| Fonction | Ce qu'elle rend | Fichier |
|---|---|---|
| `stellbags_lien_whatsapp( $post_id = 0 )` | Adresse `wa.me` complète, **déjà échappée** ; sans argument, message général | `whatsapp.php` |
| `stellbags_numero_lisible()` | Le numéro à l'écran : `(+237) 681 70 11 56` | `whatsapp.php` |
| `stellbags_titre_brut( $post_id )` | Titre d'un contenu **en texte brut**, sans balise ni entité HTML ; chaîne vide si le contenu est introuvable. Pour un texte brut seulement (message WhatsApp, e-mail) : **jamais pour du HTML**, où l'on garde `get_the_title()` ou `the_title()` avec leur échappement (voir 7.3) [B-2] | `whatsapp.php` |
| `stellbags_prix( $post_id )` | Prix formaté selon RG-04 et RG-05 | `affichage.php` |
| `stellbags_est_epuise( $post_id )`, `stellbags_est_personnalisable( $post_id )` | Booléen | `affichage.php` |
| `stellbags_categorie_du_produit( $post_id )` | Objet terme, ou `null` | `affichage.php` |
| `stellbags_terme_courant( $taxonomie )` | Le terme de la page en cours, ou `null` | `affichage.php` |
| `stellbags_categories()` | Les trois catégories, `nom => slug`, dans l'ordre d'affichage | `taxonomies.php` |
| `stellbags_lien_page( $slug )`, `stellbags_lien_catalogue()` | Adresse d'une page, du catalogue | `affichage.php` |
| `stellbags_texte( $code )` | Les textes T1 à T8 de [S-6.7] | `affichage.php` |
| `stellbags_menu_principal()` | Écrit les entrées du menu | `affichage.php` |
| `stellbags_ariane( $etapes )` | Écrit le fil d'ariane | `affichage.php` |
| `stellbags_icone_whatsapp( $taille = 20 )` | Écrit l'icône WhatsApp en SVG, sans fichier à télécharger | `affichage.php` |
| `stellbags_classe_page()` | Classe `stb-page--avec-action` sur les pages à bouton d'envoi (US-02) | `affichage.php` |
| `stellbags_logo_marque()` | Adresse de l'emblème (PNG, sinon SVG de secours) | `affichage.php` |
| `stellbags_logo_complet()` | Adresse brute (non échappée) du logo en grand, `img/logo-stellbags.png`, si le fichier existe ; sinon chaîne vide, et le gabarit se rabat sur `stellbags_logo_marque()`. Ajoutée par le commit `38ef095` [E-1] | `affichage.php` |
| `stellbags_photo_principale( $post_id, $taille = 'stb-carte', $classe = '', $prioritaire = false )` | Balise `<img>`, ou le visuel neutre si aucune photo ; `$prioritaire` donne `loading="eager"` et `fetchpriority="high"`, sinon `loading="lazy"` | `images.php` |
| `stellbags_galerie( $post_id )` | Tableau d'ID de médias, photo principale en premier, 6 au maximum | `images.php` |
| `stellbags_image_remplacement()` | Adresse du visuel neutre | `images.php` |
| `stellbags_est_visible( $post_id )` | `false` si `stb_masque` vaut `1` | `requetes.php` |
| `stellbags_produits( $nombre = 4, $categorie = '', $exclure = 0 )` | Produits visibles, du plus récent au plus ancien | `requetes.php` |
| `stellbags_sessions_a_venir()` | Sessions dont la date est aujourd'hui ou plus tard, triées | `requetes.php` |
| `stellbags_reglage( $cle )` | Valeur d'un réglage du site, ou sa valeur de départ | `reglages.php` |
| `stellbags_email_reception()` | Adresse de réception des formulaires | `reglages.php` |
| `stellbags_resultat( $genre = null, $valeur = null )` | Lecture (un argument) ou écriture (deux arguments) du résultat du dernier envoi. Tableau aux clés `etat` (`ok`, `erreur`, `echec`), `erreurs` (champ => message, en état `erreur`) et `instant` (instant d'affichage d'origine, entier, ajouté après le traitement ; sert à `stellbags_champs_caches()`, **jamais lu par un gabarit**). Les gabarits ne lisent que `etat` et `erreurs` | `formulaires.php` |
| `stellbags_saisies( $valeurs = null )` | Saisies à réafficher (lecture sans argument, écriture avec) | `formulaires.php` |
| `stellbags_champs_caches( $genre )` | Écrit les champs techniques d'un formulaire : nonce, `stellbags_genre`, `stellbags_instant`, `stellbags_signature`, `stellbags_jeton`, pot de miel `stellbags_site` (6.11) | `formulaires.php` |

**Fonctions internes des formulaires et du cache**, jamais appelées par un gabarit. Leurs noms
sont fixés ici parce que d'autres agents (QA, DevOps) s'y réfèrent.

| Fonction | Rôle | Fichier |
|---|---|---|
| `stellbags_traiter_formulaires()` | Traitement des envois, accrochée à `template_redirect` (priorité 10 par défaut) ; ordre des contrôles en 6.11 | `formulaires.php` |
| `stellbags_traiter_devis( $envoyer = true )` | Contrôle et envoi du devis. `$envoyer` vaut faux pour un jeton déjà vu avec la même saisie (double appui, F5) : la saisie est contrôlée, les erreurs affichées s'il y en a, **aucun e-mail ne part** et l'état rendu est `ok` | `formulaires.php` |
| `stellbags_traiter_inscription( $envoyer = true )` | Idem pour l'inscription | `formulaires.php` |
| `stellbags_signer_instant( $genre, $instant )` | Signature de l'instant d'affichage : `wp_hash( 'stellbags_instant|' . $genre . '|' . (int) $instant )`. Liée au genre : une signature du devis ne vaut pas pour l'inscription. S'appuie sur les clés secrètes de `wp-config.php`, rien dans le dépôt [B-1] | `formulaires.php` |
| `stellbags_empreinte_saisie( $genre )` | Condensé de 32 caractères hexadécimaux des **champs visibles** du formulaire, nettoyés comme au traitement, plus le genre ; mémorisé dans le transient du jeton (6.11). Appelée seulement par `stellbags_traiter_formulaires()`, après vérification du nonce [R-1] | `formulaires.php` |
| `stellbags_remettre_jeton( $cle, $precedente )` | Remet le jeton dans l'état où la requête l'a trouvé : `delete_transient( $cle )` si `$precedente` est faux (jeton neuf), sinon `set_transient( $cle, $precedente, HOUR_IN_SECONDS )` (empreinte précédente remise). Appelée par `stellbags_traiter_formulaires()` quand aucun e-mail n'est parti, et par le filet d'arrêt. Ajoutée par le commit `9deb660` [R-4] | `formulaires.php` |
| `stellbags_filet_envoi( $modif = null )` | Lit (sans argument) ou modifie (tableau) l'état du filet d'arrêt, gardé dans une variable statique propre à la requête : clés `arme` (booléen), `cle` (nom du transient du jeton, chaîne), `precedente` (empreinte trouvée avant, ou `false`), `fichier` (chemin de la photo dans `stb-temp/`, chaîne). Les clés inconnues sont ignorées. Au **premier armement** de la requête, enregistre `stellbags_filet_envoi_arret()` par `register_shutdown_function`, une seule fois. Rend l'état courant (tableau). Commit `9deb660` [R-4] | `formulaires.php` |
| `stellbags_filet_envoi_arret()` | Fonction d'arrêt de PHP. Ne fait rien si le filet est désarmé. Sinon : désarme d'abord (une seule exécution), puis supprime la photo (`wp_delete_file`) si `fichier` est renseigné et existe, et appelle `stellbags_remettre_jeton()` si `cle` est renseignée. Toute exception du ménage est attrapée (`Throwable`). **N'affiche jamais rien.** Portée et limites en 10.1. Commit `9deb660` [R-4] | `formulaires.php` |
| `stellbags_smtp( $phpmailer )` | Réglage SMTP, accrochée à `phpmailer_init`. Sans `STELLBAGS_SMTP_HOTE`, `…_UTILISATEUR` et `…_MOTDEPASSE`, ne fait rien (envoi par `mail()`). Sinon règle l'hôte, le port, l'authentification, le chiffrement, l'expéditeur, et applique `STELLBAGS_SMTP_DELAI` à `PHPMailer::$Timeout` et à `SMTP::$Timelimit` (10.1, 10.2) [R-4, R-5] | `mail.php` |
| `stellbags_pages_sans_cache()` | Déclare `DONOTCACHEPAGE` sur les pages `sur-mesure` et `formation`, accrochée à `template_redirect` en **priorité 0** (9.3) [E-2] | `requetes.php` |

Il n'y a pas de fragment `bloc-whatsapp.php` : le bouton tient en trois lignes dans chaque
gabarit, et l'icône est rendue par `stellbags_icone_whatsapp()`.

Les fonctions rendent des valeurs **brutes** : l'échappement se fait **dans le gabarit**,
sauf `stellbags_lien_whatsapp()` (déjà passée par `esc_url`) et
`stellbags_photo_principale()` (HTML produit par `wp_get_attachment_image` ou attributs
déjà échappés).

### 6.2 Commun à toutes les pages (`header.php`, `footer.php`)

| Bloc | Données |
|---|---|
| En-tête collé en haut | `stellbags_logo_marque()`, nom du site en texte, menu dans une balise `<details>` |
| Menu | Sept entrées : Accueil, puis les six rubriques [S-3.1] ; rubrique active marquée par `stb-menu__lien--actif` et `aria-current="page"` |
| Pied de page | `stb_devise`, réseaux renseignés seulement, numéro WhatsApp, e-mail, Mentions légales, Données personnelles |
| Bouton flottant | `stellbags_lien_whatsapp()` sans argument, classe `stb-flottant`, `aria-label` « Écrire à STELLBAGS sur WhatsApp » (US-02) |

### 6.3 `front-page.php`

| Bloc | Données | Requête |
|---|---|---|
| Ouverture | Image mise en avant de la page `accueil` en taille `stb-ouverture`, prioritaire ; logo (`stellbags_logo_complet()`, sinon `stellbags_logo_marque()`) ; `stb_devise`, `stb_accroche`, `stb_bienvenue` ; bouton « Voir les créations » | Réglages du site + média |
| 3 gammes | Les 3 termes de `stellbags_categories()`, dans cet ordre ; visuel = photo du produit visible le plus récent de la catégorie, sinon visuel neutre | `get_term_by` + `stellbags_produits( 1, $slug )` |
| Nouveautés | 4 produits visibles au maximum, du plus récent au plus ancien (Q17) | `stellbags_produits( 4 )` |
| Encart formation | Contenu de la page `accueil` s'il existe, lien vers Formation | Page `accueil` |
| Avis | **absent** : niveau 2, Q10 | — |
| Contact | Bouton WhatsApp général (RG-14) | `stellbags_lien_whatsapp()` sans argument |

Si aucun produit visible n'existe, le bloc Nouveautés disparaît entièrement, titre compris
[S-4.2 US-12]. Le titre du bloc des gammes doit parler de **trois** gammes [E-13].

### 6.4 `archive-produit.php` et `taxonomy-categorie-produit.php`

Les deux gabarits partagent `gabarits/liste-produits.php`, qui inclut
`gabarits/bloc-filtres.php` et `gabarits/carte-produit.php`.

| Donnée | Nom | Remarque |
|---|---|---|
| Produits de la page | boucle WordPress standard | 12 par page, du plus récent au plus ancien, masqués exclus : `stellbags_requetes()` |
| Nombre de résultats | `$wp_query->found_posts` | Affiché au-dessus de la grille |
| Catégories du filtre | `stellbags_categories()` | Les 3, toujours, même vides |
| Filtre actif | `stellbags_terme_courant( 'categorie-produit' )` | Affiché en puce `stb-puce`, retirable en une touche |
| Texte de la catégorie Sacs | description du terme, filtrée par `wp_kses_post` | Affiché au-dessus de la grille avec un bouton « Demander un devis » vers `/sur-mesure/#devis` (Q11) |
| Pagination | `the_posts_pagination()`, classe `stb-pagination` | — |

**Carte produit** (`gabarits/carte-produit.php`, argument `post_id`) : photo `stb-carte` en
`lazy`, nom, prix, référence si renseignée, étiquette « Épuisé » le cas échéant. Toute la
carte est cliquable (lien étendu par `.stb-carte__lien::after`).

Zéro résultat : le gabarit affiche le texte **T2**, un lien vers tout le catalogue et un lien
vers Sur mesure. Jamais de grille vide [S-4.3 US-22].

### 6.5 `single-produit.php`

Ordre des blocs imposé par [S-4.4]. Le bouton WhatsApp est placé **avant** la description,
pour tenir le critère « visible avec au plus un écran de défilement à 360 × 640 px ».

| Bloc | Donnée |
|---|---|
| Fil d'ariane | Accueil › Créations › catégorie › nom |
| Photos | `stellbags_photo_principale( $id, 'stb-fiche', …, true )` ; miniatures `stb-miniature` seulement s'il y a plus d'une photo ; agrandissement par `lightbox.js` |
| Nom et référence | titre, `stb_reference` |
| Prix | `stellbags_prix()` |
| Disponibilité | `stb_epuise`, `stb_personnalisable` |
| Délai | `stb_delai` |
| Bouton | `stellbags_lien_whatsapp( get_the_ID() )`, texte exact « Commander sur WhatsApp », actif même si épuisé (Q7) |
| Dimensions et catégorie | `stb_dimensions`, lien vers la catégorie |
| Description | `the_content()` (filtres du cœur ; le contenu est filtré par kses à l'enregistrement) [E-17] |
| Lien livraison | `stellbags_lien_page( 'contact' )` + `#livraison` |
| Produits similaires | `gabarits/bloc-produits-similaires.php` |

**Champ vide** : le gabarit teste chaque champ avant d'écrire son libellé. Un champ vide ne
laisse ni libellé seul, ni espace vide [S-4.4 US-31].

**Produits similaires** : `stellbags_produits( 4, $slug_categorie, $id )` — 4 produits
visibles au maximum de la même catégorie, produit courant exclu. Aucun résultat : le bloc
entier disparaît (cas de test DEMO-14).

### 6.6 `page-sur-mesure.php`

| Bloc | Donnée |
|---|---|
| Texte | Contenu de la page : texte de la cliente du 19/12/2026, posé à l'activation par `stellbags_contenu_page( 'sur-mesure' )`. Ne pas le réécrire [S-4.5] |
| Rappel | « Aucun paiement ne se fait sur ce site » (US-40) |
| Formulaire | `gabarits/formulaire-devis.php` dans `#devis` |

### 6.7 `page-formation.php`

| Donnée | Requête |
|---|---|
| Texte | Contenu de la page : texte de la cliente du 19/12/2026, ne pas le réécrire [S-4.6] |
| Niveaux publiés | tous les `formation`, triés par ordre puis titre |
| Sessions à venir | `stellbags_sessions_a_venir()` |
| Formulaire | `gabarits/formulaire-inscription.php` dans `#inscription` |

Le filtre sur la date se fait dans la requête, pas à l'affichage : une session passée
disparaît toute seule [S-4.6 US-50]. **Aucune session à venir** : le bloc « Prochaines
dates » n'apparaît pas, la page montre un bouton WhatsApp, et **le texte T6 n'est plus
affiché** depuis le 19/12/2026 [S-4.6 US-50, S-6.7].

### 6.8 `page-realisations.php`

Texte de la cliente (contenu de la page), puis toutes les `realisation` publiées, de la plus
récente à la plus ancienne, en taille `stb-galerie` (les deux premières prioritaires, les
suivantes en `lazy`), légende si renseignée. Aucune photo : texte **T7** et lien vers le
catalogue. Bouton « Demander une création sur mesure » vers `/sur-mesure/#devis`.

### 6.9 `page-contact.php`

| Bloc | Donnée |
|---|---|
| Nous joindre | Lien WhatsApp (`stellbags_numero_lisible()`), `stb_telephone` en lien `tel:` s'il est renseigné, e-mail en `mailto:` |
| Où nous trouver | `stb_quartier`, bouton « Ouvrir le plan » vers `stb_carte_url` s'il est renseigné |
| Horaires | `stb_horaires`, seulement s'il est renseigné |
| Livraison (`#livraison`) | Contenu de la page : trois cas, Yaoundé, autres villes, international. À COMPLÉTER par la cliente (Q24) |

Aucun formulaire sur cette page [S-4.9 US-80]. Aucune carte intégrée : un simple lien vers
Google Maps, voir 9.3 [E-16].

### 6.10 `page.php` et `404.php`

`page.php` : titre et contenu de la page. Sert à Atelier, Mentions légales et Données
personnelles, dont les textes sont saisis dans l'administration.

`404.php` : code de réponse 404, charte du site, français, texte **T1**, bouton vers le
catalogue, lien vers l'accueil, bouton WhatsApp flottant [S-4.1 US-04].

### 6.11 Contrat des formulaires

Les deux formulaires sont envoyés en `POST` sur leur propre page, traités par
`stellbags_traiter_formulaires()` sur `template_redirect`, avant tout affichage.

**Champs techniques communs** (écrits par `stellbags_champs_caches( $genre )`) :

| Nom | Rôle |
|---|---|
| `stellbags_genre` | `devis` ou `inscription` |
| `stellbags_devis_nonce`, `stellbags_inscription_nonce` | Nonce, action `stellbags_devis` / `stellbags_inscription`. Refusé → `echec` (T5) |
| `stellbags_instant` | Instant (horodatage Unix) du **premier** affichage du formulaire. Réémis **tel quel** quand le formulaire est réaffiché après un envoi déjà contrôlé (`erreur` ou `echec` de `wp_mail`), lu dans la clé `instant` de `stellbags_resultat()` ; sinon `time()`. Un envoi moins de `STELLBAGS_DELAI_MINIMAL` secondes après cet instant est traité comme un robot : `ok` (T3/T4) **sans e-mail** [B-1] |
| `stellbags_signature` | Signature de `stellbags_instant` par `stellbags_signer_instant( $genre, $instant )`, comparée par `hash_equals`. Absente ou fausse (instant falsifié, page ouverte avant le déploiement de `8fc4d18`, clés secrètes changées) → `echec` (T5), aucun e-mail [B-1] |
| `stellbags_jeton` | Jeton à usage unique (20 caractères, nouveau à chaque affichage, y compris au réaffichage). Fonctionnement : voir « Jeton et empreinte » ci-dessous [R-1] |
| `stellbags_site` | Pot de miel, masqué par `.stb-pot-de-miel`. Rempli → `ok` sans e-mail |

**Ordre des contrôles** dans `stellbags_traiter_formulaires()`, tel qu'il est dans le code au
commit `fdc79c8` (`inc/formulaires.php` inchangé depuis `9deb660`) :

1. genre (inconnu → rien) ;
2. nonce (refusé → `echec`) ;
3. pot de miel (rempli → `ok` sans e-mail) ;
4. instant signé (absent ou faux → `echec`) ;
5. délai minimal (trop court → `ok` sans e-mail) ;
6. jeton et empreinte ; si le jeton n'est pas déjà vu avec la même empreinte : enregistrement
   de l'empreinte dans le transient, **puis armement du filet** avec `cle` et `precedente`
   (un jeton déjà vu ou un jeton vide n'arme pas le filet pour le jeton) ;
7. `stellbags_traiter_devis( $envoyer )` ou `stellbags_traiter_inscription( $envoyer )` :
   contrôle des champs ; pour le devis, si la photo est acceptée et déposée dans `stb-temp/`,
   **armement du filet** avec `fichier` (y compris quand `$envoyer` est faux) ; en cas
   d'erreur de saisie, retour anticipé, le filet reste armé jusqu'à l'étape 10 (voulu) ;
8. envoi par `stellbags_envoyer_demande()` (si `$envoyer` est vrai), puis **désarmement du
   filet dès le retour de `wp_mail`**, quel qu'en soit le résultat ;
9. suppression de la photo (devis), écriture du résultat (`ok` ou `echec`) ;
10. remise du jeton par `stellbags_remettre_jeton()` si aucun e-mail n'est parti (état autre
    que `ok`, requête qui a elle-même posé l'empreinte), **puis remise à zéro du filet**
    (`arme` faux, `cle`, `precedente` et `fichier` vidés) ;
11. clé `instant` ajoutée au résultat.

Tous les retours anticipés de `stellbags_traiter_formulaires()` (étapes 1 à 5) ont lieu
**avant** tout armement. Le filet ne sert qu'en cas d'arrêt de PHP entre les étapes 6 et 8 ;
sa portée et ses limites sont en 10.1 (« Envoi interrompu »).

**Jeton et empreinte** [R-1] :

| Élément | Valeur |
|---|---|
| Nom du transient | `stellbags_jeton_` suivi de `md5( <jeton> )` |
| Contenu du transient | L'**empreinte** de la saisie qui a consommé le jeton : la chaîne de 32 caractères hexadécimaux rendue par `stellbags_empreinte_saisie( $genre )`. Ni nom, ni numéro, ni message en clair |
| Durée de validité | `HOUR_IN_SECONDS` (une heure). En base, un transient expiré reste dans `wp_options` jusqu'à sa prochaine lecture ou la purge des transients expirés (`À VÉRIFIER` : purge quotidienne du cœur depuis WordPress 4.9), soit jusqu'à environ 25 heures (10.1) |
| Jeton vide | Jamais mémorisé : chaque envoi est traité normalement |

- **Même jeton et même empreinte** (double appui, F5 sur une confirmation dans l'heure) : la
  saisie est contrôlée avec `$envoyer` faux ; erreurs affichées s'il y en a, sinon `ok`, et
  **aucun e-mail**.
- **Même jeton, empreinte différente** (retour arrière après une confirmation, saisie
  modifiée, renvoi : cas S14) : nouvelle demande, traitée normalement, **un second e-mail
  part**. Voir la décision en attente ci-dessous.
- **Aucun e-mail parti** (état `erreur`, `echec` ou résultat absent, pour une requête qui a
  elle-même posé l'empreinte) : le jeton est remis dans l'état trouvé, **supprimé** s'il était
  neuf, **empreinte précédente remise** sinon. Une requête qui a trouvé le jeton déjà vu n'y
  touche jamais.

**Règle de maintenance, contraignante** : **tout champ ajouté à un formulaire (dans
`gabarits/formulaire-devis.php` ou `gabarits/formulaire-inscription.php`) doit aussi être
ajouté à `stellbags_empreinte_saisie()`**, nettoyé de la même façon qu'au traitement. Un
champ oublié serait ignoré par l'empreinte : sa modification après une confirmation
redonnerait T3/T4 sans e-mail. Les champs techniques (nonce, genre, instant, signature, jeton,
pot de miel) n'y entrent jamais. Champs couverts au commit `9bda3d0` : devis `nom`,
`telephone`, `type`, `couleurs`, `date`, `quantite`, `message`, `photo` (nom de fichier et
taille) ; inscription `nom`, `telephone`, `niveau`, `session`, `message`.

**Comportement S14 — EN ATTENTE DE DÉCISION DE LA DIRECTION DE PROJET** (question Q-A12,
12.1). Tel qu'il est dans le code depuis `9bda3d0` : après une confirmation, la visiteuse
revient en arrière, modifie sa saisie (par exemple son numéro) et renvoie ; **un second e-mail
part** avec la version modifiée, et rien n'y indique qu'il remplace le premier. Avant
`9bda3d0`, ce renvoi affichait T3 sans e-mail et la correction était perdue. Doublons connus
de ce choix : retour arrière sans modification quand le navigateur a vidé le champ photo
(second e-mail sans photo, B-20, `À VÉRIFIER` selon le navigateur) ; retour aux valeurs
d'origine après une première modification (doublon exact, B-21). Ce comportement n'est
**pas** validé par ce document tant que la direction n'a pas tranché.

**Devis** [S-5.4] :

| Champ `name` | Type | Obligatoire | Validation |
|---|---|---|---|
| `nom` | texte | Oui | 100 caractères au maximum |
| `telephone` | tél. | Oui | 8 à 15 chiffres |
| `type` | liste : `sacs`, `porte-cles`, `accessoires`, `autre` | Oui | Valeur de la liste |
| `couleurs` | texte | Non | 200 caractères |
| `quantite` | entier | Oui | ≥ 1, 1 par défaut |
| `date` | date | Non | `AAAA-MM-JJ`, aujourd'hui ou plus tard |
| `photo` | fichier | Non | JPEG, PNG, WebP ; 8 Mo |
| `message` | texte long | Oui | 2 000 caractères |

**Inscription** [S-5.5, provisoire jusqu'à Q8] :

| Champ `name` | Type | Obligatoire | Validation |
|---|---|---|---|
| `nom`, `telephone` | comme au devis | Oui | comme au devis |
| `niveau` | ID d'un `formation` | Oui à partir de 2 niveaux publiés ; caché avec 1 ; absent avec 0 | Doit être un `formation` |
| `session` | ID d'une `session`, `0` = « Pas encore décidé » | Non ; champ présent seulement si des sessions sont à venir | Doit être une `session` |
| `message` | texte long | Non | 2 000 caractères |

**États** rendus par `stellbags_resultat( $genre )['etat']` : `ok` → texte T3 ou T4,
formulaire masqué ; `erreur` → erreurs sous chaque champ, saisies conservées ; `echec` →
texte T5 et lien WhatsApp, pas de confirmation. Sous chaque formulaire : texte T8 et lien
vers Données personnelles.

`echec` a **trois causes** : `wp_mail` rend `false` ; nonce refusé (page ouverte depuis plus
de 12 à 24 heures, ou session changée) ; `stellbags_signature` absente ou fausse. Dans les deux
derniers cas, le résultat n'a pas de clé `instant` : le formulaire réaffiché porte un instant
neuf (voir R-3, 12.5). Après un `echec`, les gabarits réaffichent un formulaire **vide** : les
saisies ne sont restituées qu'en état `erreur` (B-13, 12.5).

`ok` sans e-mail existe aussi, volontairement, pour un robot présumé (pot de miel rempli,
délai minimal non atteint) et pour un jeton déjà vu avec la même empreinte (double appui,
F5) ; dans ce dernier cas un e-mail de la même saisie est déjà parti ou en cours. Chemins
restants où une humaine peut voir T3/T4 sans e-mail : R-2, R-3, B-4, et R-4 dans le seul cas
d'une requête **tuée par l'hébergeur** avant le ménage (10.1) (12.5).

**E-mail** : `stellbags_envoyer_demande()` (`inc/mail.php`), objet
`[STELLBAGS] Demande de devis — <nom>` ou `[STELLBAGS] Demande d'inscription à la formation — <nom>`
(RG-21), texte brut UTF-8, une ligne par champ rempli, photo en pièce jointe. Les lignes
« Niveau souhaité » et « Session souhaitée » de l'inscription prennent le titre du contenu
par `stellbags_titre_brut()`, sans entité HTML [B-2].

---

## 7. Lien WhatsApp pré-rempli

### 7.1 Gabarit

```
https://wa.me/237681701156?text=<message encodé>
```

Le numéro vient du réglage `stb_whatsapp` (fonction `stellbags_numero_whatsapp()`, qui ne
garde que les chiffres) et non d'une valeur écrite en dur : il se corrige à un seul endroit
(US-104). Valeur de départ, et valeur de secours si le réglage est vide : `237681701156`
[S-6.2 RG-10].

### 7.2 Les trois messages

| Cas | Fonction | Message | Règle |
|---|---|---|---|
| Produit de la catégorie **Sacs** (slug `sacs`) | `stellbags_message_produit( $post_id )` | `Bonjour STELLBAGS, je suis intéressée par le sac {nom} (réf. {reference}) vu sur le site.` | RG-11, texte exact de la cliente |
| Produit des catégories **Porte-clés** ou **Accessoires**, ou sans catégorie | `stellbags_message_produit( $post_id )` | `Bonjour STELLBAGS, je suis intéressée par la création {nom} (réf. {reference}) vue sur le site.` | RG-12, provisoire, Q5 |
| Bouton flottant, accueil, Contact, Formation, 404, échec d'envoi | `stellbags_message_general()` | `Bonjour STELLBAGS, je vous écris depuis le site.` | RG-14, provisoire |

Les sacs de mariée étant dans Sacs depuis le 20/12/2026, ils reçoivent le message RG-11.

Référence vide : la parenthèse entière disparaît, espace compris. Le message ne contient
jamais « réf. » tout seul [S-6.2 RG-13].

Titre vide : aucun contrôle ne l'empêche à la publication ; le message part alors sans nom,
avec deux espaces (« par le sac  (réf. …) »). Bug ouvert B-16 (12.5).

### 7.3 Encodage

Le message est encodé avec `rawurlencode()`, pas `urlencode()`. La différence compte : une
espace doit devenir `%20` et non `+`, sinon WhatsApp affiche des `+` dans le texte. Les
accents, l'apostrophe et l'esperluette sont couverts par `rawurlencode` et doivent arriver
identiques à ceux de la fiche [S-4.4 US-32].

Le nom du produit est lu par `stellbags_titre_brut( $post_id )` **avant** l'encodage
(commit `8fc4d18`, B-2) : `get_post_field( 'post_title', $post_id, 'raw' )`, puis
`wp_strip_all_tags()`, puis `html_entity_decode( …, ENT_QUOTES | ENT_HTML5, 'UTF-8' )`, puis
`trim()`. Raison : `get_the_title()` passe par le filtre `the_title`, où le cœur accroche
`wptexturize`, qui change `'` en `&#8217;` (entité que `wp_specialchars_decode()` ne décode
pas) ; et un titre enregistré par la gérante, qui n'a pas `unfiltered_html`, passe par kses,
qui stocke `&` sous la forme `&amp;`. Sans cela, ces entités arrivaient telles quelles dans la
conversation. Le résultat complet passe ensuite par `esc_url()`. `stellbags_titre_brut()` ne
sert **jamais** dans du HTML.

**Apostrophe droite ou typographique — EN ATTENTE DE DÉCISION DE L'ANALYSTE** (B-14, question
Q-A13, 12.1). Tel qu'il est dans le code : le message WhatsApp contient le titre tel que saisi,
donc l'apostrophe droite `'` (U+0027) ; la fiche affiche le titre par `the_title()`, donc
l'apostrophe typographique `’` (U+2019) produite par `wptexturize` (`À VÉRIFIER` sur
l'installation). Même écart pour `--` et `...`. US-32 demande un nom « identique […]
apostrophes comprises » : le message est lisible et sans entité, mais il diffère de la fiche au
caractère près. Le code n'est pas à modifier avant la décision.

**Exemple attendu**, produit de démonstration `DEMO Sac 01`, référence `DEMO-01`, catégorie
Sacs :

```
https://wa.me/237681701156?text=Bonjour%20STELLBAGS%2C%20je%20suis%20int%C3%A9ress%C3%A9e%20par%20le%20sac%20DEMO%20Sac%2001%20%28r%C3%A9f.%20DEMO-01%29%20vu%20sur%20le%20site.
```

**Cas à tester** : le produit DEMO-12 porte accents, apostrophe et `&` dans son nom
[S-7.4]. C'est lui qui valide cette section. Tester sur Android, iPhone et ordinateur
(US-32).

### 7.4 Ce que le site ne fait pas

Le site n'envoie jamais le message : il ouvre WhatsApp avec le texte déjà écrit, et c'est la
visiteuse qui appuie sur envoyer [S-6.2 RG-15]. Aucune API WhatsApp Business, aucun robot.

---

## 8. Extensions

Chaque extension est une dette. La règle : si le thème peut le faire en moins de cent lignes,
le thème le fait. Aucune extension payante, aucune extension ou service du développeur
(RG-45).

### 8.1 Retenues

| Extension | À quoi elle sert | Justification | Alternative en code |
|---|---|---|---|
| **WP Super Cache** | Cache de pages | Publiée par Automattic, gratuite, réglages simples. Sans cache, le budget de 3 s en 3G sur mutualisé n'est pas tenable. Le thème vide son cache à l'enregistrement d'un contenu par `wp_cache_clear_cache()`, appelée seulement si elle existe | Aucune raisonnable |
| **UpdraftPlus** | Sauvegardes automatiques | Sauvegarde fichiers + base vers un stockage externe, restauration en un clic. Exigence du CDC reprise par RG-42. Version gratuite suffisante | Script `cron` chez l'hébergeur, mais non restaurable par la cliente |

### 8.2 À trancher avant la mise en ligne

| Besoin | Piste | Pourquoi c'est en suspens |
|---|---|---|
| Conversion des photos en WebP | `À VÉRIFIER` : une extension de conversion à l'envoi, ou la bibliothèque d'images du serveur | Le cœur de WordPress accepte le WebP mais **ne convertit pas** un JPEG envoyé depuis un téléphone. Or Stella envoie des JPEG (US-100 : elle ne convertit rien elle-même). Tant que ce n'est pas tranché, les photos restent en JPEG redimensionné au gabarit. Voir Q-A5. |
| Statistiques sans traceur | `À VÉRIFIER` : solution à choisir | US-105 et US-120 demandent visites et clics WhatsApp, comptés séparément (bouton de fiche et bouton flottant), visites de la gérante exclues. Q15 demande d'éviter un bandeau de consentement : il faut une mesure qui ne dépose pas de cookie de suivi, compatible avec l'hébergement et RG-45. Voir Q-A7. |
| Envoi fiable des e-mails | **Réglage SMTP dans le thème** (`inc/mail.php`, crochet `phpmailer_init`) | Fait dans le code, sans extension. Reste à obtenir les identifiants (Q-A8). |
| Référencement | **Code du thème** (`inc/seo.php`) | Fait dans le code, sans extension. Le plan de site est celui du cœur. Q-A6 appliquée, confirmation à acter. |

### 8.3 Écartées

| Extension | Pourquoi |
|---|---|
| Constructeur de pages (Elementor, Divi, WPBakery) | Interdit par `CLAUDE.md`. Coût en poids de page rédhibitoire en 3G. |
| WooCommerce | Pas de boutique [S-8.1]. RG-44 demande seulement que la boutique reste possible plus tard : avec un CPT `produit` et des adresses stables, elle le reste. |
| Extension de champs (ACF et équivalents) | Champs écrits à la main (4.1). |
| Extension de formulaires (Contact Form 7 et équivalents) | Deux formulaires seulement, aux champs fixes. Le thème les écrit, sans JavaScript imposé, sans base de données (RG-23). |
| Extension de référencement (Yoast SEO, Rank Math) | Une boîte titre + description dans le thème suffit pour une dizaine de pages et ne pèse rien côté public. |
| Extension de galerie | `lightbox.js`, écrit à la main. |
| Extension de duplication | Action « Dupliquer » écrite dans `inc/meta-produit.php`. |
| Extension de traduction | Version anglaise en niveau 2, non développée (Q19). |

Toute extension proposée plus tard doit être vérifiée (existence, maintenance, gratuité)
avant d'être écrite dans ce document.

---

## 9. Performance

### 9.1 Budget

Accueil et fiche produit affichés en **moins de 3 secondes en 3G**, selon le protocole RG-30
[S-6.5] : première visite sans cache navigateur, écran mobile, 1,6 Mbit/s, 150 ms de
latence, médiane de 3 mesures ; le plus grand élément visible du premier écran affiché avant
3 secondes. Q14 : protocole à faire accepter par la cliente.

Répartition visée pour la fiche produit, le gabarit le plus lourd :

| Poste | Budget | Comment on le tient |
|---|---|---|
| HTML | 30 Ko | Page servie depuis le cache |
| CSS | 25 Ko **transférés**, un seul fichier | `style.css` unique, aucun framework, styles de blocs du cœur retirés. Le budget porte sur le fichier compressé par le serveur. Mesure du 19/12/2026 : **25,3 Ko bruts, 6,8 Ko compressés** |
| JavaScript | 10 Ko, non bloquant | `menu.js` et `lightbox.js`, chargés **en pied de page** (`$in_footer = true`), jQuery et emojis retirés [E-15] |
| Polices | 2 fichiers, ≈ 49 Ko | Cormorant Garamond 600 (23 Ko) et Dancing Script 600 (26 Ko), WOFF2, hébergées sur le site, `preload` + `font-display: swap` ; texte courant en police système (charte 2.1, Q13) |
| Photo principale | 80 Ko | `stb-fiche` en WebP (voir Q-A5), `fetchpriority="high"`, `loading="eager"` |
| Photos suivantes | hors budget | `loading="lazy"` |

**Estimation, pas une mesure** : environ 200 Ko utiles pour le premier écran de la fiche,
soit environ 1 s de transfert à 1,6 Mbit/s, plus les allers-retours de connexion. Pour
l'accueil, la photo d'ouverture (120 Ko visés) et le logo en grand (`logo-stellbags.png`,
480 × 480, PNG à palette, **67 471 octets, soit 65,9 Kio**, mesuré par la QA le 22/12/2026 ;
la v0.5 annonçait 60 Ko) dominent ; l'emblème de l'en-tête (`logo-marque.png`) pèse 11 149
octets. Le logo en grand est téléchargé à chaque première visite de l'accueil depuis
l'ajout de `stellbags_logo_complet()` (E-1). Il est en PNG alors que `CLAUDE.md` impose le
WebP : conversion à faire par l'Agent UX/UI, gain `À VÉRIFIER` par une conversion réelle
(B-7 du rapport QA E-1/E-2). Premier écran de l'accueil estimé par la QA à environ 260 Ko,
soit environ 1,3 s de transfert hors latence. La marge existe, mais seule la mesure du protocole RG-30 sur le serveur réel
fait foi.

### 9.2 Images

Tailles déclarées avec `add_image_size` dans `inc/images.php`. Les cinq premières sont
**figées** par `docs/charte.md` section 3.2 ; la sixième applique la charte section 3.3. Elles
ne changent plus : la séance photo de Stella est cadrée dessus.

| Nom technique | Usage | Dimensions | Recadrage | Poids visé | Source |
|---|---|---|---|---|---|
| `stb-carte` | Carte du catalogue, de l'accueil, des gammes | 640 × 800 | oui, 4:5 | 40 Ko | charte 3.2 |
| `stb-fiche` | Photo principale de la fiche | 1000 × 1250 | oui, 4:5 | 80 Ko | charte 3.2 |
| `stb-miniature` | Miniatures sous la photo | 160 × 200 | oui, 4:5 | 8 Ko | charte 3.2 |
| `stb-galerie` | Galerie Réalisations | 800 × 1000 | oui, 4:5 | 60 Ko | charte 3.2 |
| `stb-partage` | Aperçu WhatsApp et Facebook | 1200 × 630 | oui, bannière | 100 Ko | charte 3.2 |
| `stb-ouverture` | Photo d'ouverture de l'accueil | 1200 × 1500 | oui, 4:5 | 120 Ko | charte 3.3 [E-9] |

Toutes les photos sont en **4:5**, sauf l'aperçu de partage, qui est le format attendu par
WhatsApp et Facebook [S-4.4 US-35]. C'est pour lui que la charte impose 8 % de marge au
cadrage : sans marge, le produit serait coupé dans l'aperçu.

Les tailles du cœur de WordPress inutiles (`medium_large`, `1536x1536`, `2048x2048`) sont
désactivées par le filtre `intermediate_image_sizes_advanced` : elles multiplient les
fichiers sur un hébergement mutualisé sans servir.

**Image de partage par défaut** : pour une page ou un produit sans photo, `og:image` doit
pointer vers une image matricielle de 1200 × 630, `img/partage-defaut.jpg` (À CRÉER par
l'Agent UX/UI, à partir du logo, sans contenu inventé). Le visuel neutre SVG ne convient pas :
`À VÉRIFIER` — les aperçus WhatsApp et Facebook n'affichent pas les images SVG [E-4]. Le
format JPEG est retenu pour ce seul fichier tant que la prise en charge du WebP par
l'aperçu WhatsApp n'est pas vérifiée.

### 9.3 Cache et le reste

- **Cache de pages** : WP Super Cache, pages servies en HTML statique. Vidé automatiquement
  à l'enregistrement d'un produit, d'une formation, d'une session ou d'une réalisation
  (`stellbags_vider_cache()`), pour tenir le critère des 5 minutes de US-100 et US-102. Les
  pages modifiées par la gérante (Atelier, Contact…) sont vidées par le réglage de
  l'extension qui vide le cache à la publication (`À VÉRIFIER` : intitulé exact du réglage).
- **Pages à formulaire jamais mises en cache** : `/sur-mesure/` et `/formation/`. Leur HTML
  contient un nonce, un instant signé et un **jeton à usage unique** : mis en cache, le même
  jeton serait servi à toutes les visiteuses (avant le commit `9bda3d0`, la deuxième demande
  de la journée aurait été prise pour un double envoi et **jetée sans e-mail ni message
  d'erreur** ; depuis, l'empreinte limite ce risque aux saisies identiques, mais le jeton
  perd son sens), l'instant figé rendrait le délai minimal inopérant, et le nonce
  expirerait au bout de 12 à 24 heures et ferait échouer tous les envois. Mise en œuvre :
  - **côté thème, en place depuis le commit `38ef095`** : `stellbags_pages_sans_cache()`
    (`inc/requetes.php`), accrochée à `template_redirect` en **priorité 0**, donc avant
    `stellbags_traiter_formulaires()` (priorité 10) et avant toute sortie, déclare
    `DONOTCACHEPAGE` à `true` si `is_page( array( 'sur-mesure', 'formation' ) )`, avec une
    garde `defined()`. La réponse au POST arrive sur la même page (`action="#devis"`,
    `action="#inscription"`), donc elle est exclue elle aussi. `DONOTCACHEPAGE` n'est pas
    une constante du cœur mais une convention lue par les extensions de cache : `À VÉRIFIER`
    sur la version de WP Super Cache installée (test T-3 du rapport QA E-1/E-2) ;
  - **côté exploitation, à faire par le DevOps** : exclure aussi `/sur-mesure/` et
    `/formation/` dans les réglages de WP Super Cache (11.4, étape 5).
  - **Limite** : la constante n'est vue que par une extension de cache en PHP. Un cache placé
    devant PHP chez l'hébergeur (cache serveur ou réseau) ne la lit pas, et le thème n'envoie
    pas d'en-tête anti-cache sur ces pages. Dépend de Q-A2. La QA recommande d'ajouter
    `nocache_headers()` dans `stellbags_pages_sans_cache()` (B-5) : recommandation non
    retenue à ce jour, à trancher avec Q-A2.
  - E-2 est corrigé dans le code mais **pas clos** : en attente des tests T-3 et T-4 (12.5).
- **Cache navigateur** des fichiers statiques (CSS, JS, polices, images) : en-têtes
  d'expiration posés au niveau du serveur ; dépend de l'hébergeur (Q-A2). Le numéro
  `STELLBAGS_VERSION` dans l'adresse des fichiers force le rechargement après une livraison.
- **Compression** gzip ou brotli des fichiers texte : au niveau du serveur, à vérifier chez
  l'hébergeur (Q-A2). Le budget CSS de 9.1 la suppose.
- Une seule feuille de style, chargée dans l'en-tête ; règles `@font-face` ajoutées en ligne
  par `wp_add_inline_style`. Pas de CSS par composant.
- jQuery **non chargé** côté public. À vérifier à chaque ajout d'extension.
- Aucun carrousel, aucune vidéo en accueil [S-6.5 RG-31].
- **Pas de carte Google intégrée** sur la page Contact : un lien « Ouvrir le plan » vers
  Google Maps. Zéro octet et zéro traceur sur la page (Q15). C'est ce que fait le code ; la
  v0.4 prévoyait un aperçu statique remplacé par la carte au clic [E-16].
- Aucun appel à un domaine extérieur dans le HTML public (polices et icônes hébergées).

---

## 10. Sécurité

### 10.1 Règles

| Point | Règle | Où |
|---|---|---|
| Sorties | `esc_html`, `esc_url`, `esc_attr`, `esc_textarea`, `wp_kses_post` sur **toute** valeur affichée | Tous les gabarits |
| Entrées | `sanitize_text_field`, `sanitize_textarea_field`, `absint`, `sanitize_email`, `esc_url_raw`, contrôle de liste pour les choix, format `AAAA-MM-JJ` pour les dates | `formulaires.php`, `meta-*.php`, `reglages.php` |
| Formulaires publics | `wp_nonce_field` à l'affichage, `wp_verify_nonce` au traitement | `formulaires.php` |
| Boîtes d'administration | Nonce par boîte (`stellbags_produit_nonce`, `stellbags_categorie_nonce`, `stellbags_formation_nonce`, `stellbags_session_nonce`, `stellbags_realisation_nonce`, `stellbags_seo_nonce`), `current_user_can`, sortie si sauvegarde automatique | `meta-*.php`, `taxonomies.php`, `seo.php` |
| Dupliquer | Lien signé par `wp_nonce_url`, capacité `create_produits` | `meta-produit.php` |
| Anti-robot | Pot de miel `stellbags_site` + délai minimal `STELLBAGS_DELAI_MINIMAL` mesuré depuis un **instant signé** (`stellbags_instant` + `stellbags_signature`, par `stellbags_signer_instant()`) : un robot ne peut plus se fabriquer un instant ancien. **Ni énigme ni case à cocher** : RG-24. Limite connue : un robot qui charge la page, attend 3 s et rejoue le couple instant/signature avec le nonce envoie un e-mail par requête tant que le nonce est valide | `formulaires.php` |
| Double envoi | Jeton `stellbags_jeton`, mémorisé une heure par un transient qui contient l'empreinte de la saisie (6.11) [S-4.5 US-42]. Même saisie : contrôle sans e-mail ; saisie différente : nouvelle demande (S14, en attente de décision) ; **jeton remis dans son état antérieur si l'e-mail n'est pas parti**. Suppose que la page n'est pas en cache (9.3) | `formulaires.php` |
| Photo d'inspiration | Type réel vérifié par `wp_check_filetype_and_ext`, 8 Mo maximum, JPEG/PNG/WebP seulement, dépôt dans `uploads/stb-temp/` | `formulaires.php` |
| Conservation | La photo est jointe à l'e-mail puis **supprimée du serveur** (`wp_delete_file`), que l'envoi réussisse ou non, et aussi quand aucun e-mail ne part (`$envoyer` faux). Aucune demande n'est conservée sur le site (Q9, RG-23). **Seul un condensé** de la saisie (empreinte, 6.11) est gardé dans le transient du jeton : valable une heure, effacé en base au plus tard à la purge des transients expirés, soit jusqu'à environ 25 heures (`À VÉRIFIER` : purge quotidienne). Ce condensé est un `md5` **sans clé** : donnée pseudonymisée, pas anonyme (B-19, ouvert : `wp_hash()` recommandé). Si PHP s'arrête sur une erreur fatale pendant le traitement, la photo est supprimée par le filet d'arrêt (`stellbags_filet_envoi_arret()`, « Envoi interrompu » ci-dessous). **Exception** : si la requête est **tuée par l'hébergeur** pendant l'envoi, le filet ne s'exécute pas et la photo reste dans `stb-temp/` ; prévoir son nettoyage (Q-A15, 12.1 ; en attendant, contrôle à la main par le DevOps, 11.4) | `formulaires.php` |
| Droits | Rôle `gerante` (3.4) : tout le contenu et les réglages, ni extension, ni fichier, ni utilisateur, ni catégorie | `roles.php` |
| Administration | `DISALLOW_FILE_EDIT` à `true` dans `wp-config.php` | DevOps |
| Transport | https sur tout le site, redirection depuis http, certificat valide [S-4.13 US-120] | DevOps |
| Comptes | Domaine, hébergement, accès au nom de la cliente ou de STELLBAGS (RG-43) ; un compte administrateur distinct du compte gérante | DevOps, ACTION HUMAINE REQUISE |
| Secrets | Aucun identifiant dans le dépôt (`CLAUDE.md` règle 7) | 10.2 |

**Échec d'envoi** : si `wp_mail` rend `false` (y compris au bout du délai SMTP, ci-dessous),
le site affiche le texte **T5** avec un lien
WhatsApp et **n'affiche pas** la confirmation [S-4.5 US-42] ; le jeton est remis dans son
état antérieur, donc un F5 refait un vrai essai. Le même état `echec` (T5) est aussi rendu
pour un nonce refusé et pour une signature d'instant absente ou fausse (6.11). Journalisation
côté serveur de l'échec, sans les données de la visiteuse : prévue, absente du code au
22/12/2026 [E-22].

**Envoi interrompu** (R-4, commit `9deb660`, et R-5, commit `fdc79c8` : corrigés dans le
code, **en attente des tests**, 12.5). Le risque : une requête interrompue pendant l'envoi ne
fait pas son ménage ; le jeton reste consommé, le F5 de la visiteuse donne T3 **sans e-mail**,
et la photo reste dans `stb-temp/`. Deux protections, de portée différente.

*1. Délai SMTP* (`stellbags_smtp()`, `inc/mail.php`). La valeur de `STELLBAGS_SMTP_DELAI`
(10.2), notée D ci-dessous, **15 s par défaut**, au moins 1 s, est appliquée à deux
propriétés publiques de PHPMailer, dont la valeur par défaut est 300 s (vérifié par la QA dans
PHPMailer 6.8.1, 6.9.2 et 7.4.1 ; version installée chez l'hébergeur `À VÉRIFIER`, Q-A2) :

| Propriété | Ce qu'elle borne | Valeur avec D = 15 |
|---|---|---|
| `PHPMailer::$Timeout` | Ouverture de la connexion ; lecture d'une ligne de réponse déjà commencée | 15 s |
| `SMTP::$Timelimit` (réglée par `$phpmailer->getSMTPInstance()->Timelimit`) | Attente de **chaque** réponse du serveur (accueil, EHLO, STARTTLS, AUTH, MAIL, RCPT, DATA, QUIT). PHPMailer la **double**, le temps d'une seule commande, pour la réponse finale après le contenu (`DATA END`), puis la remet à D | 15 s ; 30 s pour `DATA END` |

Durées **avant le retour de `wp_mail`** (c'est ce temps qui compte : le ménage du jeton et de
la photo se fait juste après), chiffres **corrigés par la QA** dans le rapport R-5 (2.2), pour
D = 15 s, port 587, `tls`, un seul hôte, un destinataire :

| Panne du serveur SMTP | Avant retour de `wp_mail` | Remarque |
|---|---|---|
| Injoignable, ou paquets ignorés | ≈ 15 s (D), plus la résolution DNS | Test T-18 |
| Connexion acceptée, aucun accueil | ≈ 15 s (D) | T-20, étape 20-a |
| **Accueil `220` reçu, puis silence** | **≈ 60 s (4 × D)** : EHLO, HELO, STARTTLS, QUIT | **Cas qui fixe la règle de réglage** [B-29]. Avec `ssl` (port 465) : ≈ 45 s (3 × D), plus la négociation TLS faite à la connexion, avant l'accueil (non chiffrée, `À VÉRIFIER` [B-32]). T-20, étape 20-b |
| Muet après `AUTH` ou après `RCPT` | ≈ 30 s (2 × D) | — |
| Muet après `MAIL` | ≈ 15 s, puis `QUIT` (15 s) en fin de script, après le ménage | — |
| Muet après le contenu (`DATA END`) | ≈ 30 s (2 × D), puis `QUIT` (15 s) en fin de script, après le ménage | T-20, étape 20-c |
| Serveur lent à **chaque** étape, juste sous D (théorique) | **195 à 210 s** : connexion, 9 ou 10 réponses (AUTH en 2 ou 3 échanges), 2 × D pour `DATA END`, `QUIT` | **Pas un plafond** [B-30] : une réponse EHLO sur plusieurs lignes peut durer environ 2 × D ; une ligne commencée puis interrompue une fois ajoute jusqu'à D ; une ligne envoyée octet par octet n'est pas bornée **en pratique** (en théorie, environ 512 × D, soit ≈ 2 h avec 15 s, d'après la lecture de PHPMailer par la QA [B-33] ; `À VÉRIFIER`, serveur défaillant ou hostile seulement) |

Ce que le délai **ne couvre pas** : la résolution DNS de l'hôte (résolveur du serveur) ; la
négociation TLS, après `STARTTLS` ou, avec `ssl`, dès la connexion (`À VÉRIFIER` : PHPMailer
ne la règle pas ; avec `ssl`, elle est peut-être bornée par le délai de connexion [B-32]) ; l'écriture du
message sur le réseau (un serveur qui cesse de lire au milieu d'une photo n'est pas borné en
pratique) ; l'envoi sans SMTP, par la fonction `mail()` de PHP (sans `STELLBAGS_SMTP_HOTE`),
que ce réglage ne touche pas.

**Contrepartie** [B-31, documentée dans l'en-tête de `inc/mail.php`, commit `2ded278`] : un
serveur **lent mais fonctionnel** échoue désormais là où il passait avec 300 s (600 s pour la
fin du message, `DATA END`) [B-34 a)]. Une réponse plus lente que D (30 s pour `DATA END`, par exemple analyse
d'une pièce jointe de 8 Mo) donne `echec` (T5). Si le serveur a **déjà pris** le message, l'e-mail
part quand même : T5 est affiché à tort, le jeton est libéré, et le nouvel essai de la
visiteuse envoie un **second e-mail (doublon)**. Jamais de perte. De même, un serveur qui
retarde son accueil de plus de D (« greet delay ») fait échouer **tous** les envois. Le test
T-22 mesure la marge réelle sur le serveur de l'hébergeur.

**Règle de réglage, contraignante** : **4 × `STELLBAGS_SMTP_DELAI` doit rester nettement
sous le délai de l'hébergeur**, c'est-à-dire le délai du serveur web ou de PHP-FPM
(`request_terminate_timeout` ou équivalent, Q-A2), **et non** `max_execution_time`. Raisons :
sous Linux, `max_execution_time` ne compte pas le temps d'attente du réseau ; et si D le
dépasse, PHPMailer relève lui-même la limite pendant la connexion (hors Windows). Exemple :
un hébergeur qui coupe à 60 s ne laisse **aucune marge** avec 15 s ; il faudrait D ≤ 10 s.
« Nettement », parce qu'une étape lente mais réussie s'ajoute aux 4 × D : accueil reçu à 14 s,
puis silence, donne environ 74 s avec D = 15 s (chiffre de la QA, rapport B-29/B-30, 2.2).
Valeur documentée : **15 s**, celle du code ; le choix entre 15 et 10 s par défaut est une
question ouverte (Q-A14, 12.1), à trancher avec la réponse de l'hébergeur à Q-A2. La règle
tire D vers le bas, B-31 vers le haut : si T-22 montre un accueil plus long que la moitié de D,
ou un `250` final plus long que D (la moitié de 2 × D), le signaler à l'Architecte avant la
mise en ligne.

*2. Filet d'arrêt* (`stellbags_filet_envoi()`, `stellbags_filet_envoi_arret()`,
`stellbags_remettre_jeton()`, `inc/formulaires.php`, 6.1). Armé après l'enregistrement du
jeton et après le dépôt de la photo, désarmé dès le retour de `wp_mail`, remis à zéro à la
fin du traitement (6.11). Si **PHP s'arrête** sur une erreur fatale pendant ce temps, la
fonction d'arrêt supprime la photo et remet le jeton dans son état antérieur, une seule fois,
sans rien afficher. Il ne libère jamais le jeton d'une autre requête (un jeton déjà vu n'est
jamais confié au filet).

- **Ce qu'il couvre** : mémoire épuisée (construction de la pièce jointe, cas le plus
  probable), exception non attrapée. La visiteuse voit alors la page « erreur critique » de
  WordPress (code 500), **pas** T5 ni le lien WhatsApp (contraire à l'esprit de US-42, non
  corrigé) ; son F5 refait un vrai essai.
- **Limite principale : requête tuée par l'hébergeur.** Aucune fonction d'arrêt ne s'exécute :
  jeton laissé, F5 → T3 sans e-mail, photo laissée dans `stb-temp/`. Seul le délai SMTP, réglé
  selon la règle ci-dessus, protège ce cas. Si l'hébergeur coupe seulement la connexion de la
  visiteuse (504) sans tuer PHP, le ménage normal a lieu à la fin de l'envoi. Lequel des deux
  s'applique : `À VÉRIFIER` (Q-A2). R-4 reste donc ouvert **par nature** pour ce cas.
- **Sous Linux, une attente réseau ne déclenche pas le délai d'exécution de PHP** : le filet
  ne se déclenche pratiquement jamais sur une panne SMTP ; c'est le délai SMTP qui la traite.
- **Doublon possible** [B-26] : le filet est encore armé entre l'acceptation du message par
  le serveur et le retour de `wp_mail` (attente du `250` final, `QUIT`, action
  `wp_mail_succeeded`). Un arrêt de PHP à ce moment libère le jeton d'un e-mail déjà parti :
  le F5 envoie un second e-mail. Fenêtre ramenée à 30 s environ par R-5. Jamais de perte.
- **Fenêtre après le désarmement** [B-27] : un arrêt entre le désarmement et le ménage normal
  laisserait la photo ou le jeton d'un `echec`. Sans réseau, négligeable.
- **Filet désactivé** si une fonction d'arrêt enregistrée avant lui appelle `exit` : un
  gabarit `wp-content/php-error.php` ou un `wp-content/fatal-error-handler.php` qui appelle
  `exit` ou `die`, une extension qui met `exit` à vrai par le filtre `wp_php_error_args`, ou une
  extension qui remplace le gestionnaire de `wp_die`. Le gestionnaire d'erreurs fatales de
  WordPress, dans sa configuration par défaut, n'appelle pas `exit` : le filet s'exécute après
  lui (vérifié par la QA dans les sources du cœur). Règle de mise en ligne en 11.4.
- **Effet de bord** : avant le filet, WordPress peut envoyer un e-mail de « mode de
  récupération » à l'administrateur, par le même réglage SMTP, donc avec la même attente si le
  SMTP est en panne (`À VÉRIFIER` lors de T-19).
- Le filet ne couvre pas l'envoi par `mail()` sans SMTP, qui reste non borné (en pratique
  `sendmail` dépose en file locale et rend la main vite, `À VÉRIFIER` chez l'hébergeur).

### 10.2 Constantes SMTP

À déclarer dans `wp-config.php`, **jamais dans le dépôt**. Sans elles, WordPress envoie avec
la fonction mail du serveur.

| Constante | Contenu |
|---|---|
| `STELLBAGS_SMTP_HOTE` | Serveur SMTP |
| `STELLBAGS_SMTP_PORT` | Port, 587 par défaut |
| `STELLBAGS_SMTP_UTILISATEUR` | Identifiant, sert aussi d'expéditeur |
| `STELLBAGS_SMTP_MOTDEPASSE` | Mot de passe |
| `STELLBAGS_SMTP_CHIFFREMENT` | `tls` par défaut |
| `STELLBAGS_SMTP_DELAI` | **Facultative.** Délai SMTP en secondes, **15 par défaut**, au moins 1 (`max( 1, (int) STELLBAGS_SMTP_DELAI )`). Appliqué à la connexion (`PHPMailer::$Timeout`) et à l'attente de chaque réponse (`SMTP::$Timelimit`, doublé par PHPMailer pour la fin du message), commits `9deb660` et `fdc79c8`. Sans effet sans SMTP configuré (envoi par `mail()`). **Règle de réglage** : une panne d'un seul échange peut coûter jusqu'à **4 fois** le délai avant la fin de l'envoi (accueil reçu puis silence : EHLO, HELO, STARTTLS, QUIT), soit 60 s avec 15 s ; choisir le délai pour que **4 fois sa valeur reste nettement sous le délai du serveur web ou de PHP-FPM** de l'hébergeur (Q-A2), pas seulement sous `max_execution_time`. Valeur réelle À COMPLÉTER après Q-A2 ; valeur par défaut 15 ou 10 s : Q-A14. Détail en 10.1 |

Ce n'est pas un secret, mais elle se déclare au même endroit que les autres, dans
`wp-config.php`.

**Clés secrètes de `wp-config.php`** : elles servent aussi à signer l'instant d'affichage
(`wp_hash()`, 6.11). Les changer (migration, extension de sécurité) fait échouer une fois
(T5) les formulaires ouverts à ce moment, comme un nonce expiré. À noter dans la procédure de
mise en ligne (11.4).

ACTION HUMAINE REQUISE : obtenir ces identifiants et les saisir sur le serveur (Q-A8).

---

## 11. Sauvegardes, environnements et mise en ligne

### 11.1 Environnements

| Environnement | Usage | Contenu |
|---|---|---|
| Local | Développement et tests | Produits `DEMO`, images provisoires |
| Préproduction | Recette par la cliente | Produits `DEMO`, **bloqué à l'indexation** |
| Production | Site public | Contenus réels uniquement |

`CLAUDE.md` règle 5 : **aucune mise en ligne publique avec des images de démonstration**. La
préproduction est protégée par mot de passe au niveau du serveur, pas seulement par une
balise d'indexation. Sa disponibilité (sous-domaine, protection) dépend de l'hébergeur
(Q-A2).

### 11.2 Ce qui est versionné

Seulement `wordpress/wp-content/themes/stellbags/`. Ni le cœur de WordPress, ni les
extensions, ni `wp-config.php`, ni `wp-content/uploads/`.

### 11.3 Sauvegardes

| Quoi | Fréquence | Où | Rétention | Qui vérifie |
|---|---|---|---|---|
| Fichiers (`wp-content`) + base | Automatique, hebdomadaire au minimum [S-6.6 RG-42] | Stockage externe à l'hébergement, **au nom de la cliente** (RG-43) ; choix du stockage À COMPLÉTER | 4 sauvegardes au minimum (un mois) — proposition | DevOps |
| Avant chaque mise en ligne ou mise à jour | À la demande | Idem | Gardée jusqu'à la suivante | DevOps |

Une restauration de test est faite au moins une fois avant la livraison, sur la
préproduction : une sauvegarde jamais restaurée ne vaut rien [S-4.13 US-120]. Le DevOps
fournit la preuve (date, sauvegarde utilisée, résultat).

### 11.4 Mise en ligne

1. Sauvegarde complète.
2. Envoi du thème par FTP/SFTP ou `git pull` selon ce que permet l'hébergeur (Q-A2).
3. Augmentation de `STELLBAGS_VERSION` si `style.css` ou un script a changé.
4. Activation du thème au premier déploiement : pages, catégories, rôle et adresses créés
   automatiquement. Contrôle de `/creations/`, `/creations/sacs/` et d'une fiche produit.
5. Réglages : WP Super Cache, avec **`/sur-mesure/` et `/formation/` exclues** dans les
   réglages de l'extension (en plus de `DONOTCACHEPAGE` posée par le thème, 9.3) ;
   UpdraftPlus, réglages STELLBAGS, `DISALLOW_FILE_EDIT`, constantes SMTP, avec
   `STELLBAGS_SMTP_DELAI` facultative, réglée selon la règle de 10.1 (4 × le délai nettement
   sous le délai de l'hébergeur). Contrôle : test T-3
   du rapport QA E-1/E-2 (aucun dossier `sur-mesure/` ni `formation/` dans le cache de
   l'extension, jeton différent à chaque affichage).
   **Ne pas installer de `wp-content/php-error.php` ni de `wp-content/fatal-error-handler.php`
   qui appelle `exit` ou `die`** : il désactiverait le filet d'arrêt (10.1). S'il en faut un un
   jour (par exemple pour afficher T5 et le lien WhatsApp au lieu de la page d'erreur de
   WordPress), il doit se terminer **sans** `exit`. Vérifier aussi qu'aucune extension ne fait
   de même (filtre `wp_php_error_args`, remplacement du gestionnaire de `wp_die`).
6. **Vidage du cache, à chaque déploiement du thème** : une page mise en cache avant le
   déploiement continuerait d'être servie (en particulier une page à formulaire mise en cache
   avant le commit `38ef095`).
7. Recherche de `DEMO` et de `À COMPLÉTER` sur tout le site, contenus et médias compris :
   zéro résultat exigé [S-6.6 RG-40].
8. Contrôle des sept entrées du menu, d'une fiche produit, du lien WhatsApp (DEMO-12 en
   préproduction) et des deux formulaires sur un vrai téléphone ; envoi d'un e-mail de test.
9. Mesure du protocole RG-30 sur l'accueil et une fiche produit.
10. Contrôle de `wp-content/uploads/stb-temp/` : **vide** après les tests d'envoi. Une photo
    restée là est une donnée personnelle conservée contre Q9 et RG-23 : la supprimer, et
    chercher la cause (requête tuée par l'hébergeur, 10.1). À refaire après tout incident
    d'envoi, tant que Q-A15 n'est pas tranchée.

**Recette des corrections de formulaires, sur la préproduction, avant la mise en ligne.**
Tests écrits par la QA, **jamais exécutés** à ce jour (ni PHP ni WordPress dans son
environnement). Les numéros renvoient au rapport cité : un même numéro peut désigner deux
tests différents d'un rapport à l'autre (T-7 ; T-18, dont la version du rapport R-4 remplace
celle du rapport R-1, jugée fausse par la QA).

| Test | Rapport | Ce qu'il vérifie | Bug |
|---|---|---|---|
| T-1, T-2 | E-1/E-2 | Accueil sans erreur fatale ; rendu de l'accueil à 360 px | E-1 |
| T-3, T-4 | E-1/E-2 | Pages à formulaire hors cache ; deux visiteuses, deux demandes | E-2 |
| T-5 à T-10 | B-1/B-2 | Double appui, correction rapide après une erreur, F5 après un échec, instant falsifié, robot rapide, page ouverte avant le déploiement | B-1 |
| T-13, T-14 | B-1/B-2 | Lien WhatsApp DEMO-12 et e-mail d'inscription sans entité HTML | B-2, B-14 |
| T-11 (version finale), T-15 à T-17 | R-1 | Retour arrière après une erreur, variantes S14, double appui pendant un envoi lent, jetons posés avant le déploiement | R-1 |
| **T-18** (révisé) | R-4, rejoué en non-régression par R-5 | Hôte SMTP qui ignore les paquets (`192.0.2.1`) : T5 au bout d'environ 15 s (5 s avec `STELLBAGS_SMTP_DELAI` = 5), aucune ligne de jeton, `stb-temp/` vide ; SMTP rétabli, F5 → T3 et un e-mail avec la photo. Devis et inscription | R-4 |
| **T-19** | R-4 | Filet d'arrêt, par une erreur fatale provoquée (extension obligatoire de test dans `wp-content/mu-plugins/`, **jamais en production**, supprimée après) : page d'erreur critique, aucun e-mail, aucune ligne de jeton, `stb-temp/` vide ; contre-épreuve ; variantes inscription, jeton déjà vu, `php-error.php` qui appelle `die` | R-4 |
| **T-20** (révisé) | R-5 | Faux serveur SMTP (`ncat`) : 20-a aucun accueil → T5 vers 15 s ; 20-b accueil puis silence → T5 vers **60 s** (si la requête est coupée avant, la durée relevée est le délai de l'hébergeur, Q-A2) ; 20-c muet après le contenu → T5 vers 30 s ; 20-d avec un délai de 5 s → 5, 20 et 10 s | R-4, R-5 (20-b est le cas décrit par B-29, clos sans ce test, 12.5) |
| **T-21** (facultatif) | R-4 | Erreur provoquée sur `wp_mail_succeeded` : un e-mail, puis un second au F5. Documente le doublon, ne bloque pas | B-26 |
| **T-22** | R-5 | Vrai serveur SMTP de l'hébergeur, photo de 8 Mo, journal de débogage de PHPMailer : durée de l'accueil et du `250` final, comparées à D et 2 × D. **Le journal contient l'identifiant SMTP en clair : le vider après le test**, et supprimer le fichier de test | B-31, Q-A14 |

Non-régression à rejouer avec ces tests : T-5 à T-9 (B-1/B-2), T-11, T-15, T-16 (R-1), avec à
chaque envoi le contrôle de `stb-temp/` et de la durée de la requête. **Tests sous Windows** :
`max_execution_time` y compte le temps réel et PHPMailer ne le relève pas ; régler
`max_execution_time` à 120 pour T-20, ou faire les tests sur la préproduction Linux.

**Effets transitoires à connaître au déploiement des corrections de formulaires** (à
prévenir, pas à corriger) :

| Situation | Effet attendu | Durée |
|---|---|---|
| Formulaire ouvert dans un navigateur **avant** le déploiement de `8fc4d18` (pas de champ `stellbags_signature`) | L'envoi donne **T5 une fois**, avec lien WhatsApp, aucun e-mail ; le formulaire revient vide (B-13). Le renvoi suivant fonctionne. Test T-10 du rapport QA B-1/B-2 | Jusqu'à ce que les pages ouvertes avant soient rechargées |
| Changement des clés secrètes de `wp-config.php` | Même effet : T5 une fois pour les formulaires ouverts (10.2) | Idem |
| Jetons posés par l'ancien code **avant** le déploiement de `9bda3d0` : leur transient vaut `1`, pas une empreinte | Un F5 sur une confirmation obtenue juste avant le déploiement, ou un double appui à cheval sur le déploiement, est traité comme une nouvelle demande : **second e-mail possible** (doublon, jamais de demande perdue). Test T-17 du rapport QA R-1 | **Une heure** après le déploiement (durée de validité des jetons) |

Conseil d'exploitation : déployer ces corrections à une heure creuse, puis vider le cache.

**ACTION HUMAINE REQUISE** : achat du domaine et de l'hébergement au nom de Stella, création
de l'adresse e-mail professionnelle si elle est retenue, identifiants SMTP, compte du
stockage des sauvegardes, accès à la fiche Google Business Profile [S-8.3].

---

## 12. À COMPLÉTER : points à trancher

### 12.1 Questions pour la direction de projet

**Q-A1 — close le 18/12/2026** : thème autonome retenu, `CLAUDE.md` corrigé (section 1.3).

| N° | Question | En attendant |
|---|---|---|
| Q-A3 | Champs personnalisés écrits à la main : appliqué dans le code. À acter. | À la main |
| Q-A6 | Référencement par le code du thème (`inc/seo.php`) : appliqué dans le code. À acter. | Code du thème |
| Q-A9 | Carte de la page Contact : un simple lien « Ouvrir le plan » (code actuel) satisfait-il US-81 (« une carte ou son aperçu ») ? Sinon, un aperçu statique fourni par la cliente, sans carte intégrée. [E-16] | Lien simple |
| Q-A10 | Texte du message d'accueil (`stb_bienvenue`) et liste des engagements de la page Atelier : écrits par l'équipe, à faire valider par Stella [S-4.8, charte 3.3 bis]. | Textes en place, signalés |
| Q-A12 | **Décision S14, à trancher par la direction de projet.** Après une confirmation, la visiteuse revient en arrière, modifie sa saisie et renvoie : faut-il qu'un **second e-mail** parte avec la version modifiée (comportement du code depuis `9bda3d0`, 6.11), ou revenir à l'ancien comportement (T3 sans e-mail, correction perdue) ? Éléments : US-42 vise le double appui (deux envois identiques), pas une saisie modifiée ; avis QA favorable au second e-mail ; doublons possibles B-20 et B-21. Option facultative, à décider par l'Analyste si le second e-mail est retenu : une ligne « nouvelle version d'une demande déjà envoyée » dans l'e-mail. Test T-15 du rapport QA R-1 | Comportement du code (second e-mail), **non validé** |
| Q-A13 | **B-14, à trancher par l'Analyste.** Le message WhatsApp contient l'apostrophe droite `'` du titre saisi ; la fiche affiche l'apostrophe typographique `’` (`wptexturize`). US-32 dit « identique […] apostrophes comprises ». Accepter l'apostrophe droite, ou appliquer au message la même typographie que la fiche ? (7.3) Test T-13 du rapport QA B-1/B-2, étape 7 | Apostrophe droite (code actuel), **non validé** |
| Q-A14 | **15 ou 10 s par défaut pour `STELLBAGS_SMTP_DELAI` ?** Décision de la direction de projet, à prendre avec la réponse de l'hébergeur à Q-A2. Pour 10 s : un hébergeur qui coupe à 60 s ne laisse aucune marge avec 15 s (4 × 15 = 60, B-29), la QA suggère de l'envisager. Pour 15 s : moins de faux échecs et de doublons sur un serveur lent (B-31) ; mesure par T-22. La constante dans `wp-config.php` permet de régler la valeur sans toucher au code ; seule la valeur **par défaut** du code (`inc/mail.php`) est en question. Si 10 s est retenu : correction par le Back-end, puis mise à jour de 10.1 et 10.2 | **15 s** (code actuel), documenté en 10.1 et 10.2 |
| Q-A15 | **Nettoyage de `stb-temp/`** (I-21 du rapport QA R-4). Une requête tuée par l'hébergeur laisse la photo d'inspiration dans `wp-content/uploads/stb-temp/` (10.1). Faut-il un nettoyage périodique (par exemple, fichiers de plus d'une heure) ? Personne ne l'a demandé ; non arbitré en v0.7. S'il est retenu, l'Architecte fixera le nom de la fonction et du crochet avant que le Back-end l'écrive (mécanisme de planification `À VÉRIFIER` selon l'hébergeur, Q-A2) | Contrôle à la main par le DevOps (11.4, étape 10) |

### 12.2 Questions qui dépendent de l'hébergeur

| N° | Question | Qui répond |
|---|---|---|
| Q-A2 | Hébergeur retenu, version de PHP (8.0 minimum, 8.1 visée), accès `git` ou FTP seul, tâches planifiées, limite de taille d'envoi (8 Mo nécessaires), compression gzip/brotli, en-têtes d'expiration, préproduction protégée. **Délai du serveur web ou de PHP-FPM** (`request_terminate_timeout` ou équivalent : LiteSpeed, Apache, mandataire) et **comportement à son expiration** (processus PHP tué, ou seulement connexion de la visiteuse coupée) : conditionne `STELLBAGS_SMTP_DELAI` (règle de 10.1) et Q-A14 ; relever aussi `max_execution_time`. Ports SMTP sortants autorisés (587, 465). Version de WordPress installée, donc de PHPMailer (R-5 vérifié en 6.8.1, 6.9.2, 7.4.1). Préciser si des tests se font en local sous Windows (`max_execution_time` y compte le temps réel). Dépend de Q25 [S-9.3]. ACTION HUMAINE REQUISE si ces réglages ne sont lisibles qu'avec le compte d'hébergement. | Direction + DevOps |
| Q-A5 | Conversion des JPEG du téléphone en WebP : extension (à vérifier), ou bibliothèque d'images du serveur ? Dépend de ce que l'hébergeur a installé. | DevOps |
| Q-A7 | Outil de statistiques sans traceur, compatible avec l'hébergement et RG-45, capable de compter séparément les deux boutons WhatsApp et d'exclure la gérante (US-105, Q15). | DevOps, puis direction |
| Q-A8 | Identifiants SMTP pour l'envoi des formulaires. Dépend de l'adresse e-mail retenue (Q25). ACTION HUMAINE REQUISE. | Cliente + DevOps |
| Q-A11 | Stockage externe des sauvegardes au nom de la cliente, et rétention. ACTION HUMAINE REQUISE pour le compte. | Cliente + DevOps |

### 12.3 Questions des spécifications qui touchent l'architecture

| N° [S-9] | Effet sur l'architecture | En attendant |
|---|---|---|
| **Q1** | Slugs des pages et des catégories : figés à la mise en ligne. **À trancher en priorité.** | Slugs de la section 5 |
| Q2 | Format et auteur des références `stb_reference`. | Saisie à la main, unique |
| Q3, Q4, Q6 | Closes : 40 à 60 produits ; une catégorie par produit ; plus de couleur. | Appliqué |
| Q5 | Textes des messages WhatsApp RG-12 et RG-14 ; « le sac Sac… » si le nom commence par « Sac ». | Messages de 7.2 |
| Q7 | Bouton WhatsApp actif sur un produit épuisé. | Actif |
| Q8 | Champs de l'inscription, gestion des places. | Champs de 6.11, sans places |
| Q9 | Taille et nombre de photos d'inspiration ; aucune copie conservée. | 1 photo, 8 Mo, rien de conservé |
| Q11 | Texte cérémonie dans la description du terme Sacs. | Description du terme |
| Q14 | Protocole de mesure RG-30. | RG-30 |
| Q15 | Bandeau de consentement : dépend de l'outil de statistiques (Q-A7) et de l'absence de carte intégrée. | Aucun traceur |
| Q17 | Nouveautés = 4 plus récentes. | Par date |
| Q22 | Prix en FCFA seulement : un seul champ `stb_montant`. | FCFA |
| Q23 | E-mail dans le devis : ajouterait un champ `email` en 6.11. | Pas d'e-mail |
| Q24 | Quartier, carte, horaires, livraison : réglages `stb_quartier`, `stb_carte_url`, `stb_horaires`, contenu de la page Contact. Numéro d'appel (Q-A4). | Vides, blocs masqués |
| Q25 | Domaine, hébergeur, e-mail professionnel : conditionnent Q-A2 et Q-A8. | — |
| Q26 | Adresses des réseaux : réglages `stb_facebook`, `stb_instagram`, `stb_tiktok`. | Vides, liens masqués |
| Q27 | Mentions légales, durée de conservation des données. | Pages à remplir |
| Q28 | Cibles des indicateurs : conditionnent le choix de l'outil de statistiques. | — |
| Q31 | Forme de l'accord des personnes photographiées (case `stb_accord`). | Case à cocher |

### 12.4 Dépendance au document de charte — levée

`docs/charte.md` a figé le gabarit d'image le 18/12/2026 (v0.2) ; la v0.3 du 20/12/2026 ne
change pas les tailles. Les cinq tailles de la charte 3.2 et la taille d'ouverture de la
charte 3.3 sont renseignées en 9.2. La charte annonce « cinq tailles » : la sixième,
`stb-ouverture`, est à y ajouter par l'Agent UX/UI [E-9].

### 12.5 Écarts entre ce document et le code du thème (relevé du 22/12/2026, mis à jour en v0.9 au commit `2ded278`)

Aucun nom n'a été changé en silence. Le code est hors du périmètre de l'Architecte : chaque
correction de code est à faire par l'agent indiqué. « Retenu » dit quelle version fait foi.

| N° | Gravité | Élément | Document | Code (fichier) | Retenu | Qui corrige |
|---|---|---|---|---|---|---|
| E-1 | **Bloquant** | `stellbags_logo_complet()` | Absente en v0.4 | **Corrigé dans le code, commit `38ef095`** : fonction créée dans `inc/affichage.php` (6.1). **En attente des tests T-1 et T-2** (rapport QA E-1/E-2) : **non clos** | Créer la fonction dans `inc/affichage.php` : adresse de `img/logo-stellbags.png` s'il existe, sinon chaîne vide (comportement décrit dans le `README.md` du thème) | Back-end (fait) ; tests : QA |
| E-2 | **Bloquant** | Pages à formulaire et cache | Rien en v0.4 | **Corrigé dans le code (part thème), commit `38ef095`** : `stellbags_pages_sans_cache()` dans `inc/requetes.php`, `template_redirect` priorité 0 (9.3). **En attente des tests T-3 et T-4** (rapport QA E-1/E-2) et de l'exclusion dans WP Super Cache : **non clos** | Document (9.3) : `DONOTCACHEPAGE` sur `/sur-mesure/` et `/formation/` + exclusion dans WP Super Cache | Back-end (fait) ; DevOps (exclusion, 11.4) ; tests : QA |
| E-3 | **Majeur** | Saisie de `stb_galerie` | Liste d'ID de médias | Champ texte où la gérante tape des identifiants (`inc/meta-produit.php`, définition du champ) : contraire à US-100 | Document : sélecteur de médias de WordPress (`wp_enqueue_media()` en administration), stockage inchangé (ID séparés par des virgules) | Back-end |
| E-4 | **Majeur** | Image de partage par défaut | Non précisée | `og:image` retombe sur `img/produit-sans-photo.svg` (`inc/seo.php`, `stellbags_balises_tete`) : non affichée par WhatsApp et Facebook (À VÉRIFIER) ; US-35 | Document (9.2) : `img/partage-defaut.jpg`, 1200 × 630 | UX/UI (visuel) + Back-end |
| E-5 | Mineur | Visuel neutre | `img/produit-sans-photo.webp` | `img/produit-sans-photo.svg` (`inc/images.php`) | **Code** : SVG plus léger et net à toute taille. Document mis à jour | — |
| E-6 | Mineur | `capability_type` du CPT | `'produit'` | `[ 'produit', 'produits' ]` (`inc/post-types.php`) | **Code** : forme correcte pour obtenir `edit_produits`. Document mis à jour | — |
| E-7 | Mineur | Taxonomie : `query_var`, `capabilities`, `meta_box_cb` | Absents | `categorie`, `manage_categories_produit`, `assign_categories_produit`, `stellbags_meta_box_categorie` (`inc/taxonomies.php`) | **Code**. Document mis à jour (3.3, 3.4) | — |
| E-8 | Mineur | Slug `produit` interdit | Refusé avec message explicite | Remplacé en silence par `produit-2` (`inc/taxonomies.php`, `stellbags_refuser_slug_produit`) | **Code** : seul un administrateur crée des termes. Document mis à jour | — |
| E-9 | Mineur | Taille de la photo d'ouverture | « Ne passe pas par `add_image_size` » | `stb-ouverture` 1200 × 1500 déclarée (`inc/images.php`) | **Code** : applique la charte 3.3 (4:5, 1200 px). Document mis à jour ; charte à compléter | UX/UI (charte) |
| E-10 | Mineur | Réglages `stb_accroche`, `stb_devise`, `stb_bienvenue` | Absents | Présents (`inc/reglages.php`) | **Code**. Document mis à jour (4.6) | — |
| E-11 | Mineur | Valeur de départ de `stb_email` | `jiofackstella@gmail.com` | Vide, avec repli sur l'e-mail d'administration (`inc/reglages.php`) | **Document** (RG-20) : valeur de départ `jiofackstella@gmail.com`, repli conservé | Back-end |
| E-12 | Mineur | Valeur de départ de `stb_quartier` | À COMPLÉTER | `Yaoundé` | **Code** : la ville est connue, le quartier reste À COMPLÉTER | — |
| E-13 | Mineur | Textes de l'accueil | Trois gammes ; une seule formation | « Nos quatre gammes » (`front-page.php` ligne 66) ; texte de secours « Formations en initiation et en perfectionnement » (`front-page.php` ligne 111) contraire à [S-4.6] | **Document** : un titre qui ne compte pas faux (RG-01) ; texte de secours sans niveaux, par exemple le titre de la page « Formations au perlage » [C] | Front-end |
| E-14 | Cosmétique | Commentaires et notes périmés | — | « quatre catégories » (`inc/setup.php`, commentaire de `stellbags_activation`) ; « initiation, perfectionnement » (`inc/post-types.php`) ; « quatre catégories » et références v0.3 (`README.md`) | Mettre à jour | Back-end |
| E-15 | Mineur | Chargement du JavaScript | `defer` | En pied de page, `$in_footer = true` (`inc/assets.php`) | **Code** : non bloquant aussi. Document mis à jour | — |
| E-16 | Mineur | Carte de la page Contact | Aperçu statique remplacé par la carte au clic | Simple lien « Ouvrir le plan » (`page-contact.php`) | **Code**, sous réserve de Q-A9 | Direction |
| E-17 | Mineur | Description de la fiche | `wp_kses_post` | `the_content()` (`single-produit.php`) | **Code** : contenu filtré à l'enregistrement, et filtres du cœur nécessaires. Document mis à jour | — |
| E-18 | Mineur | Fiche et carte | — | Ligne « Catégorie » dans la fiche, référence sur la carte | **Code**. Document mis à jour (6.4, 6.5) | — |
| E-19 | **Majeur** | Message de refus d'une réalisation | Publication refusée sans accord | Le message est préparé (`inc/meta-realisation.php`) mais `stellbags_message_erreurs()` ne l'affiche que pour `produit` (`inc/meta-produit.php`) : la gérante ne sait pas pourquoi sa photo n'est pas publiée | **Document** : afficher le message aussi pour `realisation` | Back-end |
| E-20 | Mineur | Plus de six photos | Refus avec message [S-5.1] | Troncature silencieuse à 5 photos supplémentaires (`inc/meta-produit.php`, `inc/images.php`) | **Document** : message à la gérante quand des photos sont écartées | Back-end |
| E-21 | Mineur | Champs obligatoires de `formation` | Oui [S-5.3] | Aucun contrôle (`inc/meta-formation.php`) | **Document**, priorité basse : aucune formation n'est publiée, le texte est dans la page | Back-end |
| E-22 | Mineur | Journal d'échec d'envoi | Prévu | Absent (`inc/formulaires.php`) | **Document** : journaliser l'échec sans données personnelles. `À VÉRIFIER` : mécanisme selon l'hébergeur (journal PHP) | Back-end |
| E-23 | Mineur | `STELLBAGS_VERSION` | — | `'0.1.0'` alors que le `README.md` annonce 0.3.0 (`functions.php`) | Aligner et augmenter à chaque livraison (11.4) | Back-end |
| E-24 | Cosmétique | Emplacement de menu `pied` | — | Déclaré (`inc/setup.php`), non utilisé par `footer.php` | **Code** tel quel ; à retirer ou à utiliser, au choix du Front-end | Front-end |
| E-25 | Mineur | Choix de session dans l'inscription | « la date est visible […] dans le choix de session » (US-102) | La liste affiche le **titre** de la session, pas sa date (`gabarits/formulaire-inscription.php`) | **Document** : afficher la date lisible, comme dans `page-formation.php` | Front-end |

**Bugs relevés par la QA les 22/12/2026 et 28/12/2026** (rapports
`docs/qa/2026-12-22-corrections-e1-e2.md`, `docs/qa/2026-12-22-corrections-b1-b2.md`,
`docs/qa/2026-12-22-correction-r1.md`, `docs/qa/2026-12-22-correction-r4.md`,
`docs/qa/2026-12-28-correction-r5.md`, `docs/qa/2026-12-28-corrections-b29-b30.md`,
`docs/qa/2026-12-28-correction-b31.md`). Rien n'a pu
être exécuté par la QA (ni PHP ni WordPress) : « corrigé » veut dire **corrigé par lecture du
code**. **Aucun de ces points n'est clos** avant le passage des tests indiqués sur une
préproduction (liste en 11.4), **sauf l'exception suivante** : **un point qui ne modifie que
des commentaires est clos après relecture QA et `php -l`**. Condition : la QA a prouvé sur le
diff qu'aucune ligne exécutable n'a changé et que chaque bloc de commentaire est fermé ; un
test sur WordPress ne vérifierait alors qu'un comportement inchangé, et le seul risque restant
(erreur de syntaxe) est celui que `php -l` détecte. Tant que PHP n'est pas disponible, un tel
point est « clos sous réserve de `php -l` ». Les numéros de tests renvoient au rapport cité (le T-7 n'a pas
le même contenu dans les deux premiers rapports ; le T-18 du rapport R-1 est remplacé par le
T-18 révisé du rapport R-4).

*Corrigés dans le code, en attente des tests :*

| N° | Gravité | Élément | Fichier | Commit | Tests à passer avant de clore | Qui |
|---|---|---|---|---|---|---|
| B-1 | Majeur | Correction rapide après une erreur : T3 sans e-mail. Corrigé par l'instant d'origine réémis et signé (`stellbags_signature`, 6.11) | `inc/formulaires.php` | `8fc4d18` | T-5 à T-10 (rapport B-1/B-2) | Back-end (fait) ; tests : QA |
| B-2 | Majeur | Entités HTML (`&#8217;`, `&amp;`) dans le message WhatsApp et dans l'e-mail d'inscription. Corrigé par `stellbags_titre_brut()` (7.3) | `inc/whatsapp.php`, `inc/formulaires.php` | `8fc4d18` | T-13, T-14 (rapport B-1/B-2) ; reste B-14 (Q-A13) | Back-end (fait) ; tests : QA |
| R-1 | Majeur | Jeton consommé par un envoi sans e-mail, puis retour arrière : T3 sans e-mail. Corrigé par la remise du jeton et l'empreinte (`stellbags_empreinte_saisie()`, 6.11). Change aussi le comportement S14, **en attente de décision** (Q-A12) | `inc/formulaires.php` | `9bda3d0` | T-11, T-15 à T-17 (rapport R-1 ; son T-18 est remplacé par celui du rapport R-4) ; non-régression T-5 à T-9 | Back-end (fait) ; tests : QA ; décision S14 : direction |
| R-4 | Mineur | Envoi interrompu : jeton non remis, F5 → T3 sans e-mail, photo laissée dans `stb-temp/`. Corrigé par le délai SMTP `STELLBAGS_SMTP_DELAI` et le filet d'arrêt (`stellbags_filet_envoi()`, `stellbags_filet_envoi_arret()`, `stellbags_remettre_jeton()`), 10.1. **Correction partielle par nature** : une requête tuée par l'hébergeur avant le ménage n'est protégée que par le réglage du délai (règle de 10.1, Q-A2) | `inc/mail.php`, `inc/formulaires.php` | `9deb660` | T-18 (révisé), T-19 (rapport R-4) ; la QA demande aussi T-20 (rapport R-5) avant de clore | Back-end (fait) ; tests : QA ; délai de l'hébergeur : DevOps |
| R-5 | Mineur | Le délai SMTP ne bornait que la connexion, pas l'attente des réponses (300 s, 600 s pour la fin du message). Corrigé : le même délai règle aussi `SMTP::$Timelimit` (10.1) | `inc/mail.php` (`stellbags_smtp()`) | `fdc79c8` | T-20 (révisé), T-22 (rapport R-5) ; non-régression T-18, T-5 | Back-end (fait) ; tests : QA |
| B-29 | Mineur | Commentaire faux sur le « pire cas réaliste » (45 s au lieu de **60 s**, accueil reçu puis silence, 4 × le délai) et sur la règle de réglage. Corrigé dans le commentaire, sans changement de code (prouvé par la QA sur le diff), aligné sur 10.1 et 10.2. **Clos sous réserve de `php -l`** (exception ci-dessus) | `inc/mail.php`, en-tête lignes 41-43 et 59-66 | `0f0aa79` | Aucun test sur WordPress (commentaires seulement) ; `php -l wordpress/wp-content/themes/stellbags/inc/mail.php` → « No syntax errors detected » ; relu par la QA (rapport B-29/B-30, verdict Validé) | Back-end (fait) ; `php -l` : QA ou DevOps dès que PHP est disponible |
| B-30 | Cosmétique | Commentaires inexacts a) 9 ou 10 réponses, 195 à 210 s, pas un plafond ; b) ligne interrompue une fois / au compte-gouttes ; c) fonctions d'arrêt seulement si PHP est tué ; d) 0 ferait échouer chaque réponse. Corrigés dans le commentaire, sans changement de code. **Clos sous réserve de `php -l`** (exception ci-dessus) | `inc/mail.php`, en-tête lignes 46-57 et 66-70, bloc de `stellbags_smtp()` lignes 105-109 | `0f0aa79` | Idem B-29 | Idem B-29 |
| B-31 | Mineur | Contrepartie de R-5 : un serveur lent mais fonctionnel (> 15 s par réponse, > 30 s pour la fin du message) fait afficher T5 alors que l'e-mail peut être parti ; le nouvel essai envoie un doublon. Jamais de perte. Aucune correction de code demandée : contrepartie documentée dans l'en-tête, sans changement de code (prouvé par la QA sur le diff), alignée sur 10.1. **Clos sous réserve de `php -l`** (exception ci-dessus). **Seul le constat documentaire est clos** : le risque lui-même (faux T5, doublon) reste accepté par conception et suivi par T-22 (mesure avant la mise en ligne) et Q-A14 (valeur par défaut du délai) | `inc/mail.php`, en-tête lignes 77-85 (code concerné : lignes 124-127, calcul de `$delai`, `Timeout`, `Timelimit`) | `2ded278` | Aucun test sur WordPress (commentaires seulement) ; `php -l wordpress/wp-content/themes/stellbags/inc/mail.php` (un seul contrôle pour B-29, B-30 et B-31) ; relu par la QA (rapport `docs/qa/2026-12-28-correction-b31.md`, verdict Validé) | Back-end (fait) ; `php -l` : QA ou DevOps dès que PHP est disponible ; mesure : QA (T-22) ; valeur : direction (Q-A14) |

*Ouverts, non corrigés* (l'Architecte ne corrige pas le code) :

| N° | Gravité | Élément | Fichier | Qui corrige |
|---|---|---|---|---|
| R-2 | Mineur | Double appui pendant une panne d'envoi : la requête B voit le jeton posé par A et affiche T3 alors que A échoue (T5 non vu), aucun e-mail | `inc/formulaires.php` | Back-end, après arbitrage de l'Architecte sur la piste (état « en cours » dans le transient) |
| R-3 | Mineur | Délai de 3 s atteignable par une humaine sur l'inscription (remplissage automatique, surtout après un `echec` de nonce ou de signature qui remet un instant neuf) : T4 sans e-mail | `inc/formulaires.php` | Back-end, après arbitrage de l'Architecte (RG-24) ; non arbitré en v0.7 |
| B-4 | Mineur | Pot de miel `stellbags_site` possiblement rempli par la saisie automatique du navigateur : T3 sans e-mail. `À VÉRIFIER` sur Chrome Android | `inc/formulaires.php` | QA (vérification), puis Back-end si confirmé |
| B-13 | Mineur | Après un `echec`, le formulaire revient vide alors que T5 dit « Réessayez » ; les saisies sont pourtant mémorisées | `gabarits/formulaire-devis.php`, `gabarits/formulaire-inscription.php` | Front-end |
| B-15 | Mineur | F5 sur une confirmation plus d'une heure après : second e-mail (transient expiré). Cohérent avec « dans l'heure » ; signalé pour mémoire | `inc/formulaires.php` (`HOUR_IN_SECONDS`) | Back-end, si la direction le demande |
| B-16 | Mineur | Produit sans titre : message WhatsApp sans nom, avec deux espaces (7.2) | `inc/whatsapp.php`, `inc/meta-produit.php` | Back-end |
| B-19 | Mineur | Empreinte en `md5` **sans clé** : pseudonymisation faible (un numéro retrouvable par force brute à partir d'une copie de la base). Correction recommandée : `wp_hash()` au lieu de `md5()` dans `stellbags_empreinte_saisie()` | `inc/formulaires.php` | Back-end |
| B-24 | Cosmétique | Commentaire de `stellbags_empreinte_saisie()` faux : « une heure au plus » ; en base, jusqu'à la purge des transients expirés (environ 25 h) | `inc/formulaires.php` | Back-end |
| B-25 | Cosmétique | Commentaire du filet : cite en premier « délai d'exécution dépassé pendant l'envoi », cas qui ne se produit pratiquement pas sous Linux ; ses vrais déclencheurs sont la mémoire épuisée et une exception non attrapée (10.1). Fermé pour `inc/mail.php` par `fdc79c8` ; **reste ouvert** pour ce fichier | `inc/formulaires.php`, lignes 146-148 | Back-end |
| B-26 | Cosmétique | Commentaire « un e-mail parti ne peut jamais voir son jeton libéré » faux au sens strict : arrêt de PHP après acceptation du message et avant le retour de `wp_mail` → doublon au F5 (10.1). Fenêtre ramenée à environ 30 s par R-5. Reformuler | `inc/formulaires.php`, lignes 152-155 | Back-end |
| B-27 | Cosmétique | Désarmement global du filet avant le ménage normal de la photo et du jeton d'un `echec` : fenêtre sans réseau, négligeable. Amélioration facultative : après un envoi réussi, vider seulement `cle` et laisser le filet armé jusqu'à la remise à zéro | `inc/formulaires.php`, lignes 446 et 527 | Back-end (facultatif) |
| B-28 | Cosmétique | Annotation `phpcs` superflue sur un `catch` qui n'est pas vide (`unset( $e )`). Sans effet | `inc/formulaires.php`, ligne 204 | Back-end |
| B-32 | Cosmétique | Avec `ssl` (port 465), la négociation TLS se fait à la connexion, avant l'accueil : elle s'ajoute aux 45 s et n'est pas citée dans « ce que ce délai ne borne pas » (borne `À VÉRIFIER`). Document complété en 10.1 ; commentaire à aligner, **facultatif** : « la négociation TLS (après STARTTLS, ou à la connexion avec « ssl ») » et « environ 45 s, plus la négociation TLS » | `inc/mail.php`, en-tête lignes 32-34 et 42 | Back-end (facultatif) |

Autres constats de la QA, hors de la liste demandée et sans correction engagée : B-3 (logo de
l'accueil quand la devise est vide, Front-end), B-5 (en-tête anti-cache, 9.3), B-6 (exclusion
liée aux slugs), B-7 (logo en PNG, 9.1), B-8 (commentaire de `inc/requetes.php`), B-9 (double
appel de `stellbags_logo_complet()` dans `front-page.php`), B-17, B-20 à B-23 (doublons
théoriques ou cosmétiques), B-33 (ligne au compte-gouttes « non bornée » : vrai en pratique,
bornée en théorie à environ 512 × le délai ; précisé en 10.1 ; aucune correction exigée, écrire
« en pratique » si l'on retouche `inc/mail.php` lignes 55-57), B-34 (cosmétique, deux
précisions facultatives dans `inc/mail.php` : a) « passait avec 300 s » devrait dire « 300 s
(600 s pour la fin du message) », lignes 77-78, même approximation corrigée en 10.1 en v0.9 ;
b) ajouter « (T-22) » après « à contrôler au premier test réel » du « greet delay », ligne 75 ;
aucune correction exigée, à faire seulement si l'on retouche ces lignes, avec B-32 et B-33).
Ils sont détaillés dans les rapports QA.

### 12.6 Contradictions hors de ce document, à signaler

| Où | Contradiction | Qui tranche |
|---|---|---|
| `CLAUDE.md` section 1 | « 6 rubriques, **4 catégories** de produits », alors que la section 2 du même fichier dit trois termes et que [S-6.1 RG-01] fixe trois catégories. | Direction (fichier hors périmètre des agents) |
| Fiche de l'Agent Architecte (`.claude/agents/`) | Parle de « thème enfant » et d'une taxonomie « couleur » ; `CLAUDE.md` impose un thème autonome et a retiré la couleur. | Direction |
| `README.md` du thème | Annonce `logo-stellbags.png` à 60 Ko et `logo-marque.png` à 5 Ko ; fichiers réels : 67 471 et 11 149 octets (9.1) | Back-end |
| `docs/charte.md` section 1 | Cite une fonction `stellbags_nom_logo()` qui n'existe pas dans le code : l'en-tête écrit le nom du site en texte simple. | UX/UI |
| `inc/mail.php`, commentaires d'en-tête et de `stellbags_smtp()` | **Levée, commit `0f0aa79`** (rapport `docs/qa/2026-12-28-corrections-b29-b30.md`, 2.3 : aucune contradiction restante avec 10.1 et 10.2). Les commentaires donnaient des chiffres jugés faux par la QA (45 s au lieu de 60 s, 9 à 11 réponses et 195 à 225 s, effet de 0, fonctions d'arrêt) ; ils sont alignés, sans changement de comportement (B-29, B-30, 12.5). Reste une **omission** facultative, pas une contradiction : B-32 (12.5). B-31 est documenté (commit `2ded278`, rapport `docs/qa/2026-12-28-correction-b31.md`) | Back-end (fait) |
| `inc/formulaires.php`, commentaire du filet (lignes 146-155) | Cite le délai d'exécution dépassé comme premier déclencheur et affirme qu'un e-mail parti ne voit « jamais » son jeton libéré ; 10.1 décrit le comportement réel (B-25, B-26) | Back-end |
