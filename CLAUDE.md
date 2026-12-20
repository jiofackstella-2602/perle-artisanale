# STELLBAGS — règles permanentes du projet

Ce fichier est lu automatiquement par Claude Code à chaque session, dans ce dossier
et dans tous ses sous-dossiers. Tout ce qui est écrit ici s'applique à Claude et à
tous les sous-agents, sauf indication contraire dans leur propre fiche.

## 1. Le projet en bref

Site vitrine de **STELLBAGS**, atelier de perlage à Yaoundé (Cameroun), dirigé par
Stella Gueguimene Jiofack. L'atelier fabrique des sacs en perles, des sacs de mariée,
des porte-clés et des accessoires, et donne des formations au perlage.

- **Objectif du site** : montrer le savoir-faire et déclencher une prise de contact
  par WhatsApp. **Ce n'est pas une boutique en ligne** : pas de panier, pas de
  paiement, pas de compte client, pas de gestion de stock.
- **Parcours clé** : page d'accueil → catalogue → fiche produit → bouton WhatsApp
  avec un message pré-rempli contenant le nom du produit.
- **Numéro WhatsApp** : (+237) 681 70 11 56 → format lien : `https://wa.me/237681701156`
- **E-mail de contact** : jiofackstella@gmail.com
- **Structure** : 6 rubriques, 4 catégories de produits (voir `docs/specifications.md`
  dès qu'il est rempli ; ne pas inventer la liste avant).
- **Public** : clientes au Cameroun et dans la diaspora, majoritairement sur
  téléphone Android, en connexion 3G/4G parfois faible.
- **Langue de tous les contenus visibles** : français. Le code (noms de variables,
  de fonctions, de classes CSS, de fichiers) est en anglais ou en français sans
  accent, mais jamais un mélange des deux au sein d'un même fichier.

## 2. Stack imposée — ne pas la rediscuter

Décision prise et validée. Un agent qui propose autre chose sort du périmètre.

- **WordPress** sur un **hébergement mutualisé**, parce que Stella doit pouvoir
  gérer ses produits seule depuis son téléphone et rester propriétaire du site.
- **Thème autonome léger**, écrit à la main, dans
  `wordpress/wp-content/themes/stellbags/`. Décision de la direction de projet du
  18/12/2026 : pas de thème enfant, parce qu'un thème parent nous ferait charger sa
  feuille de style entière et dépendre de ses mises à jour, ce qui coûte directement
  sur le budget de 3 secondes en 3G. Voir `docs/architecture.md` section 1.3.
  Pas de constructeur de pages
  (pas d'Elementor, Divi, WPBakery…). Pas de framework CSS lourd.
- **Custom Post Type** `produit` + taxonomie **catégorie de produit** (trois termes : Sacs, Porte-clés, Accessoires). La taxonomie **couleur** et la catégorie **Cérémonie** ont été retirées le 20/12/2026 à la demande de Dakris : ne pas les réintroduire.
- **Formulaires** : envoi par e-mail uniquement, pas de base de données tierce.
- **Images** : WebP, dimensions fixées par le gabarit (voir `docs/charte.md`).
- **Performance et sauvegardes** : cache de pages, sauvegardes automatiques.
- Nombre d'extensions réduit au minimum. Toute extension proposée doit être
  justifiée en une ligne et **vérifiée** : si tu n'es pas certain qu'elle existe
  et qu'elle est maintenue, dis-le au lieu de l'ajouter.

## 3. Règles de travail non négociables

1. **Une tâche = un livrable vérifiable.** Produis exactement ce qui est demandé,
   dans une seule passe, et arrête-toi. Si la tâche t'oblige à toucher autre chose,
   signale-le plutôt que de le faire.
2. **Ne rien inventer.** Pas de bibliothèque, d'extension, de fonction WordPress,
   de hook, d'API ni de donnée client inventés. Si une information manque
   (nom de produit, prix, texte, URL, identifiant), écris explicitement
   `À COMPLÉTER : <ce qui manque>` et continue. N'invente jamais un contenu
   client plausible, c'est la pire erreur possible sur ce projet.
3. **Les documents de référence font foi** : `docs/specifications.md`,
   `docs/architecture.md`, `docs/charte.md`. Lis-les avant d'écrire du code. En cas
   de contradiction entre ces documents et une consigne orale, signale-la.
4. **Ne pas sortir de son périmètre.** Chaque sous-agent a une liste de fichiers
   qu'il ne doit pas modifier. Elle est dans sa fiche, et elle prime.
5. **Pas de mise en ligne publique avec des images de démonstration.** Le catalogue
   est construit avec des produits de démonstration et des images provisoires en
   attendant les photos de Stella. Ces images ne doivent jamais partir en
   production. Tout contenu de démonstration est marqué `DEMO` dans son titre ou
   son nom de fichier.
6. **Aucune action humaine ne doit être simulée** : créer un compte, acheter un
   domaine ou un hébergement, payer, gérer des clés ou des accès, déployer en
   production. Si une tâche en dépend, arrête-toi et écris
   `ACTION HUMAINE REQUISE : <quoi>`.
7. **Jamais de secret dans le dépôt** : pas de mot de passe, de clé API, d'accès
   FTP ou de base de données, même en exemple. Utilise `wp-config-sample.php` ou
   des variables documentées dans `docs/`.

## 4. Budget technique

- **Mobile-first** : on conçoit et on code d'abord pour un écran de 360 px de large,
  puis on élargit.
- **Performance** : la page d'accueil et une fiche produit doivent s'afficher en
  **moins de 3 secondes en 3G**. Concrètement : images en WebP redimensionnées au
  gabarit, `loading="lazy"` sur toutes les images sous la ligne de flottaison,
  pas de police web superflue (deux graisses au maximum), pas de JavaScript
  bloquant, pas de carrousel lourd en haut de page.
- **Accessibilité de base** : contrastes lisibles, `alt` renseigné sur chaque
  image, zones cliquables d'au moins 44 × 44 px, navigation au clavier possible.
- **Budget projet** : 500 000 à 800 000 FCFA. Toute solution payante récurrente
  doit être signalée, pas engagée.

## 5. Structure du dépôt

```
.
├── CLAUDE.md                     ← ce fichier, règles permanentes
├── .claude/
│   └── agents/                   ← les 8 sous-agents du projet
├── docs/                         ← documents de référence (font foi)
│   ├── specifications.md         ← Agent Analyste
│   ├── architecture.md           ← Agent Architecte
│   ├── charte.md                 ← Agent UX/UI
│   └── INSTALLATION-VSCODE.md    ← guide d'installation du kit
├── maquettes/                    ← maquettes HTML/CSS statiques (Agent UX/UI)
└── wordpress/
    └── wp-content/
        └── themes/
            └── stellbags/        ← le thème, seul code WordPress versionné
```

Le cœur de WordPress et les extensions ne sont **pas** versionnés : on ne verse
dans `wordpress/` que `wp-content/themes/stellbags/`.

## 6. Conventions de nommage

- **Fichiers et dossiers** : minuscules, mots séparés par des tirets, sans accent
  ni espace (`fiche-produit.php`, `sacs-de-mariee.webp`).
- **Préfixe du thème** : `stellbags_` pour les fonctions PHP,
  `STELLBAGS_` pour les constantes, `stb-` pour les classes CSS
  (`stb-card`, `stb-card__titre`, `stb-btn--whatsapp`, en BEM).
- **Gabarits WordPress** : noms standards (`single-produit.php`,
  `archive-produit.php`, `taxonomy-categorie-produit.php`).
- **Images** : `categorie-nom-produit-01.webp`, en minuscules, sans accent.
- **Commits git** : `type: description courte en français`, les types étant
  `feat`, `fix`, `docs`, `style`, `refactor`, `chore`.
  Exemple : `feat: fiche produit avec bouton WhatsApp`.
- **Branches** : `feat/nom-court`, `fix/nom-court`.

## 7. Qualité : ce qu'on oublie souvent

À prévoir dans chaque livrable concerné, sans attendre qu'on le demande :

- gestion des cas d'erreur et des champs vides (produit sans image, catégorie vide,
  formulaire mal rempli) ;
- textes des pages 404 et des messages de confirmation ;
- échappement systématique des sorties PHP (`esc_html`, `esc_url`, `esc_attr`,
  `wp_kses_post`) et validation des entrées ;
- `nonce` sur tout formulaire ;
- mentions légales et politique de confidentialité, même courtes ;
- balises de partage (titre, description, image) pour WhatsApp et Facebook ;
- vérification du rendu sur un écran de 360 px avant de dire qu'une tâche est finie.

## 8. Rapport de fin de tâche

Termine toujours ta réponse par un court rapport :

- **Livré** : les fichiers créés ou modifiés, avec leur chemin.
- **Non fait** : ce qui était demandé et que tu n'as pas pu faire, et pourquoi.
- **À COMPLÉTER** : les informations qui manquent.
- **Points à vérifier par un humain** : ce dont tu n'es pas certain.

Ne déclare jamais une tâche terminée si un de ses critères d'acceptation n'est pas
satisfait. Dis-le.
