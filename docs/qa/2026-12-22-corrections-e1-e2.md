# QA — Corrections des écarts E-1 et E-2

- **Date** : 22/12/2026
- **Commit vérifié** : `38ef095` (branche `feat/architecture`), « fix: accueil sans erreur fatale et pages à formulaire exclues du cache »
- **Fichiers modifiés par le commit** : `inc/affichage.php` (+13 lignes), `inc/requetes.php` (+30 lignes, en-tête modifié). Aucun autre fichier touché (vérifié par `git show 38ef095 --stat`).
- **Références** : `CLAUDE.md` ; `docs/architecture.md` v0.5 (sections 5, 6.1, 6.3, 6.11, 9.1, 9.3, 11.4, 12.5) ; `docs/specifications.md` v1.1 (US-10, US-42, US-51, RG-24, RG-30).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP, WordPress et Python ne sont pas installés. Rien n'a été
exécuté : ni `php -l`, ni rendu de page, ni WP Super Cache. Toutes les conclusions ci-dessous
viennent de la **lecture du code** et de recherches `grep` sur le thème. Ce qui demande un vrai
WordPress est listé en section 2.3 sous forme de tests manuels.

| Vérification | Méthode |
|---|---|
| Contenu exact du correctif | `git show 38ef095` |
| Ordre de chargement des fichiers `inc/` | Lecture de `functions.php` |
| Tous les appels `stellbags_*` du chemin de l'accueil | Extraction des appels dans `front-page.php`, `header.php`, `footer.php`, `gabarits/carte-produit.php`, puis recherche de `function <nom>(` dans tout le thème |
| Fonctions `stellbags_*` appelées partout dans le thème sans être définies | Extraction de tous les identifiants `stellbags_…` du thème, recherche de leur définition. Les 21 identifiants sans définition ont été contrôlés un par un : ce sont des noms de champs, de nonces ou de préfixes de clés (`stellbags_jeton_`, `stellbags_devis_nonce`…), jamais appelés comme fonction (recherche de `<nom>(` : aucun résultat) |
| Fonctions définies deux fois (erreur fatale « cannot redeclare ») | `grep` des définitions, recherche de doublons : aucun |
| Fonctions accrochées par `add_action` / `add_filter` sans définition | Recherche croisée : aucune |
| Gabarits qui affichent un formulaire à jeton | `grep` de `stellbags_champs_caches`, `formulaire-devis`, `formulaire-inscription` dans tout le thème |
| Cible des formulaires (`action`) | Lecture de `gabarits/formulaire-devis.php` et `gabarits/formulaire-inscription.php` |
| Ordre des actions sur `template_redirect` | Lecture de `inc/requetes.php` et `inc/formulaires.php` |
| Mécanisme anti double envoi | Lecture complète de `inc/formulaires.php` |
| Fichiers image et poids | `ls -la img/`, `file img/*.png` |
| Rendu du logo à 360 px | Lecture des règles `.stb-marque`, `.stb-cercle`, `.stb-ouverture__logo` de `style.css` (calcul, pas rendu) |
| Lien WhatsApp de l'accueil | Lecture de `inc/whatsapp.php`, encodage calculé à la main |

---

## 2. Critère par critère

### 2.1 E-1 — `stellbags_logo_complet()`

