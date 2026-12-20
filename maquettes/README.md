# Maquettes STELLBAGS

Maquettes HTML/CSS statiques, écrites à la main, sans framework. Elles appliquent
`docs/charte.md` v0.2 et l'arborescence de `docs/specifications.md` v0.3.

**Ce ne sont pas des pages WordPress.** Elles servent de référence visuelle et de
contrat d'intégration pour l'Agent Front-end : chaque classe `stb-` utilisée ici est
celle qu'il doit retrouver dans le thème.

## Comment les regarder

Ouvrez `index.html` dans un navigateur. Aucun serveur n'est nécessaire.
Pour juger le rendu réel, réduisez la fenêtre à **360 px de large** : c'est l'écran
de référence du projet.

## Les pages

| Fichier | Ce qu'elle montre |
|---|---|
| `index.html` | Accueil : ouverture, 4 gammes, nouveautés, encart formation |
| `creations.html` | Catalogue complet, filtres, pagination à 12 produits |
| `creations-sacs.html`, `creations-porte-cles.html`, `creations-accessoires.html` | Les trois pages de catégorie. Sacs porte en plus le texte personnalisation et délais, et les sacs de mariée depuis le 20/12/2026 |
| `creations-aucun-resultat.html` | Filtre sans résultat : texte T2 et portes de sortie |
| `produit.html` | Fiche complète (DEMO-01) |
| `produit-demo-02.html` | Prix « à partir de » |
| `produit-demo-03.html` | Produit épuisé : mention écrite, bouton WhatsApp toujours actif |
| `produit-demo-05.html` | Six photos : le maximum autorisé |
| `produit-demo-06.html` | Nom très long : vérifie que la carte et la fiche ne cassent pas |
| `produit-demo-07.html`, `produit-demo-09.html` | Produits personnalisables |
| `produit-demo-08.html` | Une seule photo : aucune miniature inutile |
| `produit-demo-10.html` | Porte-clés : message WhatsApp en « la création », pas « le sac » |
| `produit-demo-11.html` | Tous les champs facultatifs vides : aucun libellé orphelin |
| `produit-demo-12.html` | Accents, apostrophe et `&` dans le nom, jusque dans le lien WhatsApp |
| `produit-demo-13.html` | Produit sans photo : visuel neutre, jamais d'image cassée |
| `produit-demo-14.html` | Seul de sa catégorie : le bloc « créations similaires » disparaît |
| `sur-mesure.html` | Étapes, commandes en gros, formulaire de devis, états envoyé et échec |
| `formation.html` | Niveaux, aucune date à venir, formulaire d'inscription |
| `realisations.html` | Galerie |
| `atelier.html` | Histoire, photo, savoir-faire, engagements |
| `contact.html` | Coordonnées, aperçu de carte, horaires, livraison |
| `404.html` | Page introuvable |
| `mentions-legales.html`, `donnees-personnelles.html` | Pages légales |

Soit 28 pages. Le produit **DEMO-04 est masqué** : il n'apparaît volontairement nulle part,
ni au catalogue, ni dans les nouveautés, ni dans les créations similaires.

## Ce qui est volontairement de la démonstration

- Les produits s'appellent `DEMO <Catégorie> NN`, leurs références vont de `DEMO-01`
  à `DEMO-14`, et ils affichent tous 99 999 FCFA. Aucun prix réel.
- Les images sont des SVG gris, **aux dimensions exactes du gabarit** de la charte :
  on voit donc la vraie forme de la grille avant la séance photo.
- Chaque page porte un bandeau jaune rappelant qu'elle ne doit pas partir en ligne.
- Les textes de la cliente sont remplacés par `À COMPLÉTER`.

## Ce qui est déjà vrai et ne doit pas changer

- Le numéro WhatsApp et le format des liens : `https://wa.me/237681701156?text=…`
- Les trois messages pré-remplis (sacs et cérémonie, porte-clés et accessoires,
  bouton flottant).
- Le texte exact du bouton : « Commander sur WhatsApp ».
- Les six rubriques du menu et les quatre catégories.

## Points techniques volontaires

- **Aucun JavaScript.** Le menu se replie avec `details`/`summary`, les filtres sont un
  formulaire en méthode GET. Tout fonctionne JavaScript désactivé.
- **Mobile-first strict** : aucune règle `max-width`, uniquement des `min-width`.
- Le bouton WhatsApp flottant ne recouvre aucun bouton d'envoi : les pages qui en ont un
  portent la classe `stb-page--avec-action`, qui réserve 88 px en bas.
- Les croix de filtre font bien 44 × 44 px.
- Le focus clavier est visible partout et n'est jamais supprimé.
