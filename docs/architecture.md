# Architecture technique — Site vitrine STELLBAGS

> Document produit par l'**Agent Architecte**. Les noms techniques écrits ici sont
> **contraignants** pour les agents Front-end, Back-end, QA et DevOps. Un agent qui a
> besoin d'un autre nom le signale, il ne le change pas de son côté.

- **Version** : 0.3
- **Dernière mise à jour** : 18/12/2026 (décisions Q3 et Q4 reportées, thème autonome acté)
- **Statut** : rédigé
- **Sources** : `CLAUDE.md`, `docs/specifications.md` v0.3, `docs/Cahier des charges - Site vitrine STELLBAGS.pdf`
- **Dépend de** : `docs/charte.md` v0.2, dont le gabarit d'image est figé. Les cinq tailles
  de la section 9.2 en sont reprises telles quelles.

**Conventions de lecture**

| Marque | Signification |
|---|---|
| `À COMPLÉTER` | Information que l'Architecte ne peut pas décider seul. Regroupées en section 12. |
| `À VÉRIFIER` | Nom d'extension ou de fonction à confirmer avant d'écrire du code. |
| [S-x] | Renvoi à la section x de `docs/specifications.md`. |

---

## 1. Vue d'ensemble

### 1.1 Principe

**WordPress sur hébergement mutualisé**, thème enfant léger écrit à la main, sans
constructeur de pages. Décision validée, non rediscutée.

Le site est entièrement **servi en pages HTML mises en cache**. Le PHP ne s'exécute à chaque
visite que pour l'administration et pour l'envoi des deux formulaires. Aucune page publique
ne dépend de JavaScript pour afficher son contenu : le JavaScript n'ajoute que du confort
(agrandissement des photos, ouverture du menu).

### 1.2 Les trois couches

| Couche | Ce qu'elle contient | Agent responsable |
|---|---|---|
| Contenu | CPT, taxonomies, champs personnalisés, réglages du site | Back-end |
| Gabarits | Fichiers PHP du thème, HTML produit | Front-end, à partir des maquettes UX/UI |
| Exploitation | Hébergement, cache, https, sauvegardes, statistiques | DevOps |

### 1.3 Thème autonome — décision tranchée

`CLAUDE.md` impose un **thème enfant**. Un thème enfant suppose un thème parent.

**Décision de la direction de projet, 18/12/2026 : thème autonome, pas thème enfant.**
Un thème enfant d'un thème du dépôt
officiel nous rend dépendants des mises à jour du parent et charge sa feuille de style
entière, ce qui coûte directement sur le budget de 3 secondes en 3G. Nous écrivons un thème
**autonome** dans `wordpress/wp-content/themes/stellbags/`, au même emplacement que celui
prévu par `CLAUDE.md`.

Conséquence : les mises à jour de sécurité portent sur le cœur de WordPress et les
extensions, pas sur le thème, qui est notre code. C'est cohérent avec RG-45 (reprise du site
par un autre développeur) [S-6.6].

`CLAUDE.md` section 2 a été corrigé en conséquence le 18/12/2026 : il dit désormais « thème
autonome léger ». Il n'y a plus de contradiction entre les deux documents, et la question
Q-A1 est close.

### 1.4 Versions

| Élément | Version visée | Remarque |
|---|---|---|
| WordPress | 6.4 ou plus | Images `lazy` et `fetchpriority` gérées par le cœur |
| PHP | 8.1 ou plus | À confirmer avec l'hébergeur retenu (Q-A2) |
| MySQL ou MariaDB | version standard de l'hébergeur | Aucun besoin particulier |

---

## 2. Arborescence du thème

```
wordpress/wp-content/themes/stellbags/
├── style.css                     en-tête du thème + styles (fichier unique)
├── functions.php                 point d'entrée : charge les fichiers de /inc
├── screenshot.png
│
├── inc/                          code PHP, un fichier par sujet
│   ├── setup.php                 supports du thème, menus, tailles d'images
│   ├── affichage.php             fonctions d'aide des gabarits (prix, champs)
│   ├── assets.php                chargement des styles et scripts
│   ├── post-types.php            CPT produit, formation, session, realisation
│   ├── taxonomies.php            catégorie de produit, couleur
│   ├── meta-produit.php          champs d'un produit (boîtes d'édition)
│   ├── meta-formation.php        champs formation et session
│   ├── meta-realisation.php      champs d'une réalisation
│   ├── reglages.php              page de réglages du site (coordonnées, réseaux)
│   ├── roles.php                 rôle « gérante »
│   ├── requetes.php              pre_get_posts : tri, pagination, filtres
│   ├── whatsapp.php              fabrication des liens wa.me
│   ├── formulaires.php           devis et inscription : validation et envoi
│   ├── mail.php                  réglage SMTP, gabarits des e-mails
│   ├── seo.php                   titre, description, balises de partage
│   └── images.php                tailles déclarées, image de remplacement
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
│   ├── menu.js                   ouverture du menu sur téléphone
│   └── lightbox.js               agrandissement des photos
│
├── img/
│   └── produit-sans-photo.webp   visuel neutre (US-30)
│
└── (gabarits de page, à la racine — voir section 5)
```