| # | Critère | Résultat | Preuve |
|---|---|---|---|
| E1-a | La fonction existe et porte le nom attendu par `front-page.php` ligne 26 et par l'architecture 6.1 | **Satisfait** | `inc/affichage.php` lignes 214-219 |
| E1-b | Plus aucune fonction `stellbags_*` appelée sans définition sur le chemin de l'accueil (`front-page.php`, `header.php`, `footer.php`, `gabarits/carte-produit.php`, fonctions accrochées à `wp_head`) | **Satisfait par lecture** | 11 fonctions dans `front-page.php`, 3 dans `header.php`, 5 dans `footer.php`, 3 dans `carte-produit.php` : toutes définies dans `inc/`. Contrôle étendu à tout le thème : aucune fonction appelée sans définition, aucune définie deux fois |
| E1-c | `inc/affichage.php` est chargé avant le rendu du gabarit | **Satisfait** | `functions.php` ligne 27 : `require_once` inconditionnel ; `functions.php` est chargé par WordPress avant `template_redirect` et avant l'inclusion du gabarit |
| E1-d | Avec `img/logo-stellbags.png` présent : l'accueil affiche ce fichier | **Satisfait par lecture** | Le fichier existe (480 × 480, 67 471 octets) ; `file_exists( get_theme_file_path(…) )` vrai → adresse renvoyée |
| E1-e | Sans le PNG : repli sur `stellbags_logo_marque()`, puis sur le SVG | **Satisfait par lecture** | Chaîne vide → `front-page.php` ligne 26 prend `stellbags_logo_marque()`, qui retombe sur `logo-stellbags.svg` si `logo-marque.png` manque aussi. Conforme à l'architecture 6.3 et au `README.md` du thème |
| E1-f | Sortie échappée dans le gabarit | **Satisfait** | `front-page.php` ligne 46 : `esc_url( $stb_logo )` ; `alt` par `esc_attr( get_bloginfo( 'name' ) )`. La fonction rend une valeur brute, ce qui respecte la règle de l'architecture 6.1 |
| E1-g | Plus d'erreur fatale sur l'accueil | **Non vérifiable ici** (pas de PHP) ; satisfait par lecture. Test T-1 ci-dessous |
| E1-h | US-10 : à 360 × 640, logo ou nom, partie de la photo d'ouverture et slogan visibles sans défiler | **Non vérifiable ici**. Voir le calcul en 2.4 : le bloc logo + devise mesure à lui seul environ 324 px de haut à 360 px. Test T-2 |

**Remarque de code (cosmétique)** : `front-page.php` ligne 26 appelle `stellbags_logo_complet()`
deux fois, donc deux `file_exists()` par affichage de l'accueil. Coût négligeable, surtout
derrière le cache ; `stellbags_logo_complet() ?: stellbags_logo_marque()` suffirait. Fichier du
Front-end, non touché par le commit.

### 2.2 E-2 — `stellbags_pages_sans_cache()`

| # | Critère | Résultat | Preuve |
|---|---|---|---|
| E2-a | Slugs conformes à l'architecture section 5 et 9.3 | **Satisfait** | `is_page( array( 'sur-mesure', 'formation' ) )` ; routes `/sur-mesure/` et `/formation/` de la table 5 |
| E2-b | Slugs = pages qui affichent réellement un formulaire à jeton | **Satisfait** | `stellbags_champs_caches()` n'est appelée que dans `gabarits/formulaire-devis.php` et `gabarits/formulaire-inscription.php` ; ces fragments ne sont inclus que par `page-sur-mesure.php` (ligne 35) et `page-formation.php` (ligne 87). L'accueil, la fiche produit, Contact (`page-contact.php` : « pas de formulaire », US-80), Réalisations, `page.php` et `404.php` n'en affichent aucun. Le filtre du catalogue (`bloc-filtres.php`) est en `GET` sans nonce ni jeton : sa mise en cache est sans risque |
| E2-c | Le POST arrive sur une page exclue | **Satisfait** | Les deux formulaires ont `action="#devis"` / `action="#inscription"` : le POST part vers l'adresse de la page elle-même, donc `is_page()` est vrai aussi sur la réponse au POST |
| E2-d | Le hook s'exécute avant `stellbags_traiter_formulaires` et avant toute sortie | **Satisfait par lecture** | `template_redirect` priorité 0 contre priorité 10 pour `stellbags_traiter_formulaires`, `stellbags_404_si_masque` et `redirect_canonical` du cœur. Aucune sortie du thème avant `template_redirect`. La requête principale est analysée à ce moment, donc `is_page()` répond juste |
| E2-e | Pas de redéfinition fatale de la constante | **Satisfait** | Garde `if ( ! defined( 'DONOTCACHEPAGE' ) )` |
| E2-f | Prise en compte effective par WP Super Cache | **Non vérifiable ici**, `À VÉRIFIER` comme le dit déjà l'architecture 9.3. Test T-3 |
| E2-g | Exclusion doublée dans les réglages de l'extension (part DevOps de E-2) | **Non vérifiable** : hors du dépôt, et pas encore faite (mise en ligne non commencée). Reste à la charge du DevOps, architecture 11.4 étape 5 |
| E2-h | Le faux message de confirmation dû au cache disparaît | **Satisfait pour la cause « cache »** par lecture : chaque affichage produit un nouveau jeton, un nouvel horodatage et un nonce valide. **D'autres chemins vers une fausse confirmation existent toujours**, indépendants du cache : voir bugs B-1 et B-4 |

