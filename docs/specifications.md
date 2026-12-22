# Spécifications fonctionnelles — Site vitrine STELLBAGS

- **Version** : 1.1
- **Dernière mise à jour** : 22/12/2026 (fin du passage à trois catégories sans couleur ; le 20/12/2026 : catégorie Cérémonie retirée, filtre et taxonomie couleur retirés)
- **Statut** : rédigé
- **Source** : cahier des charges de la cliente du 14/12/2026 (11 pages), `docs/Cahier des charges - Site vitrine STELLBAGS.pdf`, noté « CDC » ci-dessous

## Comment lire ce document

**Origine de chaque information**

| Marque | Signification |
|---|---|
| [C] | Dit par la cliente dans le CDC. Les citations exactes sont entre guillemets. |
| [P] | Règle permanente du projet (`CLAUDE.md`). |
| [A] | Choix ou proposition de l'analyste, **à valider par la cliente**. À appliquer en attendant. |
| Q1, Q2… | Renvoi à une question ouverte de la section 9. |

**Niveaux de priorité** [C] : **N1** obligatoire dans la première version ; **N2** souhaité,
chiffré à part, à ne pas développer sans accord de la cliente ; **N3** plus tard, hors
première version.

**Contenu manquant** : `À COMPLÉTER` signale une information que seule la cliente détient ;
`DEMO` signale un contenu provisoire, interdit en production.

---

## 1. Objectif du site et indicateurs de réussite

### 1.1 Objectif

Montrer le savoir-faire de l'atelier et déclencher une prise de contact par WhatsApp.
Le site est une vitrine : la commande continue de se faire sur WhatsApp [C].

Objectifs de la cliente, dans son ordre de priorité [C] :

1. Être prise au sérieux, avec une vraie adresse web à partager.
2. Montrer tout le catalogue au même endroit.
3. Recevoir plus de demandes : un bouton WhatsApp pré-rempli par produit (nom, référence).
4. Remplir les sessions de formation : programme, dates, formulaire d'inscription.
5. Toucher de nouvelles clientes (diaspora, organisatrices de mariages) par Google et les réseaux.

### 1.2 Indicateurs de réussite

Les trois premiers viennent de la cliente. Elle n'a fixé aucun objectif chiffré ni donné sa
situation de départ (Q28).

| Indicateur | Origine | Comment on le mesure | Cible |
|---|---|---|---|
| Messages WhatsApp venant du site | [C] indicateur, [A] méthode | Comptage manuel par la gérante, dans WhatsApp : messages reçus contenant « sur le site » ou « depuis le site » (RG-11, RG-12, RG-14). Le site ne mesure pas les messages reçus. | À COMPLÉTER : cible mensuelle |
| Inscriptions à la formation par le formulaire | [C] | E-mails d'inscription reçus | À COMPLÉTER : cible par session |
| Être trouvée avec « sac en perles Yaoundé » sur Google | [C] | Position du site sur cette recherche | À COMPLÉTER : position et échéance |
| Nombre de visites | [C] | Outil de statistiques | À COMPLÉTER : cible mensuelle |
| Clics sur les boutons WhatsApp | [C] | Outil de statistiques | À COMPLÉTER : cible mensuelle |
| Affichage de l'accueil et d'une fiche produit | [C] accueil, [P] fiche | Protocole de la règle RG-30 | Moins de 3 secondes |

---

## 2. Personas et parcours principal

### 2.1 Personas

Les cinq publics et leurs attentes viennent du CDC, section 3. Aucun prénom, âge ou revenu
n'est donné : ils ne sont pas inventés ici.

| Persona | Ce qu'elle cherche [C] | Ce que le site lui donne [C] | Entrée principale [A] |
|---|---|---|---|
| **P1. Femme active** à Yaoundé ou Douala | Un sac original, bien fini, « pas cher pour la qualité » | Catalogue, prix ou « à partir de », bouton WhatsApp | Créations |
| **P2. Future mariée, famille** | Un sac et des bijoux assortis pour le mariage ou la dot | Page dédiée cérémonie, personnalisation, délais | Catégorie Sacs (texte cérémonie), puis Sur mesure |
| **P3. Organisatrice d'événements, entreprise** | Porte-clés ou cadeaux en quantité | Commandes en gros et cadeaux, formulaire de devis | Sur mesure |
| **P4. Diaspora** (France, Belgique, etc.) | Offrir ou se faire envoyer une création | Infos de livraison à l'international, contact facile | Créations, puis Contact |
| **P5. Personne qui veut apprendre** | Une formation sérieuse | Programme, tarifs, dates, inscription | Formation |

**P6. La gérante (Stella)** administre le site seule, depuis son téléphone si possible [C].
Elle dit ne pas être technicienne.

**Contexte commun** : téléphone d'abord, souvent avec une connexion moyenne. La cliente en
fait « le point le plus important de tout ce cahier des charges » [C].

### 2.2 Parcours principal : accueil → catalogue → fiche produit → WhatsApp

| Étape | Ce que la visiteuse voit | Action | Résultat attendu |
|---|---|---|---|
| 1. Accueil | Grande photo, slogan, 3 gammes, nouveautés | Touche une gamme | Catalogue ouvert sur cette catégorie |
| 1 bis. Accueil | Nouveautés | Touche un produit | Fiche produit, sans passer par le catalogue |
| 2. Catalogue | Grille de produits, filtre par catégorie | Filtre, puis touche une carte | Fiche produit |
| 3. Fiche produit | Photos, prix, délai, détails | Touche « Commander sur WhatsApp » | WhatsApp s'ouvre |
| 4. WhatsApp | Message déjà écrit (nom, référence) | Envoie le message | La conversation commence avec l'atelier |

Le parcours est réussi si, depuis l'accueil, WhatsApp s'ouvre en **3 touches** (gamme,
produit, bouton) sans saisie au clavier [A].

### 2.3 Parcours secondaires

- **Devis** : accueil → Sur mesure → formulaire de devis → confirmation → e-mail reçu par l'atelier.
- **Formation** : accueil → Formation → formulaire d'inscription → confirmation → e-mail reçu par l'atelier.
- **Arrivée directe** : lien de fiche produit partagé sur WhatsApp ou Facebook → fiche → WhatsApp.

---

## 3. Arborescence des pages

Le plan du CDC annonce « Six rubriques, toutes à un clic de l'accueil ». L'accueil ne compte
pas parmi les six, mais il a **sa propre entrée de menu** depuis le 19/12/2026 : le menu
affiche donc sept liens.

**Les noms viennent de la cliente. Tous les slugs sont des choix de l'analyste [A], car le CDC
n'en donne aucun : à valider avant mise en ligne (Q1).**

### 3.1 Accueil et six rubriques

| Rang dans le menu | Page | Slug [A] | Contenu résumé |
|---|---|---|---|
| 1 | Accueil | `accueil` (adresse publique : `/`) | Porte d'entrée. **Entrée de menu ajoutée le 19/12/2026** [C] : le logo y menait déjà, mais toutes les visiteuses ne connaissent pas cette convention. Le logo reste cliquable |
| 2 | Créations | `creations` | Le catalogue |
| 3 | Sur mesure | `sur-mesure` | Commande personnalisée, commandes en gros, devis |
| 4 | Formation | `formation` | Programme, dates, inscription |
| 5 | Réalisations | `realisations` | Galerie de créations portées |
| 6 | Atelier | `atelier` | Histoire, savoir-faire, engagements |
| 7 | Contact | `contact` | Coordonnées, plan, horaires, livraison |

### 3.2 Catalogue

| Catégorie | Slug [A] | Contenu d'après le CDC |
|---|---|---|
| Sacs | `sacs` | Sacs à main, sacs seau à cordon, sacs carrés, **et les sacs de mariée et de cérémonie** (depuis le 20/12/2026) |
| Porte-clés | `porte-cles` | Cœurs, oursons, formes sur mesure |
| Accessoires | `accessoires` | Colliers multi-rangs, bracelets, bijoux de tête |

**Fiche produit** : une page par produit, slug dérivé du nom du produit (minuscules, tirets,
sans accent).

L'imbrication des adresses (catégorie ou produit sous `creations`) relève de l'Architecte. Une
catégorie et un produit ne doivent jamais pouvoir se retrouver à la même adresse.

### 3.3 Pages hors menu principal

| Page | Slug [A] | Accès |
|---|---|---|
| Mentions légales | `mentions-legales` | Pied de page |
| Données personnelles | `donnees-personnelles` | Pied de page et sous chaque formulaire |
| Page introuvable (404) | aucun | Toute adresse inexistante |

### 3.4 Ancres internes [A]