**Règle** : `functions.php` ne contient que des `require_once`. Aucune logique n'y est
écrite. Chaque fichier de `inc/` est autonome et porte un commentaire d'en-tête de trois
lignes disant ce qu'il fait.

---

## 3. Types de contenu et taxonomies

### 3.1 Tableau de synthèse

| Type | Nom technique | Public | Archive | Pourquoi |
|---|---|---|---|---|
| Produit | `produit` | oui | `/creations/` | Le catalogue [S-3.2] |
| Niveau de formation | `formation` | non | — | Initiation et perfectionnement [S-5.3] |
| Session de formation | `session` | non | — | Une date de début par session |
| Réalisation | `realisation` | non | — | Galerie de créations portées [S-4.7] |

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
| `supports` | `[ 'title', 'editor', 'thumbnail' ]` | Titre = nom du produit ; éditeur = description ; image mise en avant = photo principale |
| `show_in_rest` | `true` | Édition moderne, et administration utilisable sur téléphone |
| `capability_type` | `'produit'` | Permet de donner les droits à la gérante sans en faire une administratrice |
| `map_meta_cap` | `true` | Obligatoire avec un `capability_type` personnalisé |
| `labels` | tous en français | US-100 : écrans en français |

### 3.3 Taxonomies

| Taxonomie | Nom technique | Hiérarchique | Rewrite | Termes |
|---|---|---|---|---|
| Catégorie de produit | `categorie-produit` | `true` | `[ 'slug' => 'creations', 'with_front' => false ]` | Quatre, fixés [S-6.6 RG-01] |
| Couleur | `couleur` | `false` | `[ 'slug' => 'couleur', 'with_front' => false ]` | Gérés par la gérante (Q6) |

**Termes de `categorie-produit`**, créés une fois au premier chargement du thème et non
modifiables par la gérante :

| Nom affiché | Slug | Source |
|---|---|---|
| Sacs | `sacs` | [S-3.2] |
| Cérémonie | `ceremonie` | [S-3.2] |
| Porte-clés | `porte-cles` | [S-3.2] |
| Accessoires | `accessoires` | [S-3.2] |

**Interdits de slug** : un terme de `categorie-produit` ne peut jamais avoir le slug
`produit`, sinon son adresse entrerait en conflit avec celle des fiches produit. Le Back-end
refuse ce slug avec un message explicite.

**Catégorie unique par produit** : la taxonomie est hiérarchique, donc WordPress affiche des
cases à cocher. Le Back-end remplace l'affichage par une **liste déroulante** et ne conserve
que le premier terme à l'enregistrement. Décision prise le 18/12/2026 sur Q4 [S-9.1].

**Un produit par coloris** : un même modèle décliné en plusieurs couleurs donne autant de
produits que de couleurs, chacun avec sa couleur, ses photos, son prix et sa mention
« épuisé ». L'autre solution, un produit portant plusieurs couleurs, rendrait le filtre
menteur : une visiteuse qui filtre « ivoire » verrait la photo du modèle doré, et écrirait
sur WhatsApp pour demander la bonne photo, soit exactement l'aller-retour que le site doit
supprimer. Pour que la saisie reste tenable, la liste des produits porte une action
**Dupliquer** : la copie reprend la catégorie, les champs et les photos, laisse la référence
vide et part en brouillon. La gérante ne change que la couleur, la référence et les photos.

**Volume attendu** : 40 à 60 produits (décision du 18/12/2026 sur Q3), soit 4 à 5 pages de
12. La pagination ne change pas.

---

## 4. Champs personnalisés

### 4.1 Comment les champs sont faits

**Décision : champs écrits à la main**, en boîtes d'édition natives de WordPress
(`add_meta_box`), et déclarés avec `register_post_meta` pour être disponibles partout.

Pourquoi pas une extension de champs (type ACF) : elle ajoute une dépendance pour une
douzaine de champs simples, et RG-45 demande qu'un autre développeur puisse reprendre le
site. Les écrans natifs de WordPress sont déjà utilisables sur un téléphone de 360 px, ce
qui est l'exigence réelle (US-100).

