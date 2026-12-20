# Charte graphique et gabarit d'image — STELLBAGS

> Document produit par l'**Agent UX/UI**. La section 3, le gabarit d'image du catalogue,
> est **figée** : c'est elle qui dit à Stella comment cadrer ses produits. Elle ne doit plus
> bouger après la séance photo, sinon il faut tout recadrer.

- **Version** : 0.3
- **Dernière mise à jour** : 20/12/2026
- **Statut** : rédigé
- **Sources** : cahier des charges section 6, `docs/specifications.md` v0.3, `CLAUDE.md`
- **Maquettes qui appliquent cette charte** : `maquettes/`

**Ce que la cliente a demandé** [C] : une ambiance **chic, chaleureuse et féminine**, comme
ses flyers, sans être chargée. « Ce sont les perles qui doivent briller, pas les
décorations. » Couleurs crème et ivoire, doré, brun chocolat pour les titres. Le blanc nacré
des perles doit ressortir sur fond clair. Elle ne veut **pas** : trop de dégradés,
d'animations ou de texte sur les photos, de fond sombre, ni un site qui ressemble à un
modèle tout fait.

---

## 1. Palette

### 1.1 Couleurs

| Rôle | Nom technique | Code | Usage |
|---|---|---|---|
| Fond de page | `--stb-creme` | `#F8F2E9` | Fond de toutes les pages. Choisi le 19/12/2026 |
| Surface | `--stb-ivoire` | `#FFFDF9` | Cartes produit, encarts, champs de formulaire |
| Titres | `--stb-chocolat` | `#3B2A20` | Titres, logo en texte |
| Texte courant | `--stb-texte` | `#4A3A30` | Paragraphes, libellés |
| Texte secondaire | `--stb-texte-doux` | `#6E5C50` | Légendes, mentions, références |
| Doré décoratif | `--stb-dore` | `#B88A2E` | Filets, séparateurs, bordure active. **Jamais de texte** |
| Doré lisible | `--stb-dore-fonce` | `#8A6515` | Liens, prix, petit texte accentué |
| Bordure | `--stb-bordure` | `#E6DCCB` | Contours de cartes et de champs |
| WhatsApp, fond de bouton | `--stb-whatsapp` | `#0E7C6B` | Fond des boutons WhatsApp, texte blanc dessus |
| WhatsApp, décor | `--stb-whatsapp-vif` | `#25D366` | Icône seule, jamais sous du texte |
| Épuisé | `--stb-alerte` | `#9B2C2C` | Mention « Épuisé », messages d'erreur |
| Blanc | `--stb-blanc` | `#FFFFFF` | Texte sur fond WhatsApp |