`#devis` sur Sur mesure, `#inscription` sur Formation, `#livraison`
sur Contact.

### 3.5 Éléments présents sur toutes les pages

- **En-tête** : logo (lien vers l'accueil) et menu des sept entrées (Accueil, puis les six rubriques). **Collé en haut au défilement** [C, 19/12] : la navigation reste accessible sans remonter la page.
- **Bouton WhatsApp flottant**, en bas à droite [C].
- **Pied de page** : réseaux sociaux, mentions légales, données personnelles [C] ; numéro
  WhatsApp et e-mail [A].

---

## 4. User stories par rubrique

Sauf mention contraire, chaque critère se vérifie sur un écran de 360 px de large, puis sur
ordinateur (1280 px). « Produit visible » signifie publié et non masqué.

### 4.1 Toutes les pages

**US-01 — Menu (N1).** En tant que visiteuse, je veux un menu clair afin d'atteindre chaque
rubrique en un clic.
- Le menu contient exactement les sept entrées de la section 3.1, dans cet ordre, « Accueil » en premier.
- L'en-tête reste visible pendant le défilement, sans JavaScript, et une ancre visée n'est jamais cachée dessous.
- Chaque rubrique s'ouvre depuis l'accueil en touchant un seul lien (après ouverture du menu sur téléphone).
- La rubrique en cours est signalée visuellement, et pas seulement par la couleur.
- Le menu s'ouvre, se parcourt et se ferme au clavier ; l'élément actif reste visible.
- Aucune page ne défile horizontalement à 360 px.

**US-02 — WhatsApp flottant (N1).** En tant que visiteuse, je veux joindre l'atelier depuis
n'importe quelle page afin de poser ma question sans chercher.
- Le bouton est visible en bas à droite sur toutes les pages, 404 et pages légales comprises, et reste visible au défilement.
- Il ouvre une conversation avec le (+237) 681 70 11 56.
- Sa zone cliquable fait au moins 44 × 44 px et il porte un nom lisible par un lecteur d'écran.
- Il ne recouvre ni le bouton « Commander sur WhatsApp », ni un bouton d'envoi de formulaire, une fois la page défilée jusqu'à eux.

**US-03 — Pied de page et réseaux (N1).** En tant que visiteuse, je veux retrouver les réseaux
et les informations légales afin de vérifier le sérieux de l'atelier.
- Le pied de page contient les liens Mentions légales et Données personnelles sur toutes les pages.
- Facebook, Instagram et TikTok ne s'affichent que si leur adresse est renseignée ; aucun lien vide ou factice.
- Chaque lien de réseau ouvre le compte de STELLBAGS.

**US-04 — Page introuvable (N1).** En tant que visiteuse arrivée sur une mauvaise adresse, je
veux être réorientée afin de poursuivre ma visite.
- Une adresse inexistante renvoie le code de réponse 404 et une page à la charte du site, en français.
- La page propose un lien vers le catalogue, un lien vers l'accueil et le bouton WhatsApp.

### 4.2 Accueil

**Blocs dans l'ordre** (contenu [C], ordre [A] d'après l'énumération du CDC)

| # | Bloc | Contenu | Appel à l'action |
|---|---|---|---|
| 1 | Ouverture | Une grande photo forte et le slogan (Q16) | Voir les créations |
| 2 | Les 3 gammes | Sacs, Porte-clés, Accessoires | Ouvrir la catégorie |
| 3 | Dernières nouveautés | Produits les plus récents | Ouvrir la fiche |
| 4 | Encart formation | Présentation courte | Voir la formation |
| 5 | Avis clientes | **N2** : absent en N1 (Q10) | Aucun |
| 6 | Contact | Invitation à écrire | Écrire sur WhatsApp |

**US-10 — Comprendre l'atelier (N1).** En tant que visiteuse, je veux voir tout de suite ce que
fait STELLBAGS afin de décider de rester.
- Sans défiler, à 360 × 640 px, on voit le logo ou le nom STELLBAGS, tout ou partie de la photo d'ouverture et le slogan.
- L'ouverture n'est ni un carrousel ni une vidéo.

**US-11 — Accéder aux gammes (N1).** En tant que visiteuse, je veux voir les trois gammes afin
d'aller directement à ce qui m'intéresse.
- Les trois gammes (Sacs, Porte-clés, Accessoires) sont présentes, chacune avec son nom et un visuel.
- Toucher une gamme affiche uniquement les produits visibles de cette catégorie.

**US-12 — Voir les nouveautés (N1).** En tant que visiteuse régulière, je veux voir les
dernières créations afin de découvrir ce qui est nouveau.
- Le bloc affiche au maximum 4 produits visibles, du plus récemment publié au plus ancien [A] (Q17).
- Un produit masqué n'y apparaît jamais.
- S'il n'existe aucun produit visible, le bloc entier disparaît, titre compris.

**US-13 — Découvrir la formation (N1).** En tant que personne qui veut apprendre, je veux un
accès à la formation depuis l'accueil afin de ne pas la manquer.
- L'encart mène à la rubrique Formation en un clic.

### 4.3 Créations (catalogue)

**Blocs dans l'ordre** [A] : titre et introduction courte ; filtres ; nombre de résultats ;
grille de produits ; pagination ; rappel du sur-mesure avec lien vers Sur mesure.

**Page de la catégorie Sacs** : depuis la suppression de Cérémonie le 20/12/2026, c'est elle
qui répond à la « page dédiée cérémonie » du CDC. Elle ajoute au-dessus de la grille un texte
sur la personnalisation et les délais, et un lien vers le formulaire de devis [A] (Q11).

**US-20 — Parcourir le catalogue (N1).** En tant que visiteuse, je veux voir toutes les
créations dans une grille afin de choisir sans demander de photos.
- Tous les produits visibles sont accessibles depuis la page, du plus récent au plus ancien [A].
- Chaque carte affiche la photo principale, le nom, le prix ou « à partir de » et, le cas échéant, « Épuisé ».
- Toute la carte ou, au minimum, la photo et le nom mènent à la fiche produit.
- Au-delà de 12 produits, la suite est accessible par une pagination [A].
- Les produits masqués n'apparaissent pas.

**US-21 — Filtrer (N1).** En tant que visiteuse, je veux filtrer par catégorie afin de trouver
plus vite. *Le filtre par couleur a été retiré le 20/12/2026 à la demande de Dakris, avec la
taxonomie « couleur ».*
- Le filtre propose les trois catégories.
- On choisit une catégorie à la fois au maximum [A].
- Le filtre actif est visible et peut être retiré en une touche.
- Une vue filtrée a sa propre adresse : la rouvrir dans un autre navigateur donne le même résultat.
- Les filtres restent utilisables si le JavaScript est désactivé.

**US-22 — Aucun résultat (N1).** En tant que visiteuse, je veux être orientée quand rien ne
correspond afin de ne pas rester bloquée.
- Une catégorie vide ou un filtre sans résultat affiche le texte T2 (section 6.7), un lien vers tout le catalogue et un lien vers le sur-mesure.
- La page ne montre ni grille vide, ni message technique.

### 4.4 Fiche produit

C'est « la page qui doit déclencher la prise de contact ; elle mérite le plus de soin » [C].

**Blocs dans l'ordre** [A] : photos ; nom et référence ; prix ; disponibilité et mention
« personnalisable » ; délai de fabrication ; bouton « Commander sur WhatsApp » ;
dimensions ; description ; lien vers les conditions de livraison ; produits similaires.

**US-30 — Voir les photos (N1).** En tant que visiteuse, je veux voir le produit de près afin de
juger les finitions.
- La fiche affiche toutes les photos enregistrées, 3 à 6 par produit [C].
- Chaque photo peut être agrandie au toucher, et la vue agrandie se ferme au toucher et au clavier.
- Sans aucune photo, un visuel neutre aux couleurs du site s'affiche à sa place ; jamais d'image cassée.
- Avec une seule photo, aucune miniature ni flèche inutile n'apparaît.

**US-31 — Lire les informations (N1).** En tant que visiteuse, je veux connaître prix,
dimensions et délai afin de savoir si le produit me convient.
- Les champs remplis de la section 5.1 s'affichent avec la valeur saisie par la gérante.
- Un champ facultatif vide ne laisse ni libellé seul, ni espace vide, ni message d'erreur.
- Le prix suit la règle RG-04.
- « Personnalisable » n'apparaît que si la gérante l'a indiqué.

**US-32 — Commander sur WhatsApp (N1).** En tant que visiteuse, je veux ouvrir WhatsApp avec un
message déjà écrit afin de demander le produit sans rien taper.
- Le bouton porte exactement le texte « Commander sur WhatsApp » [C].
- Il ouvre une conversation avec le 237681701156, message rempli selon RG-10 à RG-13.
- Le nom et la référence du message sont identiques à ceux de la fiche, accents, apostrophes et esperluettes compris.
- Le bouton est visible avec au plus un écran de défilement à 360 × 640 px [A], et sa zone fait au moins 44 px de haut.
- Testé sur Android et iPhone avec WhatsApp installé, ainsi que sur ordinateur.

**US-33 — Produit épuisé (N1).** En tant que visiteuse, je veux savoir qu'un produit est épuisé
afin de ne pas attendre pour rien.
- « Épuisé » s'affiche en toutes lettres sur la carte et sur la fiche.
- La fiche reste accessible et le bouton WhatsApp reste actif [A] (Q7).

**US-34 — Produits similaires (N1).** En tant que visiteuse, je veux voir des créations proches
afin de poursuivre ma recherche.
- Le bloc affiche au maximum 4 autres produits visibles de la même catégorie [A], jamais le produit en cours.
- S'il n'y en a aucun, le bloc entier disparaît.

**US-35 — Partager une fiche (N1).** En tant que visiteuse, je veux partager un produit afin de
demander un avis à une proche.
- Le lien d'une fiche envoyé sur WhatsApp ou Facebook affiche un aperçu avec la photo principale et le nom du produit [C].
- Pour un produit sans photo, l'aperçu utilise l'image par défaut du site.

### 4.5 Sur mesure

**Blocs dans l'ordre** (contenu [C], ordre [A])

| # | Bloc | Contenu | Appel à l'action |
|---|---|---|---|
| 1 | Introduction | **Fourni le 19/12** [C] | Aucun |
| 2 | Comment ça se passe | Cinq étapes fournies par la cliente [C] | Aucun |
| 2 bis | Ce que nous réalisons sur commande | Sacs en perles, sacs de cérémonie, porte-clés en série pour événements [C] | Aucun |
| 2 ter | Prix | Fourchette pour un sac, devis selon quantité pour les porte-clés [C] | Aucun |
| 2 quater | Commander | Invitation à écrire sur WhatsApp [C] | Écrire sur WhatsApp, puis Demander un devis |
| 3 | ~~Commandes en gros et cadeaux (`#commandes-en-gros`)~~ | Supprimé le 19/12 : le texte fourni par la cliente traite les porte-clés en série dans « Ce que nous réalisons sur commande ». Le bouton « Commandes en gros » de la catégorie Porte-clés pointe désormais vers `#devis` | Demander un devis |
| 4 | Formulaire de devis (`#devis`) | Champs de la section 5.4 | Envoyer ma demande |

**Texte reçu et validé le 19/12/2026 [C].** Repris mot pour mot dans la maquette
`maquettes/sur-mesure.html` et dans le contenu de départ de la page créé par le thème
(`inc/setup.php`, fonction `stellbags_contenu_page`). Ne pas le réécrire. Les étapes et le bloc
« commandes en gros » qui étaient écrits en dur dans le gabarit ont été retirés : le texte de la
cliente les remplace, et les laisser aurait affiché la même chose deux fois.

**Ce que ce texte fixe [C]**

| Donnée | Valeur |
|---|---|
| Réalisé sur commande | Sacs en perles, sacs de cérémonie, porte-clés en série pour événements : mariages, baptêmes, cadeaux d'entreprise |
| Prix d'un sac en perles | **À partir de 15 000 FCFA**, selon la taille et les matériaux. Formulation changée le 20/12/2026 à la demande de Dakris ; l'ancienne fourchette « de 15 000 à 45 000 FCFA » venait de la cliente, **à reconfirmer avec Stella** |
| Porte-clés pour événement | Chiffrés selon la quantité |
| Devis | Le prix exact est donné avant de commencer, **sans engagement** |
| Premier versement | **Un tiers du prix**, qui déclenche la réalisation |
| Suite du paiement | **Progressive, jusqu'à la livraison** |
| Délai | **Deux à trois semaines** |
| Entrée en relation | WhatsApp |

**US-40 — Comprendre la démarche (N1).** En tant que future mariée, je veux connaître les étapes
afin de savoir comment se passe ma commande.
- Les cinq étapes fournies par la cliente apparaissent dans l'ordre, sans modification.
- Le premier versement d'un tiers, le paiement progressif et le délai de deux à trois semaines sont annoncés sur la page.
- Aucun moyen de payer n'est proposé sur le site : les versements se règlent directement avec l'atelier.

**US-41 — Commander en quantité (N1).** En tant qu'organisatrice d'événements, je veux savoir
que l'atelier accepte les commandes en quantité.
- Le paragraphe « Ce que nous réalisons sur commande » cite les porte-clés en série pour les événements.
- La page mène au formulaire de devis. L'ancienne adresse directe `#commandes-en-gros` n'existe plus : le bouton de la catégorie Porte-clés pointe vers `#devis` [A, 19/12].

**US-42 — Demander un devis (N1).** En tant que visiteuse, je veux envoyer mon projet avec une
photo d'inspiration afin de recevoir un devis.
- Le formulaire contient tous les champs de la section 5.4, avec les champs obligatoires signalés.
- Un envoi valide affiche la confirmation T3 et envoie un seul e-mail à l'atelier, avec tous les champs remplis et la photo.
- Avec un champ obligatoire vide ou incorrect, aucun e-mail ne part ; l'erreur s'affiche près du champ et les autres saisies sont conservées.
- Un fichier qui n'est pas une image acceptée, ou trop lourd, est refusé avec un message donnant les formats et la taille maximale.
- Si l'envoi échoue, le message T5 s'affiche avec un lien WhatsApp ; la confirmation ne s'affiche pas.
- Un double appui sur le bouton n'envoie qu'une demande.
- L'utilisation des données est expliquée sous le formulaire, avec un lien vers Données personnelles.

### 4.6 Formation

Titre de la page : **Formations au perlage** [C]. L'entrée du menu reste « Formation », plus
courte sur un téléphone [A].

**Blocs dans l'ordre** [C] : introduction ; ce que vous apprendrez ; en pratique (durée, format,
groupe) ; tarif ; comment se passe la formation en ligne ; associations et groupes ; s'inscrire,
avec le bouton WhatsApp. Puis le formulaire d'inscription (`#inscription`) [A].