Alternative si le Back-end juge le coût trop élevé : Advanced Custom Fields, version
gratuite, avec les champs **déclarés en PHP dans le thème** et non en base, pour rester
versionnés. À arbitrer avant de coder (Q-A3).

### 4.2 Champs d'un produit

Tous préfixés `stb_`. « Obligatoire » reprend [S-5.1] : **Oui** bloque la publication,
**Attendu** affiche un avertissement, **Non** est facultatif.

| Nom technique | Type | Obligatoire | Défaut | Où il s'affiche |
|---|---|---|---|---|
| *titre du contenu* | texte | Oui | — | Fiche, carte, message WhatsApp, balise de partage |
| `stb_reference` | texte, unique | Oui | vide | Fiche, message WhatsApp |
| *image mise en avant* | média | Oui à la publication | — | Carte, fiche, balise de partage |
| `stb_galerie` | liste d'ID de médias | Non | vide | Fiche : photos 2 à 6 |
| `stb_mode_prix` | choix : `fixe`, `a_partir_de` | Oui | `fixe` | Carte, fiche |
| `stb_montant` | entier, > 0 | Oui | vide | Carte, fiche |
| *contenu de l'éditeur* | texte long | Attendu | — | Fiche : description |
| `stb_dimensions` | texte | Attendu | vide | Fiche |
| `stb_delai` | texte | Attendu | vide | Fiche |
| `stb_personnalisable` | `0` ou `1` | Attendu | `0` | Fiche |
| `stb_epuise` | `0` ou `1` | Attendu | `0` | Carte, fiche |
| `stb_masque` | `0` ou `1` | Attendu | `0` | Nulle part : retire le produit du site |
| *date de publication* | date | automatique | maintenant | Tri du catalogue et des nouveautés |

**Unicité de `stb_reference`** : contrôlée à l'enregistrement par une requête sur la méta.
En cas de doublon, l'enregistrement est refusé et le message nomme le produit qui porte déjà
cette référence [S-5.1].

**`stb_masque` et la publication** : le produit reste au statut « publié » dans
l'administration. C'est l'affichage public qui l'exclut, par `pre_get_posts` et par un
contrôle sur la fiche elle-même, qui renvoie une 404 [S-4.11 US-101]. Deux réglages
distincts et réversibles, comme demandé.

### 4.3 Champs d'un niveau de formation (`formation`)

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *titre* | texte | Oui | Page Formation : « Initiation », « Perfectionnement » |
| *contenu* | texte long | Oui | Programme |
| `stb_duree` | texte | Oui | Page Formation |
| `stb_tarif` | entier FCFA | Oui | Page Formation |
| `stb_materiel` | texte long | Attendu | Page Formation |

### 4.4 Champs d'une session (`session`)

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *titre* | texte | Oui | Usage interne |
| `stb_date_debut` | date, format `AAAA-MM-JJ` | Oui | Page Formation, choix du formulaire |
| `stb_formation_id` | ID d'un `formation` | Oui | Rattachement au niveau |

Le format `AAAA-MM-JJ` est imposé parce qu'il se trie comme du texte : la requête des
sessions à venir et leur tri ne demandent aucune conversion [S-4.6 US-50].

### 4.5 Champs d'une réalisation (`realisation`)

| Nom technique | Type | Obligatoire | Où |
|---|---|---|---|
| *image mise en avant* | média | Oui | Galerie |
| `stb_accord` | `0` ou `1` | Oui, doit valoir `1` | Jamais affiché |
| `stb_legende` | texte | Non | Sous la photo |

Tant que `stb_accord` ne vaut pas `1`, la publication est refusée [S-6.4 RG-25].

### 4.6 Réglages du site

Une page d'administration unique, `Réglages → STELLBAGS`, qui répond à US-104 : chaque
information se modifie à un seul endroit.

| Option | Contenu | Valeur de départ |
|---|---|---|
| `stb_whatsapp` | Numéro au format international, sans espace | `237681701156` |
| `stb_telephone` | Numéro d'appel | À COMPLÉTER (Q-A4) |
| `stb_email` | Adresse de réception des formulaires | `jiofackstella@gmail.com` |
| `stb_facebook`, `stb_instagram`, `stb_tiktok` | Adresses des comptes | vide (Q26) |
| `stb_horaires` | Texte libre | À COMPLÉTER (Q24) |
| `stb_quartier` | Texte libre | À COMPLÉTER (Q24) |
| `stb_carte_url` | Lien Google Maps | À COMPLÉTER (Q24) |