**Le fond de page a été choisi le 19/12/2026 parmi trois propositions**, comparées dans
`maquettes/fond-propositions.html` : A `#FBF7F1` (l'ancien, presque blanc), **B `#F8F2E9`
retenu**, C `#F4ECE0` (sable, écarté parce qu'il mettait le doré à 4,5:1, tout juste au
seuil). Contrastes mesurés sur le fond retenu : texte courant **9,7:1**, texte secondaire
**5,7:1**, titres **12,3:1**, doré lisible **4,8:1**, mention Épuisé **6,8:1**. Tout passe le
seuil de 4,5:1.

**Règle à garder : le fond de page doit rester plus clair que le beige des photos produit**
`#EDE4D6`. En dessous, les photos se fondraient dans la page et il faudrait refaire toutes
les prises de vue.

### 1.2 Contrastes mesurés

RG-33 demande au moins **4,5:1** pour le texte courant. Chaque paire a été calculée, pas
estimée :

| Paire | Rapport | Verdict |
|---|---|---|
| `--stb-texte` sur `--stb-creme` | 8,9:1 | Largement conforme |
| `--stb-chocolat` sur `--stb-creme` | 11,2:1 | Conforme |
| `--stb-texte-doux` sur `--stb-creme` | 5,4:1 | Conforme |
| `--stb-dore-fonce` sur `--stb-creme` | 4,9:1 | Conforme, de justesse : à ne pas éclaircir |
| `--stb-blanc` sur `--stb-whatsapp` | 5,2:1 | Conforme |
| `--stb-alerte` sur `--stb-creme` | 7,1:1 | Conforme |
| `--stb-dore` sur `--stb-creme` | **2,9:1** | **Non conforme. Décoration uniquement.** |

La dernière ligne est la règle à retenir : le doré du cahier des charges est trop clair pour
porter du texte. On le garde pour les filets et les bordures, et on écrit avec
`--stb-dore-fonce`, qui en est la version lisible.

### 1.3 Ce qu'on n'utilise pas

Aucun fond sombre, aucun dégradé sauf le voile léger sous le titre de la photo d'ouverture,
aucune couleur hors de ce tableau. Si un besoin apparaît, il se discute ici d'abord.

---

### 1.4 Les logos (19/12/2026)

Le logo de la cliente est un emblème carré très détaillé : anneau doré, sac en perles,
silhouette au chapeau. Superbe en grand, **illisible dans une barre de 57 px de haut** si on
l'y met tel quel. Il sert donc à deux tailles, avec deux fichiers.

| Usage | Fichier | Où il sert | État |
|---|---|---|---|
| **Emblème**, 96 px carré | `images/logo-marque.png`, `img/logo-marque.png` dans le thème | Barre du haut de toutes les pages, à gauche du nom. Sert aussi d'icône d'onglet | **Livré** |
| **Logo en grand**, 480 px carré | `images/logo-stellbags.png`, `img/logo-stellbags.png` dans le thème | Grand sur l'accueil | **Livré** |
| **Dessin de secours**, SVG | `img/logo-stellbags.svg` dans le thème | Rien, tant que l'emblème est là | Conservé comme filet |

Dans la barre du haut, l'emblème est **décoratif** (`alt` vide) : le mot STELLBAGS à côté est
du vrai texte, en capitales serif `#5A3E2B`, et reste lisible même si l'image ne charge pas.
L'emblème s'affiche à 32 px sur téléphone, 40 px à partir de 900 px, mais le fichier fait
96 px : il reste net sur les écrans fins.

**Écriture du nom, proposition A, choisie par la cliente le 19/12.** Cormorant Garamond 600,
corps 1,5 rem sur téléphone et 1,75 rem à partir de 900 px, interlettrage 0,08 em. Le mot est
écrit **en une seule couleur**, le brun `#3B2A20` (12,3:1 sur le fond de page). **STELLBAGS
s'écrit d'un seul tenant** : deux essais de bicolore ont été écartés le 19/12, l'un qui
colorait BAGS en entier et faisait lire le nom en deux mots, l'autre qui ne dorait que la
dernière lettre. Le nom est du texte simple, sans balise à l'intérieur ni espace : il se
copie d'un bloc. Deux autres propositions avaient été comparées
dans `maquettes/logo-propositions.html`, qui reste comme trace : B capitales très espacées,
C initiale S agrandie. Dans le thème, c'est `stellbags_nom_logo()` qui met BAGS en doré, et
qui affiche le nom d'un seul tenant si le nom du site ne contient pas « bags ».

L'emblème a été détouré (le fichier d'origine avait un halo de découpe autour) puis son
contraste a été relevé pour la petite taille. **À 32 px, le chapeau et la silhouette ne se
voient plus** : il reste un anneau doré autour d'un sac clair. C'est assumé, c'est le propre
d'un emblème réduit, et le nom écrit à côté porte la reconnaissance.

## 2. Typographie

### 2.1 Les trois rôles, deux fichiers téléchargés

La cliente veut trois choses : un titre à empattements pour « STELLBAGS », une écriture
manuscrite pour les phrases d'accroche, et un texte courant très lisible. `CLAUDE.md` limite
à deux graisses de police web pour tenir les 3 secondes en 3G (Q13).

**Solution retenue : deux fichiers téléchargés, et le texte courant gratuit.**

| Rôle | Police | Graisse | Poids du fichier | Téléchargé |
|---|---|---|---|---|
| Titres et logo | **Cormorant Garamond** | 600 | 23 Ko en WOFF2 | oui |
| Phrase d'accroche | **Dancing Script** | 600 | 26 Ko en WOFF2 | oui |
| Texte courant | pile système | 400 et 600 | 0 Ko | **non** |

**Les deux fichiers sont en place depuis le 19/12/2026**, sous-ensemble latin, licence SIL
Open Font License, hébergés avec le site et non chez Google. Ils sont dans
`themes/stellbags/fonts/` et dans `maquettes/fonts/`. Le thème ne déclare une police que si
son fichier est là, donc le site reste lisible même si l'un disparaît.

La pile système est : `-apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`.
Elle utilise la police déjà installée sur le téléphone, ce qui veut dire zéro
téléchargement, zéro attente et un texte parfaitement lisible. C'est le meilleur échange
possible sur ce budget : la cliente obtient ses trois styles, et on ne paie que deux
fichiers.

### 2.2 Règles d'emploi