**Texte reçu et validé le 19/12/2026 [C].** Repris mot pour mot dans la maquette
`maquettes/formation.html` et dans le contenu de départ de la page créé par le thème
(`inc/setup.php`, fonction `stellbags_contenu_page`). Ne pas le réécrire.

**Ce que ce texte fixe [C]**

| Donnée | Valeur |
|---|---|
| Public | Celles qui veulent apprendre le perlage, débutantes comprises |
| Programme | Bases du montage, choix des perles et des fils, finitions |
| Travaux emportés | Deux sacs complets, emportés à la fin |
| En complément | Apprentissage des porte-clés, offert |
| Durée | Un mois, soit 49 heures de pratique |
| Format | **En présentiel** à l'atelier de Yaoundé, **en ligne**, ou **dans la ville de l'élève** : l'atelier se déplace partout au Cameroun pour les formations de groupe et celles organisées par une association [C, 19/12] |
| Groupe | 15 personnes maximum, **en ligne comme en présentiel** [C, 19/12] |
| Frais d'inscription | 5 000 FCFA, à régler pour réserver sa place |
| Prix de la formation | 70 000 FCFA, matériel compris, payable en deux fois : 40 000 FCFA à l'inscription, puis 30 000 FCFA dans la première semaine |
| Total | 75 000 FCFA, inscription comprise |
| Tarif en ligne | **Identique au présentiel** [C, 19/12] |
| Durée en ligne | **Identique** : un mois, 49 heures de pratique [C, 19/12] |
| Déroulé en ligne | Séances en **appel vidéo ou appel WhatsApp**, seule ou en petit groupe. Démonstration, puis un travail à faire, puis une nouvelle séance quelques jours plus tard. **Entre deux séances, l'apprenante peut écrire dès qu'elle bloque** [C, 19/12] |
| Déplacement hors de Yaoundé | Session organisée par l'atelier : **l'atelier prend ses frais à sa charge**. Session organisée par une association : **elle prend en charge déplacement, logement et repas**, selon accord [C, 19/12] |
| Matériel, formation en ligne | **Préparé une semaine avant le début** : l'élève envoie la part du tarif correspondant au matériel, l'atelier l'achète, puis l'expédie ou convient d'un point de rencontre. **Aucun supplément** : le matériel est compris dans les 70 000 FCFA [C, 19/12] |
| Associations et groupes | Jusqu'à 50 personnes, programme construit avec l'atelier |
| Dates | **Aucune date annoncée sur la page**, par choix de la cliente. La visiteuse écrit sur WhatsApp |

