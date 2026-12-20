# Thème STELLBAGS

Thème WordPress **autonome** du site vitrine STELLBAGS. Écrit à la main, sans
constructeur de pages, sans framework CSS et sans extension de champs.

- Version 0.3.0 — 19/12/2026 (emblème de la cliente dans l'en-tête)
- Référence : `docs/architecture.md` v0.3, `docs/charte.md` v0.2, `docs/specifications.md` v0.4
- Structure HTML et classes : reprises de `maquettes/`, qui fait foi pour le visuel.

## Installer

1. Copier le dossier `stellbags/` dans `wp-content/themes/`.
2. L'activer dans Apparence → Thèmes.

À l'activation, le thème crée tout seul : les huit pages du site, les quatre
catégories, le rôle « Gérante », et il régénère les adresses.

3. Régler le site dans **Réglages → STELLBAGS** : numéro WhatsApp, e-mail de
   réception, réseaux, horaires, quartier.
4. Mettre une image mise en avant sur la page **Accueil** : c'est la grande photo
   d'ouverture.

## Ce que le thème fait

| Besoin | Où c'est fait |
|---|---|
| Catalogue, catégories, fiche produit | `archive-produit.php`, `taxonomy-categorie-produit.php`, `single-produit.php` |
| Filtre par catégorie, sans JavaScript | `gabarits/bloc-filtres.php`, `inc/requetes.php` |
| Lien WhatsApp pré-rempli | `inc/whatsapp.php` |
| Formulaires de devis et d'inscription | `inc/formulaires.php`, `gabarits/formulaire-*.php` |
| Référencement et aperçu de partage | `inc/seo.php` |
| Rôle gérante | `inc/roles.php` |
| Dupliquer un produit pour un nouveau coloris | `inc/meta-produit.php` |

## Points de vigilance

- **Aucun secret dans ce dossier.** Les identifiants SMTP se déclarent dans
  `wp-config.php`, sous les noms documentés en tête de `inc/mail.php`.
- **Les styles sont intégrés.** `style.css` reprend les sections 1 à 19 de
  `maquettes/style.css`, auxquelles s'ajoute une section 20 propre à WordPress
  (pagination, contenu saisi dans l'éditeur, barre d'administration). Une
  correction d'apparence se fait **d'abord dans les maquettes**, puis se reporte
  ici : les maquettes restent la référence visuelle.
- **Poids mesuré de la feuille** : 25,3 Ko brutes, **6,8 Ko une fois compressée
  par le serveur**. Le budget de 25 Ko porte sur ce qui circule, donc sur le
  compressé (architecture 9.1). La marge est mince : avant d'ajouter des
  styles, regarder d'abord ce qui peut être retiré. Les commentaires ont déjà été
  resserrés une fois pour cela.
- **Le menu compte sept entrées** : « Accueil » en premier, puis les six
  rubriques. Le menu de secours est dans `inc/affichage.php` ; un menu créé dans
  l'administration le remplace, et il faudra y placer Accueil à la main.
- **Les logos.** `img/logo-marque.png` (96 px, 5 Ko) est l'emblème de la
  cliente : il occupe la barre du haut, à gauche du nom, et sert d'icône
  d'onglet. `img/logo-stellbags.png` (480 px, 60 Ko) est le même emblème en
  grand, pour l'accueil. `img/logo-stellbags.svg` reste comme filet : si un des
  PNG disparaît, le thème retombe dessus et rien ne casse. Une icône choisie
  dans WordPress (Réglages du site) passe avant tout le reste. Dans la barre, le
  mot STELLBAGS est du **texte**, pas une image : il reste lisible même sans les
  fichiers.
- **Menu de grand écran : ne pas toucher sans tester.** Au-dessus de 900 px, les
  liens doivent sortir du `<details>` replié. Les navigateurs masquent ce contenu
  de deux façons, et la feuille défait les deux (`display: contents` et
  `content-visibility` sur `::details-content`). Le bouton ☰ n'est caché que si
  le navigateur connaît `::details-content` : ailleurs il reste visible et ouvre
  le menu. Toute modification de ce bloc se vérifie sur Firefox **et** Chrome.
- **L'en-tête est collé en haut** (`position: sticky`), sans JavaScript. Trois
  conséquences à connaître : les ancres portent un `scroll-margin-top` égal à la
  hauteur de l'en-tête, sinon le titre visé passerait dessous ; le menu replié
  défile tout seul s'il dépasse l'écran ; et connectée, la gérante voit l'en-tête
  se coller sous la barre de WordPress à partir de 783 px de large. La hauteur est
  dans la variable `--stb-entete-h` : si la barre change de hauteur, c'est le seul
  endroit à corriger.
- **Deux fichiers de police** sont à déposer dans `fonts/` : voir
  `fonts/README.md`. Sans eux le site fonctionne, avec la police du téléphone.
- **Trois catégories** depuis le 20/12/2026 : Sacs, Porte-clés, Accessoires.
  « Cérémonie » a été retirée à la demande de Dakris, les sacs de mariée sont
  dans « Sacs ». La **taxonomie « couleur » a été retirée** en même temps, avec
  son filtre : le catalogue ne se filtre plus que par catégorie.
- **Un produit par coloris** reste possible, mais n'est plus obligatoire depuis
  que le filtre couleur a disparu. Le bouton « Dupliquer » de la liste des
  produits évite de tout ressaisir : il copie la catégorie, les champs et les
  photos, laisse la référence vide et part en brouillon.
- **Un produit masqué** disparaît du catalogue, de l'accueil, des créations
  similaires et du plan de site, et son adresse directe renvoie une 404.
- **jQuery n'est pas chargé** côté public. À revérifier à chaque extension ajoutée.
- **La page s'appelle « Atelier », sans article, depuis le 20/12/2026** (demande de
  Dakris) : titre de la page et entrée de menu. Le slug `atelier` ne change pas. Sur un
  site installé avant cette date, la page s'appelle encore « L'atelier » : la renommer à la
  main dans l'administration. Le mot « l'atelier » au milieu d'une phrase de la cliente n'est
  pas touché.