**Comportement après envoi (pas de redirection).** Le thème ne redirige pas après un envoi : la
réponse au POST affiche directement T3/T4, T5 ou les erreurs. Conséquences vérifiées par lecture :
- la réponse au POST n'est pas mise en cache (WP Super Cache ne met pas en cache les POST, et de
  toute façon `DONOTCACHEPAGE` est défini puisque `is_page()` est vrai) ;
- un rechargement (F5) renvoie le même jeton : la demande n'est pas renvoyée et la confirmation
  s'affiche, ce qui est le comportement voulu par US-42 (« un double appui n'envoie qu'une
  demande ») ;
- si une redirection est ajoutée plus tard (motif POST → redirection → GET), la page cible reste
  `/sur-mesure/` ou `/formation/`, donc exclue : la correction reste valable. La redirection
  canonique du cœur (`/formation` → `/formation/`) passe après la priorité 0 et ne gêne pas.

**Visiteuse connectée (Stella, administratrice).** Le nonce d'une personne connectée est lié à
son compte et à sa session ; WP Super Cache ne sert pas, par défaut, de pages en cache aux
personnes connectées (`À VÉRIFIER` : réglage par défaut de la version installée). `DONOTCACHEPAGE`
ne dépend pas de la connexion, donc rien ne change pour elle. Seul cas d'échec : Stella ouvre le
formulaire connectée, se déconnecte dans un autre onglet, puis envoie → nonce refusé → T5 avec
lien WhatsApp. Comportement correct (pas de fausse confirmation).

**Limite de la correction** : `DONOTCACHEPAGE` n'agit que sur les extensions de cache PHP qui la
lisent. Un cache placé devant PHP (cache serveur LiteSpeed, Varnish, Cloudflare chez certains
hébergeurs mutualisés) ne la voit pas, et le thème n'envoie aucun en-tête `Cache-Control` sur ces
deux pages. Dépend de Q-A2 (hébergeur). Voir B-5.

### 2.3 Tests manuels à faire sur un vrai WordPress

Pré-requis : préproduction avec le thème au commit `38ef095` ou plus récent, WP Super Cache actif,
pages créées par l'activation du thème, navigation privée pour être déconnectée.

**T-1 — Accueil sans erreur fatale (E-1)**
1. Activer `WP_DEBUG` et `WP_DEBUG_LOG` dans `wp-config.php` de la préproduction (pas dans le dépôt).
2. Ouvrir `/` en navigation privée.
3. Attendu : la page s'affiche entière jusqu'au pied de page ; `wp-content/debug.log` ne contient
   aucune ligne `Call to undefined function` ni `Fatal error`.
4. Dans le code source de la page, la balise `<img class="stb-ouverture__logo"` a un `src` qui se
   termine par `img/logo-stellbags.png`.
5. Renommer temporairement `img/logo-stellbags.png`, vider le cache, recharger : le `src` doit
   pointer vers `img/logo-marque.png`. Renommer aussi `logo-marque.png` : le `src` doit pointer
   vers `img/logo-stellbags.svg`. Remettre les deux fichiers, vider le cache.

**T-2 — Rendu de l'accueil à 360 px (US-10)**
1. Outils de développement de Chrome, mode appareil, 360 × 640, DPR 2 ; puis un vrai téléphone Android.
2. Attendu sans défiler : le logo, tout ou partie de la photo d'ouverture et le slogan
   (`stb_accroche`). Noter précisément ce qui est visible et ce qui ne l'est pas.
3. Le logo est net (pas flou), la devise en cercle ne se chevauche pas, pas de défilement horizontal.
4. Vider le réglage « Devise » (`stb_devise`), vider le cache, recharger : vérifier que le logo ne
   déborde pas sur l'accroche (voir B-3).