**Les frais d'inscription et le prix de la formation sont deux montants distincts [C].** Les
5 000 FCFA réservent la place ; les 70 000 FCFA sont le prix de la formation, réglé en deux
fois. 5 000 + 70 000 = 75 000 FCFA. Les 40 000 FCFA « à l'inscription » sont le premier
versement des 70 000, pas les frais d'inscription : à ne pas confondre quand ces montants
sont repris ailleurs.

**Le matériel est compris dans les 70 000 FCFA [C, tranché le 19/12/2026].** Ce que l'élève
envoie une semaine avant une formation en ligne est **la part des 70 000 qui sert à acheter son
matériel**, pas un supplément. Le total de 75 000 FCFA reste donc exact. La phrase de la page a
été précisée en conséquence : « vous nous envoyez la part du tarif qui correspond au matériel »,
suivie de « Rien à payer en plus : le matériel est déjà compris dans les 70 000 FCFA ». Les
montants n'ont pas bougé.

**Les frais de déplacement ne sont pas détaillés sur la page [A].** Elle porte une seule phrase :
« Pour une session organisée hors de Yaoundé par une association, les conditions de déplacement
sont convenues ensemble. » Le détail, qui paie quoi selon qui organise, se discute de vive voix
et n'a pas sa place sur une page vitrine. Il est consigné dans le tableau ci-dessus pour que
l'atelier et le projet s'en souviennent.

**Un seul niveau de formation [C], alors que le CDC en annonçait deux (initiation,
perfectionnement).** Le texte fourni décrit une seule formation. Le site suit le texte fourni.
À confirmer auprès de la cliente si un second niveau revient un jour : la structure du thème
sait déjà en afficher plusieurs.

**US-50 — S'informer sur la formation (N1).** En tant que personne qui veut apprendre, je veux
connaître programme, durée, tarif, matériel et lieu afin de décider.
- La page affiche le texte fourni par la cliente, sans modification.
- Les montants y figurent tels qu'elle les a donnés, frais d'inscription et prix de la formation séparés, avec le total.
- Le bloc « Prochaines dates » ne s'affiche **que si** des sessions sont publiées. Tant qu'il n'y en a pas, la page n'en parle pas : c'est le texte de la cliente qui invite à écrire sur WhatsApp. Le texte T6 n'est donc plus affiché.
- Si des sessions sont publiées un jour, elles s'affichent de la plus proche à la plus lointaine, et une session dont la date de début est passée disparaît sans intervention de la gérante [A].

**US-51 — S'inscrire (N1).** En tant que personne qui veut apprendre, je veux m'inscrire en
ligne afin de réserver mon intérêt pour une session.
- Les champs sont ceux de la section 5.5, **provisoires** jusqu'à la réponse à Q8.
- Le choix du niveau n'apparaît qu'à partir de **deux** formations publiées. Avec une seule, il est envoyé sans être demandé ; avec aucune, le champ n'existe pas. La vérification côté serveur suit la même règle [A].
- Le choix de la session n'apparaît que si des sessions sont publiées [A].
- Le formulaire reste affiché même sans formation publiée, sinon la page perdrait son inscription [A].
- Les critères de validation, d'erreur, d'échec, de double envoi et d'information sur les données de US-42 s'appliquent, hors photo.
- Un envoi valide affiche la confirmation T4 et envoie un e-mail à l'atelier.
- La confirmation ne promet pas de place réservée et n'encaisse rien.

### 4.7 Réalisations

**Blocs dans l'ordre** : introduction [C] ; galerie ; bouton vers la demande sur mesure [A].

**Texte reçu et validé le 19/12/2026 [C].** Deux paragraphes, repris mot pour mot dans la
maquette `maquettes/realisations.html` et dans le contenu de départ de la page créé par le thème
(`inc/setup.php`, fonction `stellbags_contenu_page`). Ne pas le réécrire.

**Ce que ce texte fixe [C]**

| Donnée | Valeur |
|---|---|
| Ce que montre la page | Sacs femme, sacs enfant et homme, porte-clés et accessoires, commandes spéciales |
| Statut des pièces | **Les articles sont réalisés après confirmation de la commande** |
| Rôle de la page | **Galerie d'inspiration** : inspirer une commande sur mesure (confirmé par Dakris le 20/12) |

**Texte remplacé le 20/12/2026, dicté par Dakris, à reconfirmer avec Stella.** L'ancienne
version disait que ces créations n'étaient plus disponibles parce qu'elles appartenaient déjà
à quelqu'un : c'était ce qui séparait la page du catalogue. La nouvelle version en fait une
**galerie d'inspiration** : rien n'y est vendu en direct, mais tout peut être refait sur
commande. **Dakris l'a confirmé le 20/12 : c'est bien une galerie d'inspiration.**

Conséquences tirées le 20/12 :
- Le second paragraphe commençait par « **Mais** chacune peut en inspirer une autre » : ce
  « mais » répondait à la phrase retirée. Il est supprimé, le reste du paragraphe ne change pas.
- Le texte de partage (meta description et `og:description`) parle maintenant d'une **galerie
  d'inspiration** et cite les familles de la page, au lieu de « mariages, cérémonies et tenues
  de tous les jours ».
- **Le titre « Réalisations » et le slug `realisations` sont conservés** : c'est la rubrique du
  CDC, elle figure dans les 30 menus et dans les adresses déjà partagées. Le choix du titre est
  posé à Dakris ; tant qu'il ne tranche pas autrement, on ne renomme rien.
- Reste l'écart non tranché : les familles citées (sacs femme, sacs enfant et homme, commandes
  spéciales) **ne sont pas les catégories du catalogue** (Sacs, Porte-clés, Accessoires).

L'encart « Vous voulez la même, à votre façon ? », écrit en dur dans le gabarit, a été retiré :
le second paragraphe de la cliente dit la même chose. Seul le bouton « Demander une création sur
mesure » est conservé [A, 19/12].

**US-60 — Voir des créations portées (N1).** En tant que future mariée, je veux voir des
créations portées afin de me projeter.
- La page affiche les deux paragraphes fournis par la cliente, sans modification.
- La galerie affiche les photos publiées ; chacune peut être agrandie et refermée au toucher et au clavier.
- Les photos situées sous le premier écran ne se chargent qu'à l'approche du défilement.
- Sans photo publiée, le texte T7 s'affiche avec un lien vers le catalogue.

### 4.8 Atelier

**Titre de la page et entrée de menu : « Atelier », sans article, depuis le 20/12/2026**
(demandé par Dakris). Le slug `atelier` ne change pas, les adresses non plus. Le mot
« l'atelier » à l'intérieur d'une phrase de la cliente n'est pas touché : il reste écrit
ainsi sur la page Formation et dans le bouton « Écrire à l'atelier ».

**Blocs dans l'ordre** : le texte de l'atelier [C] ; ma photo ; nos engagements (qualité,
finitions, personnalisation, écoute) [C] ; bouton WhatsApp [A].

**Présentation des engagements, revue le 20/12/2026 [Dakris]** : chaque engagement s'écrit
« Nom : explication », deux points au lieu du point, et les numéros de la liste sont
agrandis (pastille 40 px, chiffre 1,25 rem, dans `.stb-etapes`). Le texte de « L'écoute » est
celui que Dakris a dicté : « On discute de votre projet avant, pendant et après. »
**Cette liste vient du cahier des charges, pas de la plume de Stella : elle reste à faire
valider par elle, ou à retirer.**

**Écart connu** : ces engagements ne figurent que dans la maquette. Le contenu de départ créé
par le thème (`inc/setup.php`) ne pose que les trois paragraphes de la cliente, justement
parce que la liste n'est pas validée. À ajouter le jour où Stella la valide.

**Texte retenu le 19/12/2026 [C], version courte.** Trois paragraphes, fournis tels quels par
la cliente : l'atelier **fondé à Yaoundé en 2026**, né d'une passion devenue savoir-faire ; le
montage à la main perle après perle, sans production en série, des pièces uniques ; le
sur-mesure et la transmission par les formations. Une première version plus longue, à la
première personne, a été écartée le même jour : trop longue et trop sèche. **Ce texte ne se
réécrit pas** et la version longue ne revient pas : il est repris mot pour mot dans la maquette
`maquettes/atelier.html` et dans le contenu de départ de la page créé par le thème
(`inc/setup.php`, fonction `stellbags_contenu_page`). Les blocs « mon histoire » et « le
savoir-faire » annoncés par le CDC sont couverts par ces trois paragraphes, sans titres
intermédiaires : le texte est court et se lit d'une traite sur un téléphone [A].