- **Cormorant Garamond** : titres de page, titres de section, nom des produits, logo.
- **Dancing Script** : uniquement la phrase d'accroche « L'art du perlage, au service de
  votre style ! » et les deux ou trois accroches courtes de l'accueil. Jamais pour un
  paragraphe, jamais sous 24 px, jamais pour un bouton ou un libellé de formulaire.
- **Pile système** : tout le reste, y compris les boutons et les formulaires.

### 2.3 Chargement

Polices **hébergées sur le site**, pas chez un tiers : cela évite une requête externe, un
temps de connexion supplémentaire en 3G, et le dépôt de données chez un tiers (Q15).

```
@font-face { font-display: swap; }   /* le texte s'affiche tout de suite, dans la pile système */
<link rel="preload" as="font" type="font/woff2" crossorigin>   /* sur les deux fichiers */
```

### 2.4 Échelle

Base de 16 px sur téléphone. Les tailles en `rem`.

| Rôle | Téléphone (360 px) | Ordinateur (≥ 900 px) | Hauteur de ligne |
|---|---|---|---|
| Titre de page | 28 px | 40 px | 1,2 |
| Titre de section | 22 px | 28 px | 1,25 |
| Nom de produit sur une carte | 16 px | 17 px | 1,3 |
| Texte courant | 16 px | 17 px | 1,6 |
| Mention, légende, référence | 14 px | 14 px | 1,4 |
| Phrase d'accroche | 26 px | 38 px | 1,3 |

Jamais en dessous de 14 px : sur un téléphone en plein soleil, c'est déjà la limite.

---

## 3. Gabarit d'image du catalogue — **figé**

C'est la section à envoyer à Stella avant qu'elle photographie quoi que ce soit.

### 3.1 Le gabarit

| Élément | Valeur | Pourquoi |
|---|---|---|
| **Ratio** | **4:5** (portrait) | Compromis entre un sac, qui est vertical, et un porte-clés, qui est presque carré. Plus haut, la grille deviendrait interminable à faire défiler sur téléphone. |
| **Fichier source demandé** | **1600 × 2000 px minimum**, JPEG, 5 Mo maximum | Un téléphone récent le fournit sans réglage particulier. Au-delà, l'envoi devient pénible en 3G. |
| **Format servi** | WebP | Exigence du CDC et de `CLAUDE.md` |
| **Fond** | **Uni, beige sable clair, `#EDE4D6`**, identique sur toutes les photos | Le CDC demande que le blanc nacré des perles ressorte sur fond clair. Sur du blanc pur, une perle blanche disparaît ; sur ce beige, elle ressort. |
| **Cadrage** | Produit centré, occupant **75 à 85 % de la hauteur**, au moins **8 % de marge** sur chaque bord | La marge est ce qui permet au site de recadrer en carré ou en bannière sans couper le produit. |
| **Lumière** | Lumière du jour indirecte, près d'une fenêtre, pas de flash, pas d'ombre dure | Le flash écrase les reflets des perles, qui sont justement le sujet |
| **Interdits** | Aucun texte, aucun filigrane, aucun logo incrusté, aucun objet parasite dans le cadre | CDC : « pas de texte sur les photos » [C] |
| **Orientation** | Téléphone tenu **à la verticale**, toujours | Une photo horizontale perd 40 % de sa surface au recadrage |

### 3.2 Les cinq tailles servies par le site

Ces valeurs sont à reporter telles quelles dans `docs/architecture.md` section 9.2.

| Nom technique | Usage | Dimensions | Recadrage | Poids visé |
|---|---|---|---|---|
| `stb-carte` | Carte du catalogue et de l'accueil | **640 × 800** | oui, 4:5 | 40 Ko |
| `stb-fiche` | Photo principale de la fiche produit | **1000 × 1250** | oui, 4:5 | 80 Ko |
| `stb-miniature` | Miniatures sous la photo de la fiche | **160 × 200** | oui, 4:5 | 8 Ko |
| `stb-galerie` | Galerie Réalisations | **800 × 1000** | oui, 4:5 | 60 Ko |
| `stb-partage` | Aperçu WhatsApp et Facebook | **1200 × 630** | oui, bannière | 100 Ko |

`stb-partage` est la seule taille qui ne soit pas en 4:5 : c'est le format qu'attendent les
aperçus de partage. C'est pour elle que la marge de 8 % du cadrage est obligatoire : sans
marge, le produit se fait couper en haut et en bas dans l'aperçu WhatsApp.

### 3.3 Photo d'ouverture de l'accueil

Elle ne suit pas le gabarit du catalogue : c'est une photo d'ambiance, pas un produit.