**T-3 — Pages à formulaire hors cache (E-2)**
1. Réglages de WP Super Cache : activer le cache et le mode débogage de l'extension. Vider le cache.
2. En navigation privée, ouvrir deux fois `/sur-mesure/`, puis deux fois `/formation/`, puis deux
   fois `/` et `/contact/`.
3. Attendu : à la fin du code source de `/` et `/contact/`, au deuxième affichage, le commentaire
   de WP Super Cache indique une page servie depuis le cache. Sur `/sur-mesure/` et `/formation/`,
   aucun commentaire de ce type, et le journal de débogage de l'extension mentionne `DONOTCACHEPAGE`
   (`À VÉRIFIER` : formulation exacte du message selon la version).
4. Dans le dossier de cache de l'extension (`wp-content/cache/supercache/<domaine>/`), aucun
   sous-dossier `sur-mesure/` ni `formation/`.
5. Comparer la valeur de `stellbags_jeton` entre deux affichages successifs de `/sur-mesure/` :
   elles doivent être différentes. Idem pour `stellbags_instant`.
6. Refaire les étapes 2 à 5 avec le mode « Expert » (mod_rewrite) si c'est celui retenu par le DevOps.
7. Après chaque déploiement du thème : vider le cache, car une page mise en cache **avant** la
   correction continuerait d'être servie.

**T-4 — Deux visiteuses, deux demandes (E-2, US-42, US-51)**
1. Navigateur A (Chrome, privé) et navigateur B (Firefox, privé), même ordinateur ou deux téléphones.
2. A et B ouvrent `/sur-mesure/`. Attendre au moins 5 secondes.
3. A remplit et envoie une demande valide (nom « Test QA A ») ; B fait de même (« Test QA B »).
4. Attendu : deux confirmations T3 **et deux e-mails** reçus sur l'adresse de réception, objets
   `[STELLBAGS] Demande de devis — Test QA A` et `… — Test QA B`.
5. Refaire avec `/formation/` : deux confirmations T4, deux e-mails.
6. Recommencer 2 à 4 après 25 heures avec une page ouverte avant la pause dans un troisième onglet :
   l'envoi doit soit partir, soit afficher T5 (nonce expiré) — jamais T3 sans e-mail.

**T-5 — Double appui (US-42)**
1. Ouvrir `/sur-mesure/`, remplir, attendre 5 s, appuyer deux fois très vite sur « Envoyer ».
2. Attendu : une confirmation, **un seul** e-mail.
3. Sur la page de confirmation, appuyer sur F5 et accepter le renvoi : confirmation, aucun second e-mail.

**T-6 — Correction rapide après une erreur (B-1)**
1. Ouvrir `/sur-mesure/`, remplir tout sauf le téléphone, attendre 5 s, envoyer → erreur sous le champ.
2. Taper le numéro et renvoyer **en moins de 3 secondes**.
3. Attendu par US-42 : un e-mail et T3. Résultat prévu par lecture du code : T3 **sans e-mail**.

**T-7 — Visiteuse connectée**
1. Se connecter en administratrice, ouvrir `/sur-mesure/`, envoyer une demande valide après 5 s.
2. Attendu : T3 et un e-mail.

---

## 3. Bugs, par gravité

### Bloquant

Aucun bloquant trouvé dans les deux ajouts du commit, **par lecture**. Ce constat ne vaut pas
test : tant que T-1 et T-3 ne sont pas passés, E-1 et E-2 ne peuvent pas être déclarés levés
en production.

### Majeur

**B-1 — Une correction rapide après une erreur affiche une fausse confirmation, sans e-mail**
(`inc/formulaires.php` lignes 80-85 ; hors du commit, mais c'est précisément le symptôme que E-2
devait supprimer).
- Cause : la page d'erreur réaffiche le formulaire avec un **nouvel** `stellbags_instant`
  (`time()` au moment de la réponse). Si la visiteuse corrige un seul champ et renvoie en moins de
  `STELLBAGS_DELAI_MINIMAL` (3 s), le serveur la traite comme un robot : état `ok`, texte T3,
  **aucun e-mail**.
- Reproduction : test T-6.
- Contraire à US-42 (« un envoi valide affiche T3 et envoie un seul e-mail ») et à US-51 qui
  reprend ce critère. Probabilité faible, conséquence grave (demande de cliente perdue avec une
  confirmation qui la rassure).