**Le site parle au nom de l'atelier (« nous »), pas à la première personne [C].** C'est la
version courte qui fixe ce ton. Tout nouveau texte de page, à commencer par Formation et Sur
mesure, doit le suivre.

**Date de création de l'atelier : 2026 [C].** À reprendre dans les mentions légales et partout
où l'ancienneté de l'atelier est citée.

**US-70 — Connaître l'atelier (N1).** En tant que visiteuse de la diaspora, je veux savoir qui
fabrique les créations afin d'avoir confiance avant de commander à distance.
- La page affiche les trois paragraphes fournis par la cliente, sans modification.
- La page contient la photo de Stella et les quatre engagements cités.
- Aucun texte `DEMO` ou `À COMPLÉTER` n'est visible en production.

### 4.9 Contact

**Blocs dans l'ordre** (contenu [C], ordre [A]) : WhatsApp, téléphone et e-mail ; ville et
quartier, avec carte Google Maps ; horaires ; conditions de livraison (`#livraison`).

**US-80 — Joindre l'atelier (N1).** En tant que visiteuse, je veux toutes les coordonnées afin de
choisir comment contacter l'atelier.
- Toucher le numéro WhatsApp ouvre WhatsApp, toucher le téléphone lance l'appel, toucher l'e-mail ouvre la messagerie.
- La page affiche la ville, le quartier et les horaires saisis par la gérante.
- Cette page ne contient pas de formulaire : le CDC n'en demande pas.

**US-81 — Situer l'atelier (N1).** En tant que cliente de Yaoundé, je veux une carte afin de
trouver l'atelier.
- Une carte Google Maps ou son aperçu mène à l'emplacement de l'atelier.
- Si la carte ne se charge pas, le quartier en texte et un lien vers Google Maps restent disponibles.

**US-82 — Connaître la livraison (N1).** En tant que cliente de la diaspora, je veux les
conditions de livraison afin de savoir si je peux recevoir une création.
- Trois cas distincts sont traités : Yaoundé, autres villes, international.
- Chaque fiche produit comporte un lien direct vers ces conditions [A].

### 4.10 Pages légales

**US-90 — Être informée (N1).** En tant que visiteuse, je veux savoir comment mes données sont
utilisées afin d'envoyer un formulaire en confiance.
- Les deux pages existent, sont remplies et sont accessibles depuis toutes les pages.
- La page Données personnelles indique les données collectées par chaque formulaire, leur usage (« uniquement à répondre aux demandes » [C]), leur durée de conservation et le contact pour demander leur suppression.

### 4.11 Administration par la gérante

**US-100 — Gérer un produit (N1).** En tant que gérante, je veux ajouter et modifier un produit
seule depuis mon téléphone afin de garder le catalogue à jour.
- Sur un téléphone de 360 px de large, un compte gérante peut créer un produit complet, avec photos prises au téléphone, sans écrire de code.
- L'écran est en français et chaque champ a un libellé compréhensible.
- Si un champ bloquant manque, le produit n'est pas publié et un message nomme ce champ.
- Un changement de prix est visible sur le site public en 5 minutes au plus [A].
- La taille d'affichage des photos est gérée par le site : la gérante ne recadre et ne convertit rien.

**US-101 — Masquer ou marquer épuisé (N1).** En tant que gérante, je veux masquer un produit ou
le marquer « épuisé » afin d'afficher une offre juste.
- Les deux réglages sont distincts et réversibles, sans supprimer le produit ni perdre ses informations.
- Un produit masqué disparaît du catalogue, de l'accueil, des produits similaires et du plan de site destiné à Google ; son adresse directe affiche la page 404.
- Un produit épuisé suit US-33.

**US-102 — Gérer la formation (N1).** En tant que gérante, je veux modifier les dates, les tarifs
et le programme afin d'annoncer mes sessions.
- Ajouter, modifier ou retirer une date se fait sans toucher au reste de la page.
- La date est visible sur la page, et dans le choix de session du formulaire, en 5 minutes au plus [A].

**US-103 — Gérer la galerie (N1).** En tant que gérante, je veux ajouter et retirer des photos de
réalisations afin de montrer mes travaux récents.
- Ajouter ou retirer une photo se fait depuis un téléphone.
- Une photo n'est publiée que si la gérante a confirmé l'accord de la personne photographiée [A].

**US-104 — Modifier les informations pratiques (N1) [A].** En tant que gérante, je veux changer
horaires, coordonnées et liens de réseaux afin de ne pas dépendre d'un développeur.
- Chaque information se modifie à un seul endroit et change partout où elle apparaît.

**US-105 — Suivre les résultats (N1).** En tant que gérante, je veux voir les visites et les
clics WhatsApp afin de savoir si le site fonctionne.
- La gérante peut consulter le nombre de visites et le nombre de clics WhatsApp sur une période choisie.
- Un clic de test sur « Commander sur WhatsApp » et un clic sur le bouton flottant sont comptés séparément [A].
- Les visites de la gérante connectée ne sont pas comptées [A].

### 4.12 Référencement

**US-110 — Être trouvée sur Google (N1).** En tant que gérante, je veux que chaque page soit
correctement décrite afin d'apparaître dans les recherches locales.
- Chaque page publique a un titre et une description uniques, en français.
- Chaque page a un seul titre principal, et chaque image porteuse de sens a un texte alternatif.
- Les adresses sont lisibles, en minuscules et sans accent.
- Le plan de site destiné à Google contient toutes les pages publiques et aucun produit masqué.
- Les expressions « sac en perles Yaoundé », « sac de mariée Cameroun » et « formation perlage Yaoundé » [C] sont visées respectivement par l'accueil ou Créations, la catégorie Sacs (texte cérémonie, voir 4.3) et Formation [A], dans le titre ou la description.
- La position sur Google est un indicateur, pas un critère de recette.

### 4.13 Exploitation

Ces trois exigences du CDC sont portées par RG-42. Elles ne se vérifient pas dans une page,
mais elles doivent être recettées : la recette revient à l'**Agent DevOps**, qui fournit la
preuve de chaque point.

**US-120 — Site exploitable et sauvegardé (N1).** En tant que gérante, je veux un site sûr
et sauvegardé afin de ne pas tout perdre et de ne pas faire fuir mes clientes.
- Toute adresse du site en `http` renvoie vers la même adresse en `https`, et le certificat est valide : aucun avertissement du navigateur sur l'accueil, une fiche produit et une page de formulaire.
- Une sauvegarde complète (fichiers et base de données) se déclenche automatiquement au moins une fois par semaine, et une restauration a été faite au moins une fois pour prouver qu'elle fonctionne [A].
- L'outil de statistiques est installé et enregistre une visite et un clic WhatsApp de test, visibles par la gérante le jour même (US-105).

### 4.14 Niveau 2 : à ne pas développer sans accord

**US-200 — Avis clientes (N2).** En tant que visiteuse, je veux lire des avis réels afin d'être
rassurée.
- La gérante saisit elle-même l'avis, avec prénom et ville [C].
- Sans avis publié, le bloc de l'accueil disparaît entièrement.
- Aucun avis fictif n'est publié, même provisoirement.

**US-201 — Liste de diffusion (N2).** En tant que visiteuse, je veux m'inscrire à une liste
WhatsApp ou e-mail afin de connaître les nouveautés et les sessions de formation.
- L'inscription demande un accord explicite, distinct des autres formulaires (Q18).
- La personne sait comment se désinscrire.

**US-202 — Version anglaise (N2).** En tant que cliente anglophone, je veux lire le site en
anglais afin de commander plus facilement.
- Un choix de langue est visible sur chaque page et conserve la page en cours (Q19).

---

## 5. Modèle fonctionnel du produit

### 5.1 Champs d'un produit

Valeurs de la colonne « Obligatoire » [A] :
- **Oui** : bloquant, le produit ne peut pas être publié sans ce champ.
- **Attendu** : demandé par la cliente, mais son absence ne bloque pas la publication.
- **Non** : facultatif.