Un lien de réseau social vide n'affiche aucune icône : aucun lien mort ni factice
[S-4.1 US-03].

---

## 5. Table des routes

| Adresse | Gabarit | Contenu | User story |
|---|---|---|---|
| `/` | `front-page.php` | Accueil | US-10 à US-13 |
| `/creations/` | `archive-produit.php` | Catalogue complet, 12 par page | US-20 à US-22 |
| `/creations/sacs/` | `taxonomy-categorie-produit.php` | Catégorie Sacs | US-11 |
| `/creations/ceremonie/` | `taxonomy-categorie-produit.php` | Catégorie Cérémonie, avec son texte propre | US-11, Q11 |
| `/creations/porte-cles/` | `taxonomy-categorie-produit.php` | Catégorie Porte-clés | US-11 |
| `/creations/accessoires/` | `taxonomy-categorie-produit.php` | Catégorie Accessoires | US-11 |
| `/creations/?couleur=ivoire` | `archive-produit.php` | Filtre couleur seul | US-21 |
| `/creations/sacs/?couleur=ivoire` | `taxonomy-categorie-produit.php` | Les deux filtres combinés | US-21 |
| `/creations/produit/<nom>/` | `single-produit.php` | Fiche produit | US-30 à US-35 |
| `/sur-mesure/` | `page-sur-mesure.php` | Étapes, gros, formulaire de devis | US-40 à US-42 |
| `/formation/` | `page-formation.php` | Niveaux, dates, inscription | US-50, US-51 |
| `/realisations/` | `page-realisations.php` | Galerie | US-60 |
| `/atelier/` | `page.php` | Histoire et engagements | US-70 |
| `/contact/` | `page-contact.php` | Coordonnées, carte, livraison | US-80 à US-82 |
| `/mentions-legales/` | `page.php` | Page légale | US-90 |
| `/donnees-personnelles/` | `page.php` | Page légale | US-90 |
| toute autre adresse | `404.php` | Page introuvable, code 404 | US-04 |
| `/wp-sitemap.xml` | cœur de WordPress | Plan de site pour Google | US-110 |

**Pourquoi le filtre couleur passe par `?couleur=` et non par une adresse imbriquée** : la
spécification demande qu'une vue filtrée ait sa propre adresse et reste utilisable sans
JavaScript [S-4.3 US-21]. Un formulaire HTML en méthode `GET` donne les deux gratuitement,
et sans créer des milliers d'adresses que Google indexerait à tort. Ces adresses filtrées
portent une balise `canonical` vers la page non filtrée et ne sont pas dans le plan de site.

**Produit masqué** : `/creations/produit/<nom>/` renvoie une vraie 404, pas une page vide.

**Choix d'une seule couleur à la fois** [S-4.3 US-21] : le paramètre `couleur` n'accepte
qu'une valeur. Une valeur inconnue est ignorée et la page affiche le catalogue complet.

---

## 6. Contrat d'affichage par gabarit

Ce que chaque gabarit reçoit, et sous quel nom. Le Front-end n'invente aucune autre variable.

### 6.1 Fonctions d'aide communes (`inc/`)

| Fonction | Ce qu'elle rend | Fichier |
|---|---|---|
| `stellbags_lien_whatsapp( $post_id = 0 )` | Adresse `wa.me` complète, déjà échappée | `whatsapp.php` |
| `stellbags_prix( $post_id )` | Prix formaté selon RG-04 et RG-05 | `affichage.php` |
| `stellbags_photo_principale( $post_id, $taille )` | Balise `<img>`, ou le visuel neutre si aucune photo | `images.php` |
| `stellbags_galerie( $post_id )` | Tableau d'ID de médias, photo principale en premier | `images.php` |
| `stellbags_est_visible( $post_id )` | `false` si `stb_masque` vaut `1` | `requetes.php` |
| `stellbags_reglage( $cle )` | Valeur d'un réglage du site, ou chaîne vide | `reglages.php` |
| `stellbags_icone_whatsapp( $taille )` | L'icône WhatsApp en SVG, sans fichier à télécharger | `affichage.php` |
| `stellbags_terme_courant( $taxonomie )` | Le terme de la page en cours, ou null | `affichage.php` |

Il n'y a pas de fragment `bloc-whatsapp.php` : le bouton tient en trois lignes dans chaque
gabarit, et l'icône est rendue par `stellbags_icone_whatsapp()`. Un fragment de plus aurait
coûté un fichier sans rien simplifier.

Toutes les sorties sont échappées **dans le gabarit**, jamais dans la fonction, sauf
`stellbags_lien_whatsapp` qui rend une adresse déjà passée par `esc_url`.