- **Le texte de « Atelier » est du contenu réel**, fourni par la cliente, dans
  la version courte retenue le 19/12/2026 (trois paragraphes). Une première
  version plus longue, à la première personne, a été écartée : ne pas y revenir.
  Le site parle au nom de l'atelier (« nous »).
- **Le texte de « Formations au perlage » est du contenu réel**, fourni et validé
  le 19/12/2026 : programme, durée (un mois, 49 heures), lieu, groupe de 15
  personnes maximum, montants et accueil des associations. Posé lui aussi comme
  contenu de départ de la page. **Aucune date n'est annoncée**, c'est un choix de
  la cliente : le bloc « Prochaines dates » ne s'affiche que si des sessions sont
  publiées dans l'administration.
- **Une seule formation, donc pas de choix de niveau.** Le formulaire
  d'inscription n'affiche le champ « Niveau souhaité » qu'à partir de deux
  formations publiées ; avec une seule il part en champ caché, avec aucune le
  champ n'existe pas. Le formulaire reste affiché dans tous les cas. La
  vérification côté serveur suit la même règle.
- **Le texte de « Sur mesure » est du contenu réel**, fourni et validé le
  19/12/2026 : les cinq étapes, ce qui est réalisé sur commande, la fourchette
  à partir de 15 000 FCFA (formulation du 20/12/2026), le premier versement d'un tiers et le délai de deux à
  trois semaines. Les étapes et le bloc « Commandes en gros et cadeaux » qui
  étaient écrits en dur dans `page-sur-mesure.php` ont été retirés : le texte de
  la cliente les remplace. L'adresse directe `#commandes-en-gros` n'existe donc
  plus ; le bouton de la catégorie Porte-clés mène à `#devis`.
- **Le texte de « Réalisations » a été remplacé le 20/12/2026** par celui que
  Dakris a dicté. Il ne dit plus que les créations montrées ne sont plus
  disponibles, mais que **les articles sont réalisés après confirmation de la
  commande**. La page n'est donc plus un album de pièces vendues : c'est une
  galerie d'inspiration, **confirmé par Dakris le 20/12**. Le second paragraphe
  commençait par « Mais chacune peut en inspirer une autre » : ce « mais »
  répondait à la phrase retirée, il est supprimé. Le titre « Réalisations » et le
  slug `realisations` ne changent pas. **À faire valider par Stella.** L'encart
  « Vous voulez la même, à votre façon ? » a été retiré du gabarit, le texte de
  la cliente le dit déjà ; seul le bouton vers la demande sur mesure reste.