| Champ | Type | Obligatoire | Remarque |
|---|---|---|---|
| Nom | Texte court | Oui | [C]. Repris dans le message WhatsApp et l'aperçu de partage. Voir Q5 si le nom commence par « Sac ». |
| Référence | Texte court, unique | Oui | [C]. Format et attribution : Q2. Doublon refusé. |
| Catégorie | Choix parmi 3 : Sacs, Porte-clés, Accessoires | Oui | [C]. Une seule par produit [A] (Q4). |
| Photos | Images ordonnées | Oui : 1 au minimum à la publication | [C] demande 3 à 6 photos. Moins de 3 : avertissement, sans blocage [A]. Plus de 6 : refusé. La première est la photo principale. Le minimum d'une photo n'est contrôlé qu'au moment de la publication : une photo peut être retirée ensuite, et un produit publié peut donc se retrouver sans aucune photo. Ce cas est couvert par US-30 (visuel neutre de remplacement) et testé par le produit DEMO-13 [A]. |
| Texte alternatif de photo | Texte court, par photo | Non | [P]. Si vide, le nom du produit est utilisé [A]. |
| Mode de prix | Choix : prix fixe, « à partir de » | Oui | [C]. « Prix fixe » par défaut [A]. |
| Montant | Nombre entier en FCFA, supérieur à 0 | Oui | [C]. Autre devise : Q22. |
| Description | Texte long | Attendu | [C]. |
| Dimensions | Texte court | Attendu | [C]. Unité : centimètres [A]. Texte libre, car un collier ne se mesure pas comme un sac. |
| ~~Couleur~~ | — | — | **Champ retiré le 20/12/2026** avec la taxonomie « couleur » et son filtre. Un modèle décliné en plusieurs coloris peut toujours donner plusieurs produits, mais ce n'est plus obligatoire. |
| Délai de fabrication | Texte court | Attendu | [C]. Exemple de forme : `DEMO : X jours`. |
| Personnalisable | Oui ou non | Attendu | [C]. « Non » par défaut [A]. |
| Épuisé | Oui ou non | Attendu | [C]. « Non » par défaut [A]. Saisi à la main, sans quantité. |
| Masqué | Oui ou non | Attendu | [C]. « Non » par défaut [A]. |
| Date de publication | Date | Automatique | [A]. Sert à l'ordre du catalogue et aux nouveautés. |

### 5.2 Champs d'une photo de réalisation

| Champ | Type | Obligatoire | Remarque |
|---|---|---|---|
| Photo | Image | Oui | [C] |
| Accord de la personne | Case à cocher | Oui | Accord exigé par [C], case proposée par [A]. Jamais affiché sur le site public. |
| Texte alternatif | Texte court | Attendu | [P] |
| Légende | Texte court | Non | [A]. Aucun nom de cliente sans son accord. |

### 5.3 Champs de la formation

| Champ | Type | Obligatoire | Remarque |
|---|---|---|---|
| Niveau | Texte court | Oui | Le CDC citait « initiation » et « perfectionnement » [C], mais le texte fourni le 19/12 ne décrit **qu'une seule formation** [C]. Le champ reste en place si un second niveau revient (voir 4.6) |
| Programme | Texte long | Oui | [C] |
| Durée | Texte court | Oui | [C] |
| Tarif | Montant en FCFA | Oui | [C] |
| Matériel fourni | Texte | Attendu | [C] |
| Prochaines dates | Liste de sessions : date de début, niveau | Non | [C] pour les dates, [A] pour le rattachement à un niveau |

### 5.4 Formulaire de devis

Les huit champs sont ceux du CDC. Leur caractère obligatoire est un choix [A] (Q23).

| Champ | Type | Obligatoire | Validation |
|---|---|---|---|
| Nom | Texte court | Oui | Non vide, 100 caractères au maximum |
| Téléphone WhatsApp | Téléphone | Oui | 8 à 15 chiffres ; `+`, espaces et tirets acceptés ; numéros étrangers acceptés |
| Type de produit | Liste | Oui | Les 3 catégories et « Autre » [A] |
| Couleurs | Texte court | Non | 200 caractères au maximum |
| Quantité | Nombre entier | Oui | 1 ou plus ; 1 par défaut |
| Date de l'événement | Date | Non | Aujourd'hui ou plus tard |
| Photo d'inspiration | 1 image | Non | JPEG, PNG ou WebP ; 8 Mo au maximum [A] (Q9) |
| Message | Texte long | Oui | Non vide, 2 000 caractères au maximum |

Le CDC ne prévoit pas d'e-mail de la visiteuse : l'atelier répond donc par WhatsApp, et aucun
accusé de réception n'est envoyé par e-mail.

### 5.5 Formulaire d'inscription à la formation

**Le CDC ne détaille pas ces champs.** Voici une proposition minimale [A], à valider (Q8).

| Champ | Type | Obligatoire | Validation |
|---|---|---|---|
| Nom | Texte court | Oui | Comme au 5.4 |
| Téléphone WhatsApp | Téléphone | Oui | Comme au 5.4 |
| Niveau souhaité | Liste | Oui | Niveaux publiés |
| Session souhaitée | Liste | Non | Sessions à venir, et « Pas encore décidé » |
| Message | Texte long | Non | 2 000 caractères au maximum |

### 5.6 Champs d'un avis (N2)

Texte, prénom, ville : tous obligatoires [C].

---

## 6. Règles métier

### 6.1 Catalogue et prix

- **RG-01** — Trois catégories exactement : Sacs, Porte-clés, Accessoires [A]. Le CDC en prévoyait quatre ; **Cérémonie a été retirée le 20/12/2026 à la demande de Dakris**, les sacs de mariée sont rangés dans Sacs.
- **RG-02** — Un produit masqué n'est visible nulle part sur le site public [C].
- **RG-03** — « Épuisé » est une mention posée à la main. Le site ne compte aucune quantité [C] [P].
- **RG-04** — Le prix s'affiche en FCFA, sans décimale, avec une espace insécable entre les milliers et avant « FCFA », précédé de « À partir de » si ce mode est choisi.
- **RG-05** — Si le montant manque malgré le blocage (donnée importée, par exemple), la fiche affiche « Prix sur demande » [A], jamais « 0 FCFA ».
- **RG-06** — Aucun panier, paiement ou bouton « Acheter » [C].

### 6.2 Message WhatsApp

- **RG-10** — Numéro unique : (+237) 681 70 11 56, soit `https://wa.me/237681701156` [C] [P].
- **RG-11** — Catégorie Sacs, texte exact de la cliente [C] : « Bonjour STELLBAGS, je suis intéressée par le sac [nom] (réf. [X]) vu sur le site. »
- **RG-12** — Catégories Porte-clés et Accessoires, « le sac » serait faux. Texte provisoire [A] (Q5) : « Bonjour STELLBAGS, je suis intéressée par la création [nom] (réf. [X]) vue sur le site. »
- **RG-13** — Si la référence manque, la parenthèse entière est retirée ; le message ne contient jamais « réf. » seul [A].
- **RG-14** — Bouton flottant, message général provisoire [A] : « Bonjour STELLBAGS, je vous écris depuis le site. »
- **RG-15** — Le site n'envoie jamais le message lui-même : c'est la visiteuse qui l'envoie.

### 6.3 Formulaires

- **RG-20** — Les demandes arrivent par e-mail [C], à l'adresse de contact du projet jiofackstella@gmail.com [P], en attendant une éventuelle adresse professionnelle (Q25).
- **RG-21** — L'objet de l'e-mail distingue un devis d'une inscription et contient le nom de la personne [A].
- **RG-22** — Les données servent uniquement à répondre à la demande [C] : jamais d'ajout automatique à une liste de diffusion.
- **RG-23** — Aucune donnée n'est confiée à une base de données tierce [P].
- **RG-24** — La protection contre les envois automatiques ne demande ni énigme ni effort à la visiteuse [A].

### 6.4 Photos

- **RG-25** — Une photo où une personne est reconnaissable exige son accord [C].
- **RG-26** — Les photos sont allégées « sans perte visible de qualité » [C] et servies en format léger, aux dimensions de la charte.
- **RG-27** — Pas de texte incrusté dans les photos, pas de fond sombre, peu d'animations et de dégradés [C].

### 6.5 Performance et compatibilité

- **RG-30** — L'accueil et la fiche produit s'affichent en moins de 3 secondes en 3G [P]. Protocole proposé [A] (Q14) : première visite sans cache navigateur, écran mobile, débit de 1,6 Mbit/s et latence de 150 ms, médiane de 3 mesures ; le plus grand élément visible du premier écran doit être affiché avant 3 secondes.
- **RG-31** — Les images sous la ligne de flottaison se chargent progressivement [C]. Pas de vidéo lourde en accueil [C].
- **RG-32** — Recette sur Android d'entrée de gamme et iPhone, avec Chrome, Safari et Samsung Internet [C].
- **RG-33** — Contrastes d'au moins 4,5:1 pour le texte courant [A], zones cliquables d'au moins 44 × 44 px, navigation possible au clavier [P].