| Élément | Valeur |
|---|---|
| Ratio | **4:5 partout** (19/12/2026). Depuis que l'accueil est en deux colonnes, la photo occupe une demi-largeur : un recadrage 16:9 y deviendrait une bande trop fine |
| Source demandée | 2400 × 3000 px minimum |
| Servi | 1200 px de large au maximum, WebP, 120 Ko visés |
| Contenu | Une création portée ou mise en scène, sur fond clair |
| Texte | **Aucun texte incrusté.** Le slogan est écrit en HTML par-dessus, ce qui le rend lisible par Google et redimensionnable |

### 3.3 bis Le bloc d'accueil (19/12/2026)

Demandé par la cliente : un mot de bienvenue à côté de la photo, pas en dessous.

| Élément | Valeur |
|---|---|
| Sur téléphone | La photo, puis le texte, l'un sous l'autre. C'est l'ordre du code |
| À partir de 900 px | Deux colonnes : **le texte à gauche, la photo à droite**. C'est la grille qui déplace la photo, le code ne change pas |
| Contenu du texte | Le logo **et la devise collée dessous** (bloc `.stb-marque`), puis la phrase d'accroche, un titre court, deux phrases d'accueil, le bouton vers les Créations |
| Place de la devise (20/12) | Centrée juste sous le logo, jamais sur la même ligne que lui, jamais dans la barre du haut |
| Modifiable par la gérante | Oui, réglage **Message d'accueil** dans l'administration. Vide, le bloc ne s'affiche pas |

Texte retenu le 20/12 (version A, choisie par Dakris), **à faire valider par la cliente**.
Titre : « Un savoir-faire, perle après perle ». Texte : « Chez STELLBAGS, chaque pièce naît
d'un geste patient. Les perles sont choisies une à une, puis assemblées à la main, dans notre
atelier de Yaoundé. Aucune création ne ressemble à une autre, et la vôtre peut être pensée
pour vous seule. Parcourez la collection, puis écrivez-nous. » Aucun chiffre, aucune
ancienneté autre que la fondation en 2026, aucune promesse de délai. Ce texte est de
l'équipe, pas de la cliente : il peut être réécrit. La version du 19/12 (« Vous êtes chez
STELLBAGS… ») est écartée.

### 3.4 Ce que Stella doit retenir en une phrase

Téléphone à la verticale, produit au centre sur un fond beige clair uni, de la lumière de
fenêtre, de la marge tout autour, et jamais de texte sur la photo.

---

## 4. Espacements, rayons, ombres

### 4.1 Échelle d'espacement

Base de 4 px. Aucune valeur en dehors de cette liste.

| Nom | Valeur |
|---|---|
| `--stb-e1` | 4 px |
| `--stb-e2` | 8 px |
| `--stb-e3` | 12 px |
| `--stb-e4` | 16 px |
| `--stb-e5` | 24 px |
| `--stb-e6` | 32 px |
| `--stb-e7` | 48 px |
| `--stb-e8` | 64 px |

Marge latérale de page : 16 px sur téléphone, 24 px à partir de 600 px, puis une largeur
maximale de contenu de 1120 px, centrée.

### 4.2 Rayons

| Nom | Valeur | Usage |
|---|---|---|
| `--stb-r1` | 4 px | Champs de formulaire, petites étiquettes |
| `--stb-r2` | 8 px | Cartes produit, encarts, images |
| `--stb-r3` | 999 px | Boutons WhatsApp, puces de filtre |

### 4.3 Ombres

Une seule, très discrète. La cliente ne veut pas d'effets.

```
--stb-ombre: 0 1px 3px rgba(59, 42, 32, 0.08);
```

Les cartes se distinguent par leur bordure `--stb-bordure` et leur fond ivoire, pas par une
ombre portée.

### 4.4 Animations

Transitions de 150 ms sur la couleur et la bordure au survol et au focus. Rien d'autre :
aucun défilement animé, aucune apparition progressive, aucun carrousel. `CLAUDE.md` et le
CDC sont d'accord là-dessus, et c'est aussi ce qui coûte le moins cher en 3G.

Tout est désactivé si le téléphone demande moins d'animations :

```
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
```

---

## 5. Composants d'interface

Classes en BEM, préfixées `stb-`, comme l'impose `CLAUDE.md` section 6.