### 6.2 `front-page.php`

| Bloc | Données | Requête |
|---|---|---|
| Ouverture | Grande photo et phrase d'accroche | Réglages du site + média |
| 4 gammes | Les 4 termes de `categorie-produit`, dans l'ordre du tableau 3.3 | `get_terms`, ordre fixé en dur |
| Nouveautés | 4 produits visibles au maximum, du plus récent au plus ancien | `WP_Query`, `posts_per_page = 4` |
| Encart formation | Texte fixe + lien | Page Formation |
| Avis | **absent** : niveau 2, Q10 | — |
| Contact | Bouton WhatsApp général (RG-14) | `stellbags_lien_whatsapp()` sans argument |

Si aucun produit visible n'existe, le bloc Nouveautés disparaît entièrement, titre compris
[S-4.2 US-12].

### 6.3 `archive-produit.php` et `taxonomy-categorie-produit.php`

Les deux gabarits partagent `gabarits/bloc-filtres.php` et `gabarits/carte-produit.php`.

| Donnée | Nom | Remarque |
|---|---|---|
| Produits de la page | boucle WordPress standard | 12 par page, réglés dans `requetes.php` |
| Nombre de résultats | `$wp_query->found_posts` | Affiché au-dessus de la grille |
| Catégories du filtre | `get_terms( 'categorie-produit' )` | Les 4, toujours |
| Couleurs du filtre | `get_terms( 'couleur', [ 'hide_empty' => true ] )` | Seules celles portées par un produit visible |
| Filtre actif | `get_query_var( 'couleur' )` et le terme courant | Affiché, retirable en une touche |
| Texte de la catégorie Cérémonie | description du terme | Affiché au-dessus de la grille (Q11) |

Zéro résultat : le gabarit affiche le texte **T2**, un lien vers tout le catalogue et un lien
vers Sur mesure. Jamais de grille vide [S-4.3 US-22].

### 6.4 `single-produit.php`

Ordre des blocs imposé par [S-4.4]. Le bouton WhatsApp est placé **avant** la description,
pour tenir le critère « visible avec au plus un écran de défilement à 360 × 640 px ».

| Bloc | Donnée |
|---|---|
| Photos | `stellbags_galerie()`, agrandissement par `lightbox.js` |
| Nom et référence | titre, `stb_reference` |
| Prix | `stellbags_prix()` |
| Disponibilité | `stb_epuise`, `stb_personnalisable` |
| Délai | `stb_delai` |
| Bouton | `stellbags_lien_whatsapp( get_the_ID() )`, texte « Commander sur WhatsApp » |
| Couleurs et dimensions | termes `couleur`, `stb_dimensions` |
| Description | contenu de l'éditeur, filtré par `wp_kses_post` |
| Lien livraison | `/contact/#livraison` |
| Produits similaires | `gabarits/bloc-produits-similaires.php` |

**Champ vide** : le gabarit teste chaque champ avant d'écrire son libellé. Un champ vide ne
laisse ni libellé seul, ni espace vide [S-4.4 US-31].

**Produits similaires** : 4 produits visibles au maximum de la même catégorie, en excluant le
produit courant (`post__not_in`). Aucun résultat : le bloc entier disparaît.

### 6.5 `page-formation.php`

| Donnée | Requête |
|---|---|
| Niveaux publiés | tous les `formation` |
| Sessions à venir | `session` dont `stb_date_debut` ≥ aujourd'hui, triées par date croissante |

Le filtre sur la date se fait dans la requête, pas à l'affichage : une session passée
disparaît toute seule, sans intervention de la gérante [S-4.6 US-50]. Aucune session à venir :
texte **T6** et bouton WhatsApp.

### 6.6 `404.php`

Code de réponse 404, charte du site, français, lien catalogue, lien accueil, bouton
WhatsApp, texte **T1** [S-4.1 US-04].

---

## 7. Lien WhatsApp pré-rempli

### 7.1 Gabarit

```
https://wa.me/237681701156?text=<message encodé>
```

Le numéro vient du réglage `stb_whatsapp` et non d'une valeur écrite en dur : il se corrige à
un seul endroit (US-104). Valeur de départ `237681701156` [S-6.2 RG-10].

### 7.2 Les trois messages

| Cas | Message | Règle |
|---|---|---|
| Produit des catégories **Sacs** ou **Cérémonie** | `Bonjour STELLBAGS, je suis intéressée par le sac {nom} (réf. {reference}) vu sur le site.` | RG-11, texte exact de la cliente |
| Produit des catégories **Porte-clés** ou **Accessoires** | `Bonjour STELLBAGS, je suis intéressée par la création {nom} (réf. {reference}) vue sur le site.` | RG-12, provisoire, Q5 |
| Bouton flottant, toutes pages | `Bonjour STELLBAGS, je vous écris depuis le site.` | RG-14, provisoire |