- Correction attendue (Back-end) : ne pas renouveler l'horodatage sur la réponse à un POST
  humain déjà contrôlé (réémettre l'instant d'origine reçu), ou ne pas appliquer le délai minimal
  quand le nonce est valide et que le formulaire vient d'une réponse d'erreur. Au choix du
  Back-end, à faire valider par l'Architecte.

**B-2 — Lien WhatsApp d'un produit : une apostrophe arrive en `&#8217;` dans la conversation**
(`inc/whatsapp.php` ligne 27 ; hors du commit, relevé lors du contrôle obligatoire du lien WhatsApp).
- Cause probable : `get_the_title()` passe par le filtre `the_title`, sur lequel le cœur accroche
  `wptexturize`, qui transforme `'` en `&#8217;` (apostrophe typographique) et peut transformer
  `"` en `&#8220;`/`&#8221;`. `wp_specialchars_decode( …, ENT_QUOTES )` ne décode que `&amp;`,
  `&lt;`, `&gt;`, `&quot;` et `&#039;` (et leurs variantes numériques), pas `&#8217;`. Le message
  contiendrait alors le texte littéral `&#8217;`, encodé en `%26%238217%3B`.
- Statut : **À VÉRIFIER** sur un vrai WordPress (je n'ai pas pu lire le code du cœur ici).
- Reproduction : créer le produit DEMO-12 avec une apostrophe droite dans le titre (« DEMO L'été & co »),
  ouvrir sa fiche, copier l'adresse du bouton WhatsApp, chercher `%26%23` dans `text=`. L'ouvrir
  sur Android : le texte doit montrer `L'été` ou `L’été`, jamais `&#8217;`.
- Correction attendue (Back-end) : partir du titre brut (`get_post_field( 'post_title', $post_id )`)
  ou décoder toutes les entités (`html_entity_decode( …, ENT_QUOTES, 'UTF-8' )`). Le même problème
  touche les lignes « Niveau souhaité » et « Session souhaitée » de l'e-mail d'inscription
  (`inc/formulaires.php` lignes 257 et 260), en texte brut.

### Mineur

**B-3 — Devise vide : le logo de l'accueil sort de son bloc** (`style.css` lignes 189-199,
`front-page.php` lignes 36-48 ; Front-end).
- `.stb-marque` n'a pas de hauteur propre : c'est le SVG de la devise qui la lui donne. Le `h1`
  qui contient le logo est en `position: absolute; inset: 0`. Si `stb_devise` est vidé (le
  réglage l'autorise), le SVG n'est pas affiché, le bloc retombe à 0 px de haut et le logo
  (≈ 220 px à 360 px de large) recouvre l'accroche et le texte de bienvenue.
- Reproduction : T-2 étape 4. Calcul par lecture, non rendu.
- Correction attendue : donner au bloc un rapport hauteur/largeur fixe (`aspect-ratio: 1`) ou ne
  passer le `h1` en absolu que si la devise est présente.

**B-4 — Pot de miel : risque de remplissage automatique par le navigateur** (`inc/formulaires.php`
lignes 47-49 et 74-78 ; hors du commit). Le champ caché s'appelle `stellbags_site`, avec
`autocomplete="off"`, que Chrome ignore parfois pour le remplissage automatique. S'il était
rempli, la visiteuse verrait T3 sans e-mail. `À VÉRIFIER` sur Chrome Android avec un profil qui
a des adresses enregistrées : remplir le formulaire avec la saisie automatique, puis vérifier
dans le code source (outils de développement) que `stellbags_site` est resté vide.

**B-5 — Aucun en-tête anti-cache sur les pages à formulaire** (`inc/requetes.php`, nouveau code).
`DONOTCACHEPAGE` est la seule protection côté thème ; elle est ignorée par un cache placé devant
PHP. Si l'hébergeur retenu (Q-A2) a un tel cache, E-2 réapparaît. Correction suggérée, à faire
valider par l'Architecte : appeler aussi `nocache_headers()` dans `stellbags_pages_sans_cache()`.
Non exigé par l'architecture 9.3 dans son état actuel : c'est une recommandation, pas un écart.

**B-6 — Exclusion liée aux slugs, pas au formulaire.** Si un formulaire est un jour inclus dans
une autre page (Q1 : slugs encore « à valider »), il ne sera pas exclu du cache. Suggestion :
définir aussi la constante dans `stellbags_champs_caches()`, ce qui reste à temps pour WP Super
Cache, qui lit la constante en fin de page (`À VÉRIFIER`). Recommandation.

**B-7 — Poids du logo de l'accueil, au regard de RG-30** (signalé, pas à corriger ici).
- `img/logo-stellbags.png` : **67 471 octets (65,9 Kio)**, 480 × 480, PNG à palette. Il est
  désormais téléchargé à chaque première visite de l'accueil, en haut de page, sans
  `loading="lazy"` (normal au-dessus de la ligne de flottaison).
- Ordre de grandeur : à 1,6 Mbit/s (protocole RG-30), 66 Kio ≈ 0,34 s de transfert, en
  concurrence avec la photo d'ouverture (120 Ko visés, `fetchpriority="high"`). Premier écran
  estimé : HTML + CSS compressé (6,8 Ko) + 2 polices (≈ 49 Ko) + photo (≈ 120 Ko) + logo
  (≈ 66 Ko) + emblème de l'en-tête (11 Ko) ≈ 260 Ko, soit ≈ 1,3 s de transfert hors latence.
  Estimation, pas une mesure.
- Écarts relevés : `CLAUDE.md` impose le WebP pour les images ; ce logo est en PNG. L'architecture
  9.1 et le `README.md` du thème annoncent 60 Ko (réel : 65,9 Kio). Le `README.md` annonce aussi
  `logo-marque.png` à 5 Ko (réel : 11 149 octets).
- À la taille affichée à 360 px (≈ 220 px CSS, ≈ 440 px physiques en DPR 2), 480 px de large
  suffisent ; un WebP de même définition serait probablement plus léger (`À VÉRIFIER` par une
  conversion réelle par l'Agent UX/UI).

### Cosmétique

**B-8 — Commentaire inexact dans `inc/requetes.php`** (lignes 159-160) : « le
traitement des formulaires […], qui peut afficher une page d'erreur ou rediriger ».
`stellbags_traiter_formulaires()` ne fait ni l'un ni l'autre : il enregistre un état que le gabarit
affiche. Le choix de la priorité 0 reste juste ; seule la justification écrite est fausse.

**B-9 — Double appel de `stellbags_logo_complet()`** dans `front-page.php` ligne 26 (voir 2.1).

---

## 4. Incohérences entre agents

| # | Où | Constat | Qui corrige |
|---|---|---|---|
| I-1 | `docs/architecture.md` 6.1 | La ligne de `stellbags_logo_complet()` dit encore « **Appelée par `front-page.php` mais absente du code** [E-1] » | Architecte |
| I-2 | `docs/architecture.md` 9.3 | « Absent du code au 22/12/2026 [E-2] » : le code existe désormais | Architecte |
| I-3 | `docs/architecture.md` 12.5 | E-1 et E-2 toujours listés comme ouverts. À clore **après** T-1 et T-3, pas avant | Architecte |
| I-4 | `docs/architecture.md` 9.1 et `README.md` du thème | Poids des logos annoncés (60 Ko, 5 Ko) différents des fichiers réels (65,9 Kio, 10,9 Kio) | Architecte, Back-end (`README.md`) |
| I-5 | E-2, part DevOps | L'exclusion de `/sur-mesure/` et `/formation/` dans les réglages de WP Super Cache n'est documentée nulle part dans une procédure de déploiement détaillée (seulement « pages à formulaire exclues », 11.4 étape 5) | DevOps |

Noms techniques croisés, vérifiés : `stellbags_logo_complet`, `stellbags_logo_marque`,
`img/logo-stellbags.png`, les slugs `sur-mesure` et `formation`, `stellbags_traiter_formulaires`
sur `template_redirect`, les champs `stellbags_jeton`, `stellbags_instant`, `stellbags_genre`,
`stellbags_<genre>_nonce` : identiques entre le code et l'architecture (6.1, 6.11, 5, 9.3).

---

## 5. Éléments suspects d'être inventés

Aucune extension ni fonction inventée dans le commit. Statut de chaque élément utilisé par les
deux ajouts :

| Élément | Nature | Statut |
|---|---|---|
| `get_theme_file_path( $file )` | Fonction du cœur, depuis 4.7, rend un chemin disque (thème enfant puis parent) | **Confirmé** (connaissance de l'API ; non relu dans le code du cœur, absent du dépôt) |
| `get_theme_file_uri( $file )` | Fonction du cœur, depuis 4.7, rend une adresse | **Confirmé**, même réserve |
| `file_exists()` | Fonction PHP | **Confirmé** |
| `is_page( $page )` | Balise conditionnelle du cœur ; accepte un ID, un titre, un slug ou un **tableau** de ceux-ci | **Confirmé**. Nota : un tableau compare aussi au **titre** ; une page intitulée exactement « formation » serait exclue elle aussi. Sans conséquence (exclusion en trop, pas en moins) |
| `template_redirect` | Action du cœur, déclenchée par `template-loader.php` après l'analyse de la requête, avant le choix du gabarit | **Confirmé** |
| `add_action( $hook, $callback, $priority )` | Fonction du cœur | **Confirmé** |
| `defined()`, `define()` | PHP | **Confirmé** |
| `DONOTCACHEPAGE` | **Pas une constante du cœur** : convention lue par les extensions de cache (WP Super Cache, W3 Total Cache, d'autres) | **À VÉRIFIER** : prise en compte par la version de WP Super Cache installée (test T-3). Comportement d'un cache serveur de l'hébergeur : inconnu (Q-A2) |
| WP Super Cache | Extension retenue par l'architecture 8.1 | Existence connue ; version, maintenance et réglages à confirmer par le DevOps au moment de l'installation |
| `wptexturize` sur `the_title` (cité en B-2) | Filtre par défaut du cœur | **À VÉRIFIER** sur l'installation (B-2) |

Aucun contenu client fabriqué dans le commit. Aucun secret.

---

## 6. Règles de `CLAUDE.md` sur le commit

| Règle | Résultat |
|---|---|
| Préfixe `stellbags_` des fonctions | Respecté (`stellbags_logo_complet`, `stellbags_pages_sans_cache`) |
| Échappement des sorties | Les deux fonctions ne produisent aucune sortie ; l'adresse du logo est échappée par `esc_url` dans le gabarit. Respecté |
| Validation des entrées | Sans objet (aucune entrée lue) |
| Langue | Noms en français sans accent, comme le reste des deux fichiers ; commentaires en français. Respecté |
| Commentaires | Présents et utiles ; une justification inexacte (B-8) |
| Aucun secret | Respecté |
| Une tâche = un livrable | Respecté : deux fichiers, uniquement les deux écarts. Les documents de l'architecture n'ont pas été mis à jour (I-1 à I-3), ce qui n'était pas dans le périmètre du Back-end |
| Message de commit | `fix: …` en français, conforme |
| Images en WebP | Non respecté par le logo de l'accueil (B-7), antérieur au commit mais rendu actif par lui |

---

## 7. Verdict

**À corriger.**

- **E-1** : corrigé **par lecture**. Plus aucune fonction manquante sur le chemin de l'accueil,
  repli correct, sortie échappée. Non testé à l'exécution : T-1 et T-2 restent à passer.
- **E-2** : la partie « thème » est conforme à l'architecture 9.3 **par lecture** (bons slugs,
  seules pages à formulaire, bon hook, bonne priorité). Restent : la preuve que WP Super Cache
  respecte la constante (T-3, T-4), la part DevOps (exclusion dans les réglages), et le cas d'un
  cache placé devant PHP (B-5).
- **Le faux message de confirmation n'est pas entièrement supprimé** : la cause « cache » l'est,
  mais B-1 (correction en moins de 3 s après une erreur) produit le même symptôme. B-2 touche le
  lien WhatsApp pré-rempli, cœur du parcours. Ces deux majeurs ne viennent pas du commit, mais ils
  empêchent de valider US-42, US-51 et le parcours WhatsApp.
- Les documents de référence doivent être remis à jour (I-1 à I-4) avant de clore E-1 et E-2
  dans la section 12.5.