- **Titre de la page Formation.** À l'activation, la page est créée sous le titre
  « Formations au perlage ». Sur un site déjà installé avant le 19/12, la page
  s'appelle encore « Formation » : la renommer à la main dans l'administration.
  L'entrée du menu reste « Formation », plus courte sur un téléphone. Il est posé comme contenu de départ de la page à
  l'activation du thème (`inc/setup.php`, `stellbags_contenu_page`). Ne pas le
  réécrire, ne pas le confondre avec du texte de démonstration. L'activation
  n'écrase jamais une page déjà remplie dans l'administration : elle ne complète
  qu'une page restée vide. Les pages **Formation** et **Sur mesure** attendent
  encore leur texte.

## Questions ouvertes du Back-end

| N° | Question | En attendant |
|---|---|---|
| Q-B1 | Le catalogue est à `/creations/` et les catégories sous la même racine : `/creations/sacs/`. Les fiches produit sont à `/creations/produit/<nom>/` pour ne jamais entrer en conflit. À vérifier sur le serveur réel : une règle de réécriture peut se comporter autrement selon l'hébergeur. | Adresses de l'architecture, section 5 |
| Q-B2 | L'envoi des e-mails n'a pas pu être testé : il demande un hébergement et des identifiants SMTP. Tant que ce n'est pas fait, on ne sait pas si les demandes arrivent, ni si elles partent en indésirable. | Réglage SMTP prévu dans `inc/mail.php` |
| Q-B3 | La conversion des photos du téléphone en WebP n'est pas faite par le thème : le cœur de WordPress ne convertit pas un JPEG. Il faut une extension ou la bibliothèque d'images du serveur. Dépend de Q-A5. | Les photos restent en JPEG |
| Q-B4 | Le vidage du cache à l'enregistrement n'appelle que WP Super Cache, et seulement si la fonction existe. À compléter quand l'extension de cache sera installée pour de bon. | `inc/requetes.php` |
| Q-B5 | Le texte « personnalisation et délais » de la page Sacs est la description du terme. À confirmer avec la cliente que cet emplacement lui convient (Q11). | Description du terme |
| Q-B6 | Les conditions de livraison, les mentions légales et les textes des pages sont dans le contenu des pages, à saisir par la gérante. Aucun texte n'a été inventé. | Pages vides, à remplir |
| Q-B7 | ~~Polices absentes du dépôt~~ **Close le 19/12/2026** : `cormorant-garamond-600.woff2` et `dancing-script-600.woff2` sont dans `fonts/`, licence SIL OFL. | Rien à faire |

## Ce qui n'a pas pu être vérifié

Le thème n'a pas été exécuté : ce poste ne dispose pas d'un WordPress installé.

Ce qui a été contrôlé : la syntaxe des 37 fichiers PHP, l'absence de fonction
appelée sans être définie ou définie deux fois, la présence d'un nonce sur chaque
formulaire, et côté feuille de style les accolades, les variables, l'absence de
règle `max-width` et l'absence de tout appel à un domaine extérieur. Les 71
classes utilisées par les gabarits ont toutes un style.

Ce qui **reste à recetter sur une vraie installation**, et que ces contrôles ne
remplacent pas :

1. **Le rendu.** Aucune page n'a été affichée. Comparer chaque gabarit à la
   maquette correspondante, à 360 px d'abord.
2. **Les adresses.** `/creations/`, `/creations/sacs/` et
   `/creations/produit/<nom>/` dépendent des règles de réécriture du serveur.
3. **L'envoi des e-mails.** Non testé : il faut un hébergement et des
   identifiants SMTP. Vérifier aussi que les demandes ne partent pas en
   indésirable.
4. **Le filtre par catégorie**, y compris avec le JavaScript désactivé.
5. **L'administration sur un téléphone** : créer un produit complet, le
   dupliquer, le masquer, le marquer épuisé.
6. **Le temps d'affichage en 3G**, selon le protocole RG-30.