Référence vide : la parenthèse entière disparaît, espace compris. Le message ne contient
jamais « réf. » tout seul [S-6.2 RG-13].

### 7.3 Encodage

Le message est encodé avec `rawurlencode()`, pas `urlencode()`. La différence compte : une
espace doit devenir `%20` et non `+`, sinon WhatsApp affiche des `+` dans le texte. Les
accents, l'apostrophe et l'esperluette sont couverts par `rawurlencode` et doivent arriver
identiques à ceux de la fiche [S-4.4 US-32].

Le nom du produit passe par `wp_specialchars_decode( get_the_title(), ENT_QUOTES )` **avant**
l'encodage : sans cela, une apostrophe arriverait sous la forme `&#039;` dans la conversation.
Le résultat complet passe ensuite par `esc_url()`.

**Cas à tester** : le produit DEMO-12 porte accents, apostrophe et `&` dans son nom
[S-7.4]. C'est lui qui valide cette section.

### 7.4 Ce que le site ne fait pas

Le site n'envoie jamais le message : il ouvre WhatsApp avec le texte déjà écrit, et c'est la
visiteuse qui appuie sur envoyer [S-6.2 RG-15]. Aucune API WhatsApp Business, aucun robot.

---

## 8. Extensions

Chaque extension est une dette. La règle : si le thème peut le faire en moins de cent lignes,
le thème le fait.

### 8.1 Retenues

| Extension | À quoi elle sert | Justification | Alternative en code |
|---|---|---|---|
| **WP Super Cache** | Cache de pages | Publiée par Automattic, gratuite, réglages simples. Sans cache, le budget de 3 s en 3G sur mutualisé n'est pas tenable. | Aucune raisonnable |
| **UpdraftPlus** | Sauvegardes automatiques | Sauvegarde fichiers + base vers un stockage externe, restauration en un clic. Exigence du CDC reprise par RG-42. | Script `cron` chez l'hébergeur, mais non restaurable par la cliente |

### 8.2 À trancher avant de coder

| Besoin | Piste | Pourquoi c'est en suspens |
|---|---|---|
| Conversion des photos en WebP | `À VÉRIFIER` : une extension de conversion à l'envoi | Le cœur de WordPress accepte le WebP mais **ne convertit pas** un JPEG envoyé depuis un téléphone. Or Stella envoie des JPEG (US-100 : elle ne convertit rien elle-même). Il faut donc soit une extension, soit une conversion en PHP via la bibliothèque d'images du serveur, qui dépend de l'hébergeur. Voir Q-A5. |
| Référencement : titre et description par page | Extension connue (Yoast SEO, Rank Math) ou code du thème | Pour 10 pages, une boîte d'édition « titre » et « description » dans le thème suffit et pèse zéro sur le front. Une extension apporte en plus l'aperçu de partage et le plan de site, déjà couverts ailleurs. Recommandation : **code du thème**. Voir Q-A6. |
| Statistiques sans traceur | `À VÉRIFIER` : solution à choisir | Q15 demande d'éviter un bandeau de consentement. Il faut une mesure qui ne dépose pas de cookie de suivi. Le choix dépend de ce que l'hébergeur accepte. Voir Q-A7. |
| Envoi fiable des e-mails | Réglage SMTP dans le thème, ou extension SMTP | Sur mutualisé, `wp_mail` part souvent en indésirable. Un réglage SMTP via le point d'accroche `phpmailer_init` tient en vingt lignes et évite une extension. Les identifiants restent **hors du dépôt** (`CLAUDE.md` règle 7). Voir Q-A8. |

### 8.3 Écartées

| Extension | Pourquoi |
|---|---|
| Constructeur de pages (Elementor, Divi, WPBakery) | Interdit par `CLAUDE.md`. Coût en poids de page rédhibitoire en 3G. |
| WooCommerce | Pas de boutique [S-8.1]. RG-44 demande seulement que la boutique reste possible plus tard : avec un CPT `produit` et des adresses stables, elle le reste. |
| Extension de formulaires (Contact Form 7 et équivalents) | Deux formulaires seulement, aux champs fixes. Le thème les écrit, sans JavaScript imposé. |
| Extension de galerie | `lightbox.js`, écrit à la main, pèse quelques centaines d'octets. |
| Extension de traduction | Version anglaise en niveau 2, non développée (Q19). |