| Composant | Classe | Points de vigilance |
|---|---|---|
| En-tête | `stb-entete` | Logo à gauche, bouton de menu à droite, 56 px de haut sur téléphone. **Collé en haut au défilement** (19/12/2026), hauteur dans `--stb-entete-h`. **Emblème** `images/logo-marque.png` suivi du nom en écriture A (STELL brun, BAGS doré) : emblème 32 px sur téléphone, 40 px à partir de 900 px |
| Menu | `stb-menu` | « Accueil » puis les six rubriques, dans l'ordre (19/12/2026). Rubrique active marquée par un **filet doré sous le texte et une graisse plus forte**, pas seulement par la couleur (US-01) |
| Bouton principal | `stb-btn` | 48 px de haut, 16 px de texte |
| Bouton WhatsApp | `stb-btn--whatsapp` | Fond `--stb-whatsapp`, texte blanc, icône à gauche. L'élément le plus visible d'une fiche produit |
| Bouton WhatsApp flottant | `stb-flottant` | En bas à droite, 56 × 56 px, à 16 px des bords, au-dessus de tout sauf des boutons d'envoi |
| Carte produit | `stb-carte` | Photo en 4:5, nom, prix, étiquette « Épuisé » le cas échéant. **Toute la carte est cliquable** |
| Étiquette | `stb-etiquette` | « Épuisé » en `--stb-alerte`, « Personnalisable » en `--stb-dore-fonce` |
| Filtres | `stb-filtres` | Formulaire en méthode GET, fonctionne sans JavaScript |
| Puce de filtre actif | `stb-puce` | Avec une croix de 44 × 44 px pour la retirer |
| Grille | `stb-grille` | 2 colonnes à 360 px, 3 à 600 px, 4 à 900 px |
| Formulaire | `stb-form` | Libellé **au-dessus** du champ, jamais à l'intérieur. Erreur sous le champ, en texte, pas seulement en rouge |
| Pied de page | `stb-pied` | Réseaux, mentions légales, données personnelles, WhatsApp, e-mail |

### 5.1 Le bouton WhatsApp flottant et la règle de recouvrement

US-02 demande que le bouton flottant ne recouvre ni le bouton « Commander sur WhatsApp », ni
un bouton d'envoi de formulaire. La solution retenue, sans JavaScript : toute page qui
contient un bouton d'envoi réserve en bas une zone vide de 88 px, et le bouton flottant est
placé dedans. Classe `stb-page--avec-action`.

---

## 6. Accessibilité

| Règle | Valeur | Source |
|---|---|---|
| Contraste du texte courant | 4,5:1 minimum, vérifié en section 1.2 | RG-33 |
| Zones cliquables | 44 × 44 px minimum, y compris les croix de filtre | RG-33 |
| Focus clavier | Contour de 2 px en `--stb-dore-fonce`, décalé de 2 px. **Jamais supprimé** | RG-33 |
| Lien d'évitement | « Aller au contenu » en premier élément de chaque page | US-01 |
| Information par la couleur | Jamais seule : « Épuisé » est écrit en toutes lettres, la rubrique active a un filet | US-01, US-33 |
| Texte alternatif | Réel sur chaque image porteuse de sens, vide sur les images décoratives | US-110 |
| Langue | `lang="fr"` sur chaque page | US-110 |
| Agrandissement des photos | Se ferme à la touche Échap et au clic en dehors | US-30 |

---

## 7. Grille et points de rupture

**Mobile-first strict** : on écrit d'abord le style du téléphone à 360 px, puis on élargit
avec `@media (min-width: …)`. Aucune règle `max-width`.

| Point de rupture | Largeur | Ce qui change |
|---|---|---|
| base | 360 px | 1 colonne, grille produits à 2 colonnes, menu replié |
| `--stb-bp1` | 600 px | Grille produits à 3 colonnes, marges à 24 px |
| `--stb-bp2` | 900 px | Menu déplié en ligne, grille à 4 colonnes, fiche produit en deux colonnes |
| `--stb-bp3` | 1200 px | Contenu bloqué à 1120 px, centré. Écart du menu remis à 24 px |

Aucune page ne doit défiler horizontalement à 360 px. C'est le premier test de recette.

---

## 8. À COMPLÉTER

| Quoi | Qui | Renvoi |
|---|---|---|
| Fichier du logo, et sa remise au propre si l'image est de basse qualité | Stella | CDC section 6 |
| Les flyers actuels, pour vérifier que la palette correspond vraiment à son ambiance | Stella | CDC section 6 |
| Confirmation du fond beige `#EDE4D6` après un essai sur deux ou trois vrais produits | Stella | section 3.1 |
| Photo d'ouverture de l'accueil | Stella | spécifications 7.2 |
| Validation des deux polices sur un rendu réel | Stella | Q13 |