### 6.6 Contenus et exploitation

- **RG-40** — Tout contenu de démonstration porte `DEMO` dans son titre ou son nom de fichier [P]. Une recherche de « DEMO » et de « À COMPLÉTER » ne doit rien trouver avant la mise en ligne.
- **RG-41** — Les textes de la cliente sont corrigés en orthographe et en mise en forme, « sans changer le fond » [C].
- **RG-42** — Site servi en https [C], sauvegardé automatiquement au moins une fois par semaine [C].
- **RG-43** — Le domaine, l'hébergement et tous les accès sont au nom de la cliente ou de STELLBAGS [C].
- **RG-44** — La première version doit pouvoir accueillir plus tard le paiement en ligne et une boutique sans ressaisir les produits ni changer leurs adresses [A], pour répondre au « sans tout refaire » [C].
- **RG-45** — Aucune dépendance à un outil propriétaire du développeur [C]. Tout ce qui fait tourner le site doit pouvoir être repris par un autre développeur : code versionné et lisible, extensions publiques et maintenues, aucun service hébergé par le prestataire, aucun compte à son nom. Cette règle contraint directement l'Architecte et le DevOps.

### 6.7 Textes d'interface proposés

Ces textes sont rédigés par l'analyste [A], pas par la cliente. Ils sont utilisables en
développement et à faire valider.

| Code | Situation | Texte |
|---|---|---|
| T1 | Page 404 | « Cette page n'existe pas ou n'est plus disponible. » |
| T2 | Aucun produit trouvé | « Aucune création ne correspond à votre recherche pour le moment. » |
| T3 | Devis envoyé | « Merci, votre demande a bien été envoyée. Nous vous répondrons sur WhatsApp. » |
| T4 | Inscription envoyée | « Merci, votre demande d'inscription a bien été envoyée. Nous vous contacterons sur WhatsApp pour la confirmer. » |
| T5 | Échec d'envoi | « Votre demande n'a pas pu être envoyée. Réessayez ou écrivez-nous sur WhatsApp. » |
| T6 | Aucune date de formation | « Les prochaines dates seront bientôt annoncées. Écrivez-nous sur WhatsApp pour être informée. » — **plus affiché** depuis le 19/12 : la page n'annonce pas de dates et le texte de la cliente invite déjà à écrire. Conservé au cas où des sessions seraient publiées |
| T7 | Galerie vide | « Nos réalisations arrivent bientôt. » |
| T8 | Sous les formulaires | « Vos informations servent uniquement à répondre à votre demande. » et lien vers Données personnelles |

---

## 7. Contenus et textes à fournir par la cliente

Le CDC ne fixe pas de date de remise. Les échéances ci-dessous sont proposées [A] d'après son
planning : cadrage S1, maquette S2-3, développement S4-6, contenus et tests S7, mise en ligne
S8. La date de début de S1 est inconnue (Q30).

### 7.1 Contenus que la cliente s'est engagée à fournir [C]

| Contenu | Où il sert | Fourni par | Échéance [A] | État |
|---|---|---|---|---|
| Logo (fichier) | Toutes les pages | Stella | S1 | À COMPLÉTER : fichier |
| Flyers actuels | Charte graphique | Stella | S1 | À COMPLÉTER : fichiers |
| Photos des produits, « environ 40 à 60 au départ » | Catalogue, fiches, accueil | Stella | S4 pour un premier lot, S6 pour le reste | À COMPLÉTER : photos (Q3) |
| Liste des produits : nom, prix, dimensions, couleurs | Fiches | Stella | S4 | À COMPLÉTER : liste |
| Présentation de l'atelier et histoire | L'atelier | Stella | S6 | **Fourni et validé le 19/12/2026** (version courte, trois paragraphes repris tels quels ; voir 4.8) |
| Programme et tarifs de la formation | Formation | Stella | S6 | **Fourni et validé le 19/12/2026** (texte, durée, lieu, groupe et montants ; voir 4.6) |
| Numéros, e-mail, liens des réseaux | Contact, pied de page | Stella | S4 | WhatsApp et e-mail connus ; À COMPLÉTER : réseaux et autre téléphone éventuel |

### 7.2 Contenus nécessaires mais absents de la liste de la cliente

À lui demander explicitement.

| Contenu | Où il sert | Fourni par | Échéance [A] |
|---|---|---|---|
| Référence, description, délai, caractère personnalisable de chaque produit (Q2) | Fiches | Stella | S4 |
| Grande photo d'ouverture | Accueil | Stella, choix avec le design | S2 |
| Texte sur la personnalisation et les délais de cérémonie | Catégorie Sacs | Stella | S6 |
| ~~Textes d'introduction de Sur mesure, Formation et Réalisations~~ | Pages concernées | Stella | **Tous fournis le 19/12/2026** |
| ~~Durée, matériel fourni et dates des sessions~~ | Formation | Stella | **Fourni le 19/12** : un mois / 49 heures, matériel compris. Pas de dates sur la page, par choix |
| Photos de créations portées, avec accord des personnes | Réalisations | Stella | S6 |
| Photo de Stella | L'atelier | Stella | S6 |
| Quartier, emplacement sur la carte, horaires (Q24) | Contact | Stella | S6 |
| Conditions de livraison : Yaoundé, autres villes, international (Q24) | Contact | Stella | S6 |
| Informations légales de l'entreprise et de l'hébergeur (Q27) | Mentions légales | Stella | S6 |
| Avis réels, avec prénom et ville (N2) | Accueil | Stella | Si l'option est retenue |

### 7.3 Citations de la cliente utilisables telles quelles [C]

| Usage | Citation exacte |
|---|---|
| Devise | « Créativité – Élégance – Savoir-faire » |
| Phrase d'accroche | « L'art du perlage, au service de votre style ! » |
| Bouton de la fiche produit | « Commander sur WhatsApp » |
| Message WhatsApp | « Bonjour STELLBAGS, je suis intéressée par le sac [nom] (réf. [X]) vu sur le site. » |

### 7.4 Produits de démonstration [A]

En attendant la liste de la cliente, 14 produits génériques permettent de tester tous les cas.
Leurs noms suivent le modèle `DEMO <Catégorie> NN` et leurs références `DEMO-01` à `DEMO-14`.
Exemples : `DEMO Sac 01`, `DEMO Sac de mariée 07`, `DEMO Porte-clés 10`, `DEMO Accessoire 14`. Tous
affichent le montant fictif de 99 999 FCFA, sans rapport avec les prix réels.

| Références | Catégorie | Cas à tester |
|---|---|---|
| DEMO-01 à DEMO-06 | Sacs | Complets ; 02 « à partir de » ; 03 épuisé ; 04 masqué ; 05 avec 6 photos ; 06 avec un nom très long |
| DEMO-07 à DEMO-09 | Sacs (sacs de mariée) | Complets et personnalisables ; 08 avec une seule photo |
| DEMO-10 à DEMO-13 | Porte-clés | Complets ; 11 sans champ facultatif ; 12 avec accents, apostrophe et `&` dans le nom ; 13 sans photo (photo retirée après publication) |
| DEMO-14 | Accessoires | Seul de sa catégorie : aucun produit similaire |

---

## 8. Hors périmètre

### 8.1 Exclu de la première version

- Pas de boutique en ligne : ni panier, ni paiement, ni compte client, ni stock.
- Pas de paiement Orange Money ou MTN MoMo, ni d'acompte en ligne (N3).
- Pas de commande ni de suivi de commande en ligne (N3).
- Pas de réservation ferme de place en formation : le formulaire transmet une demande.
- Pas de réponse automatique ni de robot sur WhatsApp.
- Pas de calcul automatique de devis ou de frais de livraison.
- Pas d'avis déposés directement par les visiteuses, même en N2.
- Pas de blog, de moteur de recherche interne ni de liste de favoris : non demandés dans le CDC.

### 8.2 Options à chiffrer à part, non développées sans accord

- Avis clientes, liste WhatsApp ou e-mail, version anglaise (N2).
- Remise au propre du logo, séance photo des produits.
- Contrat de maintenance mensuel.

### 8.3 Prestations du projet qui ne sont pas des fonctions du site

La cliente les attend, mais elles ne relèvent pas des agents de développement :
- séance de prise en main d'au moins 1 h 30 et guide écrit ou vidéo ;
- correction gratuite des erreurs pendant au moins 3 mois ;
- liste écrite des frais annuels et de leurs dates de renouvellement ;
- remise des fichiers sources du design, c'est-à-dire des maquettes (CDC, section 9) ;
- remise au propre du logo, si l'option est commandée (CDC, sections 6 et 9) ;
- ACTION HUMAINE REQUISE : achat du domaine et de l'hébergement au nom de la cliente ;
- ACTION HUMAINE REQUISE : création ou mise à jour de la fiche Google Business Profile ;
- ACTION HUMAINE REQUISE : création de l'adresse e-mail professionnelle, si retenue.