**Aucune extension payante, aucune extension du développeur** : RG-45. Toute extension
proposée plus tard doit être vérifiée avant d'être écrite dans ce document.

---

## 9. Performance

### 9.1 Budget

Accueil et fiche produit affichés en **moins de 3 secondes en 3G**, selon le protocole RG-30
[S-6.5] : première visite sans cache, écran mobile, 1,6 Mbit/s, 150 ms de latence, médiane de
3 mesures.

Répartition visée pour la fiche produit, le gabarit le plus lourd :

| Poste | Budget | Comment on le tient |
|---|---|---|
| HTML | 30 Ko | Page servie depuis le cache |
| CSS | 25 Ko **transférés**, un seul fichier | `style.css` unique, aucun framework. Le budget porte sur ce qui circule, donc sur le fichier compressé par le serveur. Mesure du 19/12/2026 : **25,3 Ko bruts, 6,8 Ko compressés** |
| JavaScript | 10 Ko, non bloquant | `menu.js` et `lightbox.js`, en `defer` |
| Polices | 2 graisses au maximum | `CLAUDE.md` section 4, et Q13 |
| Photo principale | 80 Ko | WebP, `fetchpriority="high"` |
| Photos suivantes | hors budget | `loading="lazy"` |

### 9.2 Images

Tailles déclarées avec `add_image_size`. Valeurs **figées** par `docs/charte.md` v0.2
section 3.2, après décision du gabarit d'image. Elles ne changent plus : la séance photo de
Stella est cadrée dessus.

| Nom technique | Usage | Dimensions | Recadrage | Poids visé |
|---|---|---|---|---|
| `stb-carte` | Carte du catalogue et de l'accueil | 640 × 800 | oui, 4:5 | 40 Ko |
| `stb-fiche` | Photo principale de la fiche | 1000 × 1250 | oui, 4:5 | 80 Ko |
| `stb-miniature` | Miniatures sous la photo | 160 × 200 | oui, 4:5 | 8 Ko |
| `stb-galerie` | Galerie Réalisations | 800 × 1000 | oui, 4:5 | 60 Ko |
| `stb-partage` | Aperçu WhatsApp et Facebook | 1200 × 630 | oui, bannière | 100 Ko |

Toutes les photos de produit sont en **4:5**, sauf l'aperçu de partage, qui est le format
attendu par WhatsApp et Facebook [S-4.4 US-35]. C'est pour lui que la charte impose 8 % de
marge au cadrage : sans marge, le produit serait coupé dans l'aperçu.

La photo d'ouverture de l'accueil ne passe pas par `add_image_size` : elle est servie à
1200 px de large au maximum, selon `docs/charte.md` section 3.3.

Les tailles du cœur de WordPress inutiles (`medium_large`, `1536x1536`, `2048x2048`) sont
désactivées : elles multiplient les fichiers sur un hébergement mutualisé sans servir.

### 9.3 Le reste

- Une seule feuille de style, chargée dans l'en-tête. Pas de CSS par composant.
- jQuery **non chargé** côté public. À vérifier à chaque ajout d'extension.
- Aucun carrousel, aucune vidéo en accueil [S-6.5 RG-31].
- La carte Google Maps ne se charge **que sur action de la visiteuse** : un aperçu statique
  cliquable, remplacé par la carte au clic. Cela sert deux choses à la fois, le poids de la
  page Contact et la question des traceurs (Q15).
- Cache vidé automatiquement à l'enregistrement d'un produit, pour tenir le critère des
  5 minutes de US-100 et US-102.

---

## 10. Sécurité

| Point | Règle | Où |
|---|---|---|
| Sorties | `esc_html`, `esc_url`, `esc_attr`, `wp_kses_post` sur **toute** valeur affichée | Tous les gabarits |
| Entrées | `sanitize_text_field`, `absint`, `sanitize_email`, contrôle de liste pour les choix | `formulaires.php`, `meta-*.php` |
| Formulaires | `wp_nonce_field` à l'affichage, `wp_verify_nonce` au traitement | `formulaires.php` |
| Anti-robot | Champ caché (pot de miel) + délai minimal entre affichage et envoi. **Ni énigme ni case à cocher** : RG-24 interdit tout effort demandé à la visiteuse | `formulaires.php` |
| Double envoi | Jeton à usage unique dans le formulaire : un deuxième envoi du même jeton est ignoré [S-4.5 US-42] | `formulaires.php` |
| Photo d'inspiration | Type réel vérifié par `wp_check_filetype_and_ext`, 8 Mo maximum, JPEG/PNG/WebP seulement | `formulaires.php` |
| Conservation | La photo est jointe à l'e-mail puis **supprimée du serveur**. Aucune demande n'est conservée sur le site (Q9) | `formulaires.php` |
| Droits | Rôle `gerante` : peut tout faire sur `produit`, `formation`, `session`, `realisation` et les réglages. Ne peut ni installer d'extension, ni modifier de fichier, ni créer d'utilisateur | `roles.php` |
| Administration | `DISALLOW_FILE_EDIT` à `true` dans `wp-config.php` | DevOps |
| Transport | https sur tout le site, redirection depuis http [S-4.13 US-120] | DevOps |
| Secrets | Aucun identifiant dans le dépôt. SMTP et clés via `wp-config.php`, documenté dans `docs/` | `CLAUDE.md` règle 7 |