---

## 9. À COMPLÉTER : questions ouvertes

La colonne « En attendant » donne l'hypothèse de travail. Elle évite de bloquer les agents,
mais ne vaut pas validation.

### 9.1 À trancher en priorité : effet sur l'architecture

| N° | Question ou contradiction | En attendant |
|---|---|---|
| Q1 | Le CDC ne donne aucun slug. Ceux de la section 3 conviennent-ils ? Les changer après la mise en ligne casserait les liens partagés. | Slugs de la section 3 |
| Q2 | La fiche demande référence, description, délai et « personnalisable », mais la liste que la cliente fournira ne contient que nom, prix, dimensions et couleurs. Qui crée les références, et sous quelle forme ? | Référence saisie à la main, unique |
| Q3 | **Tranchée le 18/12/2026 : 40 à 60 PRODUITS**, et non 40 à 60 photos. À 3 à 6 photos chacun, cela représente 120 à 360 photos à fournir, bien plus que ce que la liste de la cliente laissait croire. Le catalogue fait donc 4 à 5 pages de 12. | Décision appliquée |
| Q4 | **Tranchée le 18/12/2026.** La question posée par la cliente n'était pas celle de deux catégories, mais celle des **coloris** : un même modèle de sac décliné en plusieurs couleurs. Décision : **un produit par coloris**, et une seule catégorie par produit. Un produit à plusieurs couleurs rendrait le filtre menteur, puisque la photo affichée ne correspondrait pas à la couleur choisie. Un bouton « Dupliquer » dans l'administration évite à la gérante de ressaisir une fiche entière. | Décision appliquée |
| Q5 | Le message type dit « le sac [nom] », ce qui est faux pour un porte-clés ou un collier. Autre risque : « le sac Sac… » si le nom commence par « Sac ». Enfin, « intéressée » suppose une femme. Quels textes retenir ? | RG-11 et RG-12 ; éviter « Sac » en tête du nom |
| Q6 | ~~Liste des couleurs du filtre~~ **Close le 20/12/2026** : le filtre par couleur et la taxonomie ont été retirés à la demande de Dakris. Plus de liste à fournir. | Sans objet |
| Q7 | Le CDC demande « épuisé », alors que le projet exclut la gestion de stock. Une mention manuelle suffit-elle ? Peut-on encore demander un produit épuisé, par exemple pour le refaire ? | Mention manuelle, bouton WhatsApp actif |
| Q8 | Quels champs pour l'inscription à la formation ? Le CDC ne les détaille pas. Faut-il limiter les places ou signaler une session complète ? | Champs du 5.5, sans gestion des places |
| Q9 | Quelle taille et combien de photos d'inspiration ? Faut-il garder sur le site une copie des demandes, au cas où un e-mail se perdrait, et combien de temps ? Le projet prévoit l'envoi par e-mail uniquement. | 1 photo, 8 Mo, aucune copie conservée sur le site |
| Q10 | Les avis figurent dans le contenu de l'accueil (CDC, section 4), mais sont en niveau 2 (section 5). Faut-il les inclure dès la première version ? | Niveau 2 : bloc absent |
| Q11 | La « page dédiée cérémonie » (CDC, section 3) n'existe pas dans le plan des six rubriques. Depuis le retrait de la catégorie Cérémonie (20/12/2026), la page de la catégorie Sacs, enrichie d'un texte sur la cérémonie, suffit-elle ? | Catégorie Sacs enrichie (voir 4.3) |
| Q12 | La rubrique « commandes en gros / cadeaux » (section 3) n'est pas au menu ; la section 4 la place dans « Sur mesure et cadeaux ». Le plan, lui, écrit « Sur mesure ». Un bloc suffit-il, et quel libellé choisir ? | Bloc dans la rubrique, libellé « Sur mesure » |
| Q13 | La cliente veut un titre à empattements, une écriture manuscrite et un texte courant très lisible. Le projet limite à deux graisses de police web. Comment répartir ? | À trancher dans `docs/charte.md`, dans la limite de deux graisses |
| Q14 | La cliente vise moins de 3 s pour l'accueil en « 3G/4G moyenne ». `CLAUDE.md` l'étend à la fiche produit, en 3G. Le protocole de mesure RG-30 est-il accepté ? | Règle la plus stricte : RG-30 |
| Q15 | Les statistiques et la carte Google peuvent déposer des traceurs et transmettre des données à des tiers. Faut-il un bandeau de consentement ? Vérification juridique nécessaire. | Privilégier une mesure sans traceur ; carte chargée seulement sur action de la visiteuse |

### 9.2 Autres contradictions et ambiguïtés

| N° | Question ou contradiction | En attendant |
|---|---|---|
| Q16 | L'accueil doit montrer « une grande photo forte et le slogan », mais la cliente refuse trop de texte sur les photos. Par ailleurs, « le slogan » désigne-t-il la devise ou la phrase d'accroche ? | Phrase d'accroche, placée hors de la photo |
| Q17 | Comment définir une « nouveauté » : par date, ou choisie par la gérante ? | Les 4 produits les plus récents |
| Q18 | Les données doivent servir « uniquement à répondre aux demandes », mais l'option N2 de liste de diffusion sert à annoncer des nouveautés. | Accord distinct obligatoire si l'option est retenue |
| Q19 | La version anglaise est souhaitée en N2, alors que `CLAUDE.md` impose le français pour tous les contenus visibles. La règle serait à modifier si l'option est retenue. Qui traduirait ? | Français seul |
| Q20 | Le CDC réserve 500 000 à 800 000 FCFA au niveau 1, hors frais annuels. `CLAUDE.md` parle de « budget projet » sans cette précision. | Lecture du CDC |
| Q21 | L'accueil doit montrer « les 4 gammes », mais le tableau des gammes (CDC, section 1) en compte cinq avec la formation. Depuis le 20/12/2026, il n'y a plus que trois catégories. | 3 catégories, et formation dans son encart |
| Q22 | Faut-il afficher les prix en euros pour la diaspora ? | FCFA seulement |
| Q23 | Quels champs du devis sont obligatoires ? Le CDC ne le précise pas. Faut-il ajouter un e-mail, utile à la diaspora et aux entreprises ? | Tableau du 5.4, sans e-mail |

### 9.3 Informations à obtenir

| N° | Information manquante |
|---|---|
| Q24 | À COMPLÉTER : quartier, emplacement exact, horaires, conditions, tarifs et délais de livraison. L'adresse précise peut-elle être publiée, ou reçoit-on sur rendez-vous ? |
| Q25 | À COMPLÉTER : nom de domaine (stellbags.com et stellbags.cm sont cités comme exemples), hébergeur, adresse e-mail professionnelle éventuelle. |
| Q26 | À COMPLÉTER : adresses des comptes Facebook, Instagram et TikTok, « selon mes comptes ». |
| Q27 | À COMPLÉTER : statut et immatriculation de l'entreprise, responsable de publication, hébergeur, durée de conservation des données. Droit applicable, au Cameroun et pour les visiteuses d'Europe : à vérifier par un juriste. |
| Q28 | À COMPLÉTER : cibles chiffrées des indicateurs et niveau actuel (messages et inscriptions par mois). |
| Q29 | Les photos réelles arriveront plus tard : on reste sur les produits de démonstration du 7.4 (confirmé le 18/12/2026). La liste de démonstration convient-elle en l'état ? |
| Q30 | À COMPLÉTER : date de début de S1 et date limite liée à la saison des mariages. Le CDC indique seulement « 8 semaines environ ». |
| Q31 | Sous quelle forme la cliente recueille-t-elle l'accord des personnes photographiées (écrit, message WhatsApp) ? Cas particulier des enfants à prévoir. |
| Q32 | ~~Tarif identique en ligne et en présentiel ?~~ **Répondu le 19/12 : oui, le tarif est le même.** |
| Q33 | ~~Formation en ligne : matériel, durée, groupe, frais de déplacement~~ **Close le 19/12.** Matériel compris dans les 70 000 FCFA ; un mois et 49 heures à distance aussi ; **plafond de 15 personnes valable en ligne** ; déplacement à la charge de l'atelier s'il organise, à la charge de l'association si c'est elle, selon accord. Déroulé à distance décrit sur la page. Voir 4.6. |