**Échec d'envoi** : si `wp_mail` rend `false`, le site affiche le texte **T5** avec un lien
WhatsApp et **n'affiche pas** la confirmation [S-4.5 US-42]. L'échec est journalisé côté
serveur, sans les données de la visiteuse.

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
balise d'indexation.

### 11.2 Ce qui est versionné

Seulement `wordpress/wp-content/themes/stellbags/`. Ni le cœur de WordPress, ni les
extensions, ni `wp-config.php`, ni `wp-content/uploads/`.

### 11.3 Sauvegardes

| Quoi | Fréquence | Où | Qui vérifie |
|---|---|---|---|
| Fichiers + base | Hebdomadaire au minimum [S-6.6 RG-42] | Stockage externe à l'hébergement | DevOps |
| Avant chaque mise en ligne | À la demande | Idem | DevOps |

Une restauration de test est faite au moins une fois avant la livraison : une sauvegarde
jamais restaurée ne vaut rien [S-4.13 US-120].

### 11.4 Mise en ligne

1. Sauvegarde complète.
2. Envoi du thème par FTP ou `git pull` selon ce que permet l'hébergeur (Q-A2).
3. Vidage du cache.
4. Recherche de `DEMO` et de `À COMPLÉTER` sur tout le site : zéro résultat exigé
   [S-6.6 RG-40].
5. Contrôle des six rubriques, d'une fiche produit et des deux formulaires sur un vrai
   téléphone.

**ACTION HUMAINE REQUISE** : achat du domaine et de l'hébergement au nom de Stella, création
de l'adresse e-mail professionnelle, accès à la fiche Google Business Profile [S-8.3].

---

## 12. À COMPLÉTER : points à trancher

### 12.1 Questions pour la direction de projet

**Q-A1 — close le 18/12/2026** : thème autonome retenu, `CLAUDE.md` corrigé (section 1.3).

| N° | Question | En attendant |
|---|---|---|
| Q-A3 | Champs personnalisés écrits à la main, ou ACF avec déclaration en PHP ? Décision à prendre avant que le Back-end commence. | À la main |
| Q-A6 | Référencement par le code du thème, ou par une extension connue ? | Code du thème |

### 12.2 Questions qui dépendent de l'hébergeur

| N° | Question |
|---|---|
| Q-A2 | Hébergeur retenu, version de PHP, accès `git` ou FTP seul, tâches planifiées disponibles, limite de taille d'envoi de fichier. Dépend de Q25 [S-9.3]. |
| Q-A5 | Conversion des JPEG du téléphone en WebP : extension, ou bibliothèque d'images du serveur ? Dépend de ce que l'hébergeur a installé. |
| Q-A7 | Outil de statistiques sans traceur compatible avec l'hébergement, pour éviter le bandeau de consentement (Q15). |
| Q-A8 | Identifiants SMTP pour l'envoi des formulaires. Dépend de l'adresse e-mail retenue (Q25). |

### 12.3 Questions qui dépendent de la cliente

| N° | Question | Renvoi |
|---|---|---|
| Q-A4 | Numéro d'appel à afficher sur la page Contact, s'il diffère du WhatsApp. | Q24 |
| — | Les adresses des pages, qui ne doivent plus bouger après la mise en ligne. | **Q1, à trancher en priorité** |
| — | Nombre réel de produits : 40 à 60 photos, ou 40 à 60 produits ? Change la pagination et la charge de saisie. | **Q3** |
| — | Un produit peut-il appartenir à plusieurs catégories ? | **Q4** |
| — | Liste des couleurs du filtre. | Q6 |

### 12.4 Dépendance au document de charte — levée

`docs/charte.md` v0.2 a figé le gabarit d'image le 18/12/2026. Les cinq tailles de la
section 9.2 sont renseignées, et le Front-end n'est plus bloqué.
