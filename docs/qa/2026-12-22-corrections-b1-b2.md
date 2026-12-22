# QA — Corrections des bugs B-1 et B-2

- **Date** : 22/12/2026
- **Commit vérifié** : `8fc4d18` (branche `feat/architecture`), « fix: plus de fausse confirmation de formulaire ni d'entité dans le message WhatsApp »
- **Fichiers modifiés par le commit** : `inc/formulaires.php` (+109/−23 environ) et `inc/whatsapp.php` (+32). Aucun autre fichier touché (`git show 8fc4d18 --stat`).
- **Références** : `CLAUDE.md` ; `docs/specifications.md` v1.1 (US-32, US-42, US-51, RG-11 à RG-13, RG-24, DEMO-12) ; `docs/architecture.md` v0.5 (6.1, 6.11, 7.3, 10.1) ; rapport précédent `docs/qa/2026-12-22-corrections-e1-e2.md` (B-1, B-2, T-5, T-6).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP, WordPress, Python et Node ne sont pas installés. Rien n'a
été exécuté sur un WordPress. Toutes les conclusions viennent de la **lecture du code**, de
recherches `grep` sur le thème et, pour l'encodage du lien WhatsApp, d'un calcul refait avec
Perl (seul interpréteur disponible) en reproduisant la règle de `rawurlencode` (tout octet hors
`A-Z a-z 0-9 - _ . ~` encodé en `%XX`, UTF-8). Les tests à faire sur un vrai WordPress sont en
section 2.4.

| Vérification | Méthode |
|---|---|
| Contenu exact du correctif | `git show 8fc4d18` |
| Logique complète du traitement | Lecture intégrale de `inc/formulaires.php` (389 lignes) et `inc/whatsapp.php` (97 lignes) après le commit |
| Déroulé des scénarios B-1 | Exécution « à la main » de `stellbags_traiter_formulaires()` puis de `stellbags_champs_caches()` pour chaque scénario (section 2.1) |
| Affichage des états | Lecture de `gabarits/formulaire-devis.php` et `gabarits/formulaire-inscription.php` |
| Ordre de chargement | `functions.php` : `whatsapp.php` (l. 26) est chargé avant `formulaires.php` (l. 30) ; de toute façon les appels ont lieu sur `template_redirect` |
| Fonctions définies une seule fois | `grep` de `function stellbags_titre_brut` et `function stellbags_signer_instant` : une définition chacune |
| Autres titres envoyés en texte brut | `grep` de `get_the_title`, `the_title`, `wp_get_document_title`, `single_post_title` dans tout le thème, puis lecture de chaque contexte de sortie |
| Lien WhatsApp DEMO-12 | Nom repris de la maquette `maquettes/creations-porte-cles.html` (« DEMO Porte-clés 12 à l'étoile & cœur »), message reconstruit selon `stellbags_message_produit()`, encodé, comparé octet par octet au lien de `maquettes/produit-demo-12.html` |
| Stockage du titre selon le rôle | Lecture de `inc/roles.php` : le rôle `gerante` n'a pas `unfiltered_html` (le titre passe donc par le filtrage kses à l'enregistrement) |
| E-1 et E-2 toujours en place | `grep` de `stellbags_logo_complet`, `stellbags_pages_sans_cache`, `DONOTCACHEPAGE` |
| Cohérence avec l'architecture | Lecture de `docs/architecture.md` lignes 80, 490-500, 628-668, 700-723, 860-885 |

---

## 2. Critère par critère

### 2.1 B-1 — Scénarios déroulés par lecture

Ordre du traitement après le commit (`stellbags_traiter_formulaires()`) : genre → nonce
(échec → `echec`) → pot de miel (rempli → `ok` sans e-mail) → instant signé (absent ou faux →
`echec`) → délai de 3 s (trop court → `ok` sans e-mail) → jeton (déjà vu → contrôle sans
e-mail) → traitement → si `echec` et jeton neuf : jeton libéré → clé `instant` ajoutée au
résultat. Au réaffichage, `stellbags_champs_caches()` réémet `resultat['instant']` s'il existe,
sinon `time()`, et un **jeton neuf** à chaque fois.

Notation : t0 = heure de génération de la page, J1 = jeton de cette page.

| # | Scénario | Ce que voit la visiteuse | E-mails | Résultat |
|---|---|---|---|---|
| S1 | **T-6 : correction rapide après une erreur.** Envoi à t0+10 sans téléphone, puis correction et renvoi en 1 s | 1er envoi : erreurs sous les champs, saisies conservées. Le formulaire réaffiché porte `instant = t0` et sa signature, jeton J2. 2e envoi : t0+11 − t0 ≥ 3 → passe ; J2 neuf → e-mail → T3 | **1** | **Corrigé.** Le premier envoi a forcément eu lieu 3 s au moins après t0, donc tout renvoi depuis un réaffichage passe le délai |
| S2 | **T-5 : double appui, formulaire valide.** Requêtes A puis B, même J1 | A : J1 enregistré, e-mail, T3. B : J1 déjà vu → saisie contrôlée (valide) → `ok` sans e-mail. Le navigateur affiche la réponse de B : T3 | **1** | Conforme à US-42, **sous réserve** que l'e-mail de A parte (voir R-2) |
| S3 | **Variante T-5 : double appui, formulaire invalide** | A : J1 enregistré, `erreur`. B : J1 déjà vu → saisie contrôlée → `erreur`. Affichage de B : erreurs et saisies, `instant = t0`, jeton J3 | **0** (normal) | **Corrigé** (avant : T3 sans e-mail). La correction suivante part normalement (cf. S1) |
| S4 | **F5 après une confirmation** (dans l'heure) | Le navigateur renvoie le même POST (J1, t0, signature). J1 déjà vu → contrôle → `ok` sans e-mail → T3 | **0** de plus | Conforme. Photo : de nouveau déposée dans `stb-temp`, puis supprimée (voir 2.1.c) |
| S5 | **F5 après une confirmation, plus d'une heure après** | Le transient J1 a expiré → J1 traité comme neuf → **second e-mail** et T3 (si le nonce est encore valide) | **1** de plus | Comportement antérieur, inchangé. Mineur (B-15) |
| S6 | **F5 après un échec d'envoi** (`wp_mail` rend `false`) | 1er essai : T5 + lien WhatsApp ; jeton J1 supprimé (`delete_transient`). F5 : J1 redevenu neuf → nouvel essai d'envoi → T3 si `wp_mail` réussit, sinon T5 et jeton de nouveau libéré | **1** si le 2e essai réussit | **Corrigé et conforme** (avant : F5 donnait T3 sans e-mail) |
| S7 | **Robot rapide** : récupère la page et poste en moins de 3 s | Signature juste, délai trop court → `ok` (T3) | **0** | Conforme, identique à avant |
| S8 | **Robot qui falsifie `stellbags_instant`** (ex. `1` ou t0−3600) | Signature calculée sur le faux instant ≠ signature reçue → `echec` (T5) | **0** | **Renforcé** : avant, un instant inventé passait le délai sans contrôle. Seule différence : le robot reçoit T5 au lieu de T3, donc sait qu'il a été arrêté. Sans gravité |
| S9 | **Robot qui rejoue un couple instant + signature** pris sur une vraie page (avec le nonce de cette page) | Signature juste, instant ancien → délai passé → jeton (inventé ou absent) neuf → **e-mail envoyé**, T3 | **1 par requête** tant que le nonce est valide (12 à 24 h) | **Pas affaibli** : avant, le même robot passait en inventant l'instant. La signature n'a pas de durée de vie propre ; c'est le nonce qui borne le rejeu. Un jeton vide (`stellbags_jeton=`) n'est jamais mémorisé : chaque requête envoie un e-mail (comportement antérieur, le jeton n'a jamais été une protection anti-robot) |
| S10 | **Page ouverte avant le déploiement** (pas de champ `stellbags_signature`) | `echec` : T5 + lien WhatsApp + formulaire neuf **vide** (le gabarit ne restitue les saisies qu'en état `erreur`, et aucune saisie n'est mémorisée sur ce chemin) | **0** | Pas de fausse confirmation : conforme au but. Mais le texte saisi est perdu (B-13, mineur, transitoire) |
| S11 | **Pot de miel rempli** | `ok` (T3) avant tout autre contrôle | **0** | Identique à avant. Pour une humaine, ce chemin existe toujours si le navigateur remplit le champ (B-4 du rapport précédent, toujours `À VÉRIFIER`) |
| S12 | **Nonce expiré** (page ouverte la veille) | `echec` : T5, formulaire neuf vide, **instant = maintenant** (pas de clé `instant` sur ce chemin) | **0** | Pas de fausse confirmation. Mais voir R-3 : un renvoi en moins de 3 s depuis ce formulaire neuf donne T3/T4 sans e-mail |
| S13 | **Retour arrière après une erreur** puis renvoi du formulaire d'origine (J1) corrigé | J1 a été enregistré au 1er envoi (état `erreur`, **pas libéré**) → déjà vu → contrôle (valide) → `ok` **sans e-mail** → T3 | **0** | **Fausse confirmation. Voir R-1 (majeur)** |
| S14 | **Retour arrière après une confirmation**, modification d'un champ (ex. numéro corrigé), renvoi (J1) | J1 déjà vu → contrôle → T3 sans e-mail. L'atelier n'a que la première version (avec l'erreur de numéro) | **0** | Limite de conception, antérieure. Voir R-1 |

#### 2.1.a Reste-t-il un chemin vers T3 ou T4 sans e-mail pour une humaine ?

**Oui.** Le scénario T-6 est corrigé, mais quatre chemins subsistent :

1. **R-1** (S13, S14) — jeton consommé par un envoi qui n'a pas envoyé d'e-mail (`erreur`) puis
   réutilisé par le retour arrière du navigateur. **Majeur.**
2. **R-2** (S2) — double appui quand l'envoi de la requête A échoue : A libère le jeton et rend
   T5, mais le navigateur affiche la réponse de B, qui a vu le jeton déjà enregistré et rend T3
   sans e-mail. Le commentaire du code le reconnaît : « déjà parti **ou en cours** ». Mineur
   (suppose une panne d'envoi).
3. **R-3** (S12, et premier affichage) — délai de 3 s mesuré depuis la génération de la page.
   Sur le formulaire d'inscription (deux champs obligatoires seulement, `niveau` caché avec une
   seule formation), une visiteuse qui utilise le remplissage automatique de Chrome peut
   envoyer en moins de 3 s, surtout après un `echec` de nonce ou de signature : la réponse
   ramène à `#inscription`, et le formulaire neuf porte `instant = maintenant`. Résultat : T4
   sans e-mail. Mineur (connexion rapide nécessaire ; en 3G, le temps de chargement suffit à
   dépasser 3 s).
4. **B-4** (rapport précédent, inchangé) — pot de miel rempli par le remplissage automatique.
   `À VÉRIFIER`.

#### 2.1.b La protection anti-robot est-elle affaiblie ?

**Non, elle est renforcée**, par lecture :
- avant le commit, `stellbags_instant` n'était pas signé : n'importe quel robot passait le
  délai en envoyant une valeur ancienne (S8) ;
- après le commit, il faut un couple instant/signature émis par le site, donc avoir chargé la
  page, ce qu'un robot devait déjà faire pour le nonce ;
- la conservation de l'instant d'origine au réaffichage ne profite qu'à un envoi qui a déjà
  passé nonce, pot de miel, signature et délai ;
- la signature est liée au genre (`stellbags_instant|devis|t0`) : un couple pris sur le devis
  ne passe pas sur l'inscription ;
- la comparaison se fait en temps constant (`hash_equals`, valeur attendue en premier) ;
- une signature envoyée sous forme de tableau (`stellbags_signature[]=…`) devient une chaîne
  vide par `sanitize_text_field` → `echec` ; un instant en tableau devient `1` par `absint` →
  signature fausse → `echec` ;
- RG-24 respectée : aucun effort demandé à la visiteuse.

Limite (antérieure, non aggravée) : un robot qui charge la page, attend 3 s et rejoue peut
envoyer autant d'e-mails qu'il veut pendant la durée de vie du nonce (S9). Le pot de miel et le
délai restent des protections faibles ; c'est le choix de l'architecture 10.1.

#### 2.1.c Photo jointe quand `$envoyer` vaut faux

**Satisfait par lecture.** Dans `stellbags_traiter_devis()`, la photo est reçue
(`stellbags_recevoir_photo`) dès que la saisie est valide, puis supprimée par
`wp_delete_file( $fichier )` (l. 257-259) **sans condition sur `$envoyer`** : elle part donc à
la corbeille aussi en cas de double appui ou de F5. Coût inutile : la photo (jusqu'à 8 Mo) est
de nouveau téléversée et écrite sur le disque avant d'être effacée. Sans conséquence sur la
conservation des données (Q9).

#### 2.1.d Tableau des critères B-1

| # | Critère | Résultat |
|---|---|---|
| B1-a | T-6 : correction rapide → un e-mail et T3 | **Satisfait par lecture** (S1) |
| B1-b | Double appui valide → un seul e-mail (US-42) | **Satisfait par lecture** (S2), hors panne d'envoi (R-2) |
| B1-c | Double appui invalide → erreurs, pas de T3 | **Satisfait par lecture** (S3) |
| B1-d | F5 après confirmation → pas de second e-mail | **Satisfait dans l'heure** (S4) ; au-delà, second e-mail (S5, antérieur) |
| B1-e | F5 après échec → nouvel essai réel | **Satisfait par lecture** (S6) |
| B1-f | Instant absent ou falsifié → `echec` | **Satisfait par lecture** (S8, S10) |
| B1-g | Plus aucun chemin vers T3/T4 sans e-mail pour une humaine | **Non satisfait** (R-1, R-2, R-3, B-4) |
| B1-h | Anti-robot non affaibli | **Satisfait par lecture** (2.1.b) |
| B1-i | Photo supprimée quand `$envoyer` est faux | **Satisfait par lecture** (2.1.c) |
| B1-j | Fonctionnement réel sur WordPress | **Non vérifiable ici** : tests T-5 à T-12 |

### 2.2 B-2 — Nom du produit en texte brut

#### 2.2.a Chemin du titre

`stellbags_titre_brut( $id )` : `get_post_field( 'post_title', $id, 'raw' )` → refus si ce
n'est pas une chaîne non vide → `wp_strip_all_tags()` → `html_entity_decode( …, ENT_QUOTES |
ENT_HTML5, 'UTF-8' )` → `trim()`.

Le contexte `'raw'` ne passe ni par le filtre `the_title` (donc pas par `wptexturize`) ni par
`sanitize_post_field` en mode affichage. Comme la gérante n'a pas `unfiltered_html`
(`inc/roles.php`), son titre passe par kses à l'enregistrement : un `&` est stocké `&amp;`.
Le décodage final le ramène à `&`. Les deux cas de stockage sont donc couverts.

| Titre saisi | Stockage probable | Résultat de `stellbags_titre_brut` | Statut |
|---|---|---|---|
| `DEMO Porte-clés 12 à l'étoile & cœur` (gérante) | `… à l'étoile &amp; cœur` | `DEMO Porte-clés 12 à l'étoile & cœur` | Satisfait par lecture |
| Même titre (administrateur, `unfiltered_html`) | tel quel | identique | Satisfait par lecture |
| `Sac <b>Perle</b>` | balise conservée (autorisée par kses) | `Sac Perle` | Satisfait ; la fiche affiche aussi « Sac Perle » en gras |
| `Taille &lt; 20 cm` saisi littéralement | `&lt;` conservé | `Taille < 20 cm` | Satisfait : la fiche affiche aussi « < » |
| `Sac <3 amour` (administrateur) | tel quel | `Sac` : `strip_tags` de PHP prend `<3…` pour une balise et coupe jusqu'à la fin | Cosmétique (B-17), cas très improbable |
| Contenu introuvable (ID inexistant) | — | `''` (`get_post_field` rend `''`) | Satisfait, pas d'erreur PHP |
| Titre vide | `''` | `''` → message « …par le sac  (réf. X) vu… » avec **deux espaces et aucun nom** | Mineur (B-16), antérieur |

#### 2.2.b Lien complet pour DEMO-12

Nom pris dans la maquette (`maquettes/creations-porte-cles.html` l. 97, `&amp;` décodé) :
« DEMO Porte-clés 12 à l'étoile & cœur », référence `DEMO-12`, catégorie Porte-clés → texte
RG-12 (« la création … vue sur le site »).

Message construit : `Bonjour STELLBAGS, je suis intéressée par la création DEMO Porte-clés 12 à l'étoile & cœur (réf. DEMO-12) vue sur le site.`

Encodage calculé (règle `rawurlencode`, UTF-8) :

```
Bonjour%20STELLBAGS%2C%20je%20suis%20int%C3%A9ress%C3%A9e%20par%20la%20cr%C3%A9ation%20DEMO%20Porte-cl%C3%A9s%2012%20%C3%A0%20l%27%C3%A9toile%20%26%20c%C5%93ur%20%28r%C3%A9f.%20DEMO-12%29%20vue%20sur%20le%20site.
```

**Identique octet pour octet** au paramètre `text=` de `maquettes/produit-demo-12.html` l. 63.
Apostrophe → `%27`, `&` → `%26`, `œ` → `%C5%93`, espace → `%20`, parenthèses → `%28`/`%29`.
Plus aucun `%26%23` (entité) dans l'adresse. `esc_url()` ne modifie pas cette chaîne : elle ne
contient ni `&` ni `'` littéraux, seulement des caractères qu'il laisse passer. **Satisfait par
lecture**, à confirmer par T-13.

**Point à arbitrer (B-14, cosmétique)** : sur la fiche, `the_title()` passe par `wptexturize`,
qui affiche l'apostrophe typographique `’` (U+2019) ; le message contient l'apostrophe droite
`'` (U+0027). US-32 exige un nom « identique […] apostrophes comprises ». Le texte est lisible
et sans entité, ce qui était le défaut ; mais au caractère près, il diffère de la fiche. Même
remarque pour `--` ou `...` que `wptexturize` transforme en tirets et points de suspension
typographiques. Décision à prendre par l'Analyste (accepter l'apostrophe droite, ou appliquer
au message la même typographie que la fiche).

#### 2.2.c Autres titres qui finissent dans un texte brut

Recherche de `get_the_title`, `the_title`, `wp_get_document_title` dans tout le thème. Chaque
résultat restant est dans un contexte **HTML**, où une entité est décodée par le navigateur :

| Fichier : ligne | Usage | Contexte | Verdict |
|---|---|---|---|
| `inc/images.php:87` | `alt` = `get_the_title()` | attribut passé à `wp_get_attachment_image`, échappé par `esc_attr` (n'encode pas une 2e fois une entité valide) | Correct |
| `single-produit.php:29` | fil d'Ariane | `esc_html` dans `stellbags_ariane()` | Correct |
| `single-produit.php:53` | `alt` des miniatures | idem `images.php` | Correct |
| `single-produit.php:67`, `page*.php` | `the_title()` dans `<h1>` | HTML | Correct |
| `gabarits/carte-produit.php:23`, `gabarits/formulaire-inscription.php:76, 94`, `page-formation.php:29, 68`, `inc/meta-formation.php:89` | `esc_html( get_the_title() )` | HTML | Correct |
| `inc/seo.php:94, 108` | `og:title` = `wp_get_document_title()` | attribut HTML `content`, `esc_attr` ; les robots d'aperçu (WhatsApp, Facebook) décodent les entités HTML | Correct |
| `inc/mail.php` | objet = nom saisi par la visiteuse, corps = `$lignes` | aucun titre WordPress ; les seuls titres (Niveau, Session) passent désormais par `stellbags_titre_brut` | **Corrigé** |
| `inc/formulaires.php:325, 328` | lignes Niveau / Session de l'e-mail | texte brut | **Corrigé** |

Aucun autre `get_the_title()` ne finit dans une URL, un e-mail ou un en-tête. **Satisfait.**

#### 2.2.d Tableau des critères B-2

| # | Critère | Résultat |
|---|---|---|
| B2-a | Plus d'entité (`&#8217;`, `&#039;`, `&amp;`) dans le message WhatsApp | **Satisfait par lecture** |
| B2-b | DEMO-12 : accents, apostrophe, `&` corrects dans l'URL | **Satisfait par calcul** (2.2.b) ; rendu dans WhatsApp **non vérifiable ici** (T-13) |
| B2-c | Encodage final par `rawurlencode`, puis `esc_url` | **Satisfait** (`inc/whatsapp.php` l. 81-83, inchangées) |
| B2-d | Titre avec balise ou `&lt;` | **Satisfait par lecture** (2.2.a), réserve cosmétique B-17 |
| B2-e | Contenu introuvable | **Satisfait** (`''`, pas d'erreur) |
| B2-f | E-mail d'inscription : Niveau et Session sans entité | **Satisfait par lecture** (T-14) |
| B2-g | Aucun autre titre en texte brut via `get_the_title` | **Satisfait** (2.2.c) |
| B2-h | US-32 « identique à la fiche, apostrophes comprises » | **À arbitrer** (B-14) |
| B2-i | US-32 testé sur Android, iPhone, ordinateur | **Non vérifiable ici** (T-13) |

### 2.3 Régressions

| # | Point | Résultat | Preuve |
|---|---|---|---|
| R-a | Noms de champs fixés par l'architecture 6.11 (`stellbags_genre`, `stellbags_<genre>_nonce`, `stellbags_instant`, `stellbags_jeton`, `stellbags_site`) | **Inchangés** | `inc/formulaires.php` l. 61-69 |
| R-b | Nouveau champ `stellbags_signature` | **Absent de l'architecture** (voir I-2) | l. 64 |
| R-c | États `ok`, `erreur`, `echec` | **Inchangés**. Nouvelle clé `instant` dans le tableau de `stellbags_resultat()`, non documentée (I-5). Les gabarits ne lisent que `etat` et `erreurs` : sans effet sur eux | gabarits l. 11-13, 24, 30, 39 |
| R-d | Gabarits | **Non modifiés** ; appel `stellbags_champs_caches( $genre )` inchangé ; aucune nouvelle sortie visible | `git show --stat` |
| R-e | Échappement des nouveaux champs cachés | **Satisfait** : `stellbags_instant` en `%d` sur un `(int)` ; `stellbags_signature` par `esc_attr` (chaîne hexadécimale de `wp_hash`) | l. 63-64 |
| R-f | Entrées nouvelles | `stellbags_signature` : `wp_unslash` + `sanitize_text_field` ; instant : `absint` | l. 101-102 |
| R-g | E-1 (`stellbags_logo_complet`) | **Toujours en place** | `inc/affichage.php:214`, `front-page.php:26` |
| R-h | E-2 (`stellbags_pages_sans_cache`, `DONOTCACHEPAGE`, priorité 0) | **Toujours en place** | `inc/requetes.php:165-173` |
| R-i | Rendu à 360 px | **Aucun changement visible** : le commit n'ajoute qu'un `<input type="hidden">` et ne touche ni CSS ni texte affiché. Rendu non testé ici (T-2 du rapport précédent reste à faire) |
| R-j | Paramètre `$envoyer` avec valeur par défaut `true` | Appels existants compatibles ; seuls appelants : `stellbags_traiter_formulaires()` (l. 143, 145) |
| R-k | Comportement si les clés secrètes de `wp-config.php` changent (migration, extension de sécurité) | Les pages ouvertes à ce moment-là donnent T5 (signature fausse), comme pour un nonce. Acceptable ; à noter dans la procédure de déploiement |

### 2.4 Tests manuels à faire sur un vrai WordPress

Pré-requis communs : préproduction avec le thème au commit `8fc4d18` ou plus récent, WP Super
Cache actif et **vidé après déploiement**, navigation privée (déconnectée), adresse de
réception accessible, `WP_DEBUG_LOG` activé dans `wp-config.php` de la préproduction (pas dans
le dépôt). Pour chaque test : noter l'heure, l'écran affiché et le nombre d'e-mails reçus.

**T-5 — Double appui (US-42), repris et complété**
1. Ouvrir `/sur-mesure/`, remplir tous les champs obligatoires, joindre une photo JPEG de 1 Mo, attendre 5 s.
2. Appuyer deux fois très vite sur « Envoyer ma demande ».
3. Attendu : T3, **un seul** e-mail, avec la photo. Le dossier `wp-content/uploads/stb-temp/` est vide.
4. Sur la page T3, appuyer sur F5 et accepter le renvoi : T3, **aucun** nouvel e-mail, `stb-temp/` vide.
5. Variante invalide : recharger `/sur-mesure/`, remplir sans téléphone, attendre 5 s, double appui.
   Attendu : erreur sous le téléphone, saisies conservées, **pas** de T3, aucun e-mail.
6. Taper le téléphone, envoyer immédiatement : T3 et **un** e-mail.
7. Refaire 1 à 6 sur `/formation/#inscription` (attendu T4).

**T-6 — Correction rapide après une erreur (B-1), repris**
1. Ouvrir `/sur-mesure/`, tout remplir sauf le téléphone, attendre 5 s, envoyer.
2. Dans le code source de la réponse, noter `stellbags_instant` : il doit être **égal** à celui de la page de départ (et non à l'heure du renvoi). Noter `stellbags_jeton` : il doit être **différent**.
3. Taper le numéro et renvoyer **en moins de 3 s**.
4. Attendu : T3 et **un** e-mail.
5. Refaire sur l'inscription avec le nom vide.

**T-7 — F5 après un échec d'envoi**
1. Sur la préproduction, rendre l'envoi impossible (par exemple constante SMTP pointant vers un hôte inexistant dans `wp-config.php`).
2. Envoyer un devis valide : T5 + lien « Écrire sur WhatsApp », pas de T3.
3. Rétablir l'envoi, revenir sur l'onglet, F5 et accepter le renvoi.
4. Attendu : T3 et **un** e-mail. `stb-temp/` vide après chaque étape.

**T-8 — Instant falsifié (robot)**
1. Ouvrir `/sur-mesure/`, outils de développement, remplacer la valeur de `stellbags_instant` par `1`.
2. Remplir et envoyer après 5 s.
3. Attendu : T5, aucun e-mail. Refaire en supprimant le champ `stellbags_signature` : T5, aucun e-mail.
4. Refaire en recopiant dans le formulaire du **devis** l'instant et la signature pris dans le formulaire d'**inscription** : T5.

**T-9 — Robot rapide**
1. Ouvrir `/sur-mesure/` ; dans la console, remplir les champs par script et appeler `document.querySelector('.stb-form').submit()` dans la seconde qui suit le chargement.
2. Attendu : T3, **aucun** e-mail.

**T-10 — Page ouverte avant le déploiement**
1. Avant de déployer `8fc4d18`, ouvrir `/sur-mesure/` dans un onglet et le laisser ouvert.
2. Déployer, vider le cache.
3. Remplir l'onglet resté ouvert et envoyer.
4. Attendu : T5 avec lien WhatsApp, aucun e-mail, aucune T3. Constater que le formulaire est vide (B-13).

**T-11 — Retour arrière après une erreur (R-1)**
1. Ouvrir `/sur-mesure/`, remplir sauf le téléphone, attendre 5 s, envoyer : erreur.
2. Appuyer sur « Retour » du navigateur (Chrome Android, puis Chrome ordinateur).
3. Vérifier dans le code source (ou outils de développement) que `stellbags_jeton` est celui de la première page.
4. Ajouter le téléphone et envoyer.
5. Résultat prévu par lecture : T3 **sans e-mail**. Attendu par US-42 : T3 et un e-mail.
6. Variante S14 : après une T3 réussie, « Retour », changer le numéro, renvoyer : noter T3 et le nombre d'e-mails.

**T-12 — Remplissage automatique rapide (R-3)**
1. Chrome Android en Wi-Fi, profil avec nom et téléphone enregistrés, une seule formation publiée.
2. Ouvrir `/formation/#inscription`, toucher le champ nom, choisir la suggestion (nom et téléphone remplis), envoyer aussitôt.
3. Noter le temps écoulé depuis l'affichage, l'écran affiché, le nombre d'e-mails. T4 sans e-mail = R-3 confirmé.
4. Refaire juste après un T5 provoqué par un nonce expiré (page ouverte la veille).

**T-13 — Lien WhatsApp DEMO-12 (B-2)**
1. Créer DEMO-12 **avec le compte gérante** (pas administrateur) : titre `DEMO Porte-clés 12 à l'étoile & cœur`, référence `DEMO-12`, catégorie Porte-clés.
2. Ouvrir sa fiche, copier l'adresse du bouton « Commander sur WhatsApp ».
3. Attendu : le paramètre `text=` est exactement celui de la section 2.2.b ; il ne contient ni `%26%23`, ni `%26amp`, ni `%26%2339`.
4. Ouvrir le lien sur Android, sur iPhone et sur ordinateur (WhatsApp Web) : le message doit montrer `à l'étoile & cœur` et `(réf. DEMO-12)`, et « la création … vue sur le site ».
5. Vider la référence, enregistrer : la parenthèse entière disparaît (RG-13).
6. Mettre un produit en catégorie Sacs : « le sac … vu sur le site » (RG-11).
7. Comparer l'apostrophe du message et celle du `<h1>` de la fiche (B-14) et faire trancher.

**T-14 — E-mail d'inscription (B-2)**
1. Publier deux formations, dont une intitulée `DEMO Niveau d'initiation & perfectionnement`, et une session `DEMO Session d'avril`.
2. Envoyer une inscription en choisissant ces deux contenus.
3. Attendu dans l'e-mail : `Niveau souhaité : DEMO Niveau d'initiation & perfectionnement` et `Session souhaitée : DEMO Session d'avril`, sans `&#8217;` ni `&amp;`.

---

## 3. Bugs, par gravité

### Bloquant

Aucun, par lecture.

### Majeur

**R-1 — Un jeton consommé par un envoi invalide donne encore T3 sans e-mail** (`inc/formulaires.php` l. 133-158).
- Cause : le jeton est enregistré (`set_transient`) **avant** le contrôle de la saisie, et n'est libéré qu'en cas d'`echec` (l. 152). Après une `erreur`, il reste enregistré une heure alors qu'aucun e-mail n'est parti. Si la visiteuse renvoie le formulaire qui porte ce même jeton (bouton « Retour » du navigateur, qui restaure la page d'origine et ses champs cachés), le jeton est « déjà vu » : la saisie corrigée est valide, `$envoyer` vaut faux, T3 s'affiche, **aucun e-mail ne part**.
- Reproduction : T-11.
- Même famille que B-1 (demande perdue, confirmation rassurante), contraire à US-42 et US-51. Antérieur au commit, mais le commit annonce qu'un jeton déjà vu « ne coupe plus le traitement » et ne traite pas ce cas.
- Correction attendue (Back-end) : libérer le jeton chaque fois qu'aucun e-mail n'est parti, c'est-à-dire pour tout état autre que `ok` obtenu avec `$envoyer` vrai (au minimum `erreur` **et** `echec`). Pour S14 (contenu modifié après une T3), envisager de mémoriser dans le transient une empreinte du contenu et de ne considérer « déjà vu » qu'un envoi identique. À faire valider par l'Architecte.

### Mineur

**R-2 — Double appui pendant une panne d'envoi : T3 sans e-mail** (l. 135-146, l. 254, l. 332). La requête B voit le jeton posé par A et répond `ok` sans attendre le sort de A. Si A échoue (`wp_mail` faux), A libère le jeton et rend T5, mais l'écran affiche la réponse de B : T3. Reproduction : T-7 avec un double appui à l'étape 2. Correction possible : stocker dans le transient l'état final (« en cours », « envoyé ») et, pour un jeton « en cours », afficher un message neutre plutôt que T3 ; à arbitrer.

**R-3 — Délai de 3 s atteignable par une humaine sur l'inscription** (l. 116-119). Voir 2.1.a, point 3. Antérieur au commit ; aggravé dans un seul cas : le formulaire réaffiché après un `echec` de nonce ou de signature porte un instant neuf alors que la visiteuse est déjà sur le formulaire. Reproduction : T-12. Pistes : ne pas montrer T3/T4 pour un envoi trop rapide dont le nonce est valide mais renvoyer le formulaire avec ses saisies, ou réduire le délai à 2 s sur l'inscription. À arbitrer par l'Architecte (RG-24).

**B-13 — Saisie perdue après un `echec`** (gabarits l. 13). Le gabarit ne restitue les saisies qu'en état `erreur`. Après T5 (envoi raté, nonce expiré, signature absente), la visiteuse retrouve un formulaire vide alors que le texte T5 lui dit « Réessayez ». `stellbags_traiter_devis()` et `stellbags_traiter_inscription()` mémorisent pourtant les saisies sur `echec` (l. 264, 335) : ce code ne sert à rien. Antérieur. Correction : restituer les saisies aussi en `echec` (Front-end, gabarits) quand elles existent.

**B-15 — F5 après une heure renvoie un second e-mail** (S5, `HOUR_IN_SECONDS` l. 138). Antérieur, cohérent avec l'architecture 6.11 (« dans l'heure »). Signalé pour mémoire.

**B-16 — Produit sans titre : message WhatsApp sans nom, avec deux espaces** (`inc/whatsapp.php` l. 60-65). Aucun contrôle de titre à la publication (`inc/meta-produit.php`). Antérieur. Correction possible : bloquer la publication sans titre, ou retirer l'espace quand `$nom` est vide.

**B-4 (rapport précédent)** — pot de miel et remplissage automatique : toujours ouvert, `À VÉRIFIER`.

### Cosmétique

**B-14 — Apostrophe droite dans le message, typographique sur la fiche.** Voir 2.2.b. À arbitrer par l'Analyste.

**B-17 — `strip_tags` coupe un titre contenant `<` suivi d'un caractère non blanc** (ex. `Sac <3`), seulement pour un titre enregistré par un administrateur. Très improbable.

**B-18 — Commentaire imprécis** (`inc/formulaires.php` l. 65) : « un deuxième envoi du même jeton est ignoré » ; il n'est plus ignoré, il est contrôlé sans e-mail. Le commentaire l. 121-129 est, lui, exact.

---

## 4. Incohérences entre agents

| # | Où | Constat | Qui corrige |
|---|---|---|---|
| I-1 | `docs/architecture.md` l. 640 | **Confirmé, devenu faux en partie** : `stellbags_instant` est maintenant « instant du **premier** affichage, réémis tel quel au réaffichage après `erreur` ou `echec`, signé par `stellbags_signature` ; un envoi moins de `STELLBAGS_DELAI_MINIMAL` s après est traité comme robot (`ok` sans e-mail) » | Architecte |
| I-2 | `docs/architecture.md` 6.11, tableau des champs techniques | **Ligne manquante** : `stellbags_signature` — « Signature `wp_hash( 'stellbags_instant|<genre>|<instant>' )` ; absente ou fausse → `echec` (T5) » | Architecte |
| I-3 | `docs/architecture.md` l. 641 | **Confirmé, devenu faux** : un second envoi du même jeton n'est plus « ignoré » ; il est contrôlé (erreurs affichées si besoin) sans e-mail ; le jeton est libéré en cas d'`echec` (et, après correction de R-1, de toute absence d'envoi) | Architecte |
| I-4 | `docs/architecture.md` l. 710 | **Confirmé, faux** : le nom ne passe plus par `wp_specialchars_decode( get_the_title() )` mais par `stellbags_titre_brut( $post_id )` (`get_post_field( 'post_title', $id, 'raw' )` → `wp_strip_all_tags` → `html_entity_decode( ENT_QUOTES | ENT_HTML5, 'UTF-8' )`). La justification (« `&#039;` ») doit devenir « `&#8217;` ajouté par `wptexturize` et `&amp;` ajouté par kses » | Architecte |
| I-5 | `docs/architecture.md` l. 499-500 (table des fonctions) | **Manquent** : `stellbags_signer_instant( $genre, $instant )` (`formulaires.php`) et `stellbags_titre_brut( $post_id )` (`whatsapp.php`, « texte brut, jamais pour du HTML ») ; `stellbags_champs_caches` écrit aussi genre et signature ; `stellbags_resultat()` porte une clé `instant` ; `stellbags_traiter_devis( $envoyer = true )` et `stellbags_traiter_inscription( $envoyer = true )` ont un paramètre | Architecte |
| I-6 | `docs/architecture.md` l. 871 | **Confirmé, incomplet** : la ligne « Double envoi » reste vraie sur le transient d'une heure, mais doit dire « contrôle sans e-mail, jeton libéré si l'e-mail n'est pas parti » | Architecte |
| I-7 | `docs/architecture.md` ligne « Anti-robot » de 10.1 (juste au-dessus de 871) | **Non signalé par le Back-end** : doit ajouter « instant signé (`stellbags_signature`) » | Architecte |
| I-8 | `docs/architecture.md` 6.11, « États » (l. 666) et « Échec d'envoi » (10.1) | `echec` est aussi rendu pour un nonce refusé ou une signature absente/fausse, pas seulement quand `wp_mail` rend faux. À écrire | Architecte |
| I-9 | `docs/architecture.md` 11.x (déploiement) | Ajouter : « après déploiement de `8fc4d18`, les pages ouvertes avant donnent T5 une fois ; changer les clés secrètes produit le même effet » | Architecte, DevOps |
| I-10 | Rapport précédent I-1 à I-4 | `docs/architecture.md` l. 490 dit toujours « **Appelée par `front-page.php` mais absente du code** [E-1] » : non mis à jour | Architecte |

Noms croisés vérifiés comme identiques entre code et architecture : `stellbags_genre`,
`stellbags_devis_nonce`, `stellbags_inscription_nonce`, `stellbags_instant`, `stellbags_jeton`,
`stellbags_site`, `STELLBAGS_DELAI_MINIMAL`, `stellbags_traiter_formulaires` sur
`template_redirect`, états `ok`/`erreur`/`echec`, `stb_reference`, taxonomie `categorie-produit`
et terme `sacs`.

---

## 5. Éléments suspects d'être inventés

Aucune extension ajoutée. Aucun contenu client fabriqué (le nom de DEMO-12 utilisé ici vient
de la maquette existante et porte `DEMO`). Aucun secret : `wp_hash` utilise les clés de
`wp-config.php`, hors dépôt.

| Élément | Signature | Statut |
|---|---|---|
| `wp_hash( $data, $scheme = 'auth', $algo = 'md5' )` | Fonction « pluggable » du cœur ; HMAC de `$data` avec `wp_salt( $scheme )`. Le 3e paramètre `$algo` n'existe que depuis WordPress 6.8 ; le thème ne l'utilise pas | **Confirmé** (connaissance de l'API ; code du cœur absent du dépôt). Une extension peut la remplacer (« pluggable ») : sans conséquence tant qu'elle reste déterministe |
| `hash_equals( string $known_string, string $user_string ): bool` | PHP ≥ 5.6, comparaison en temps constant ; ordre des arguments correct dans le code | **Confirmé** |
| `get_post_field( $field, $post = null, $context = 'display' )` | Rend `''` si le contenu n'existe pas ; avec `'raw'`, `sanitize_post_field` rend la valeur sans filtre | **Confirmé** |
| `wp_strip_all_tags( $text, $remove_breaks = false )` | Retire `<script>`/`<style>` avec leur contenu, puis `strip_tags`, puis `trim` | **Confirmé** |
| `html_entity_decode( string $string, int $flags, ?string $encoding )` | `ENT_HTML5` existe depuis PHP 5.4 ; décode aussi les entités numériques (`&#8217;`) | **Confirmé** |
| `delete_transient( $transient )` | Rend un booléen ; depuis WordPress 2.8 | **Confirmé** |
| `get_transient`, `set_transient`, `HOUR_IN_SECONDS` | Cœur | **Confirmé** (déjà présents avant) |
| Opérateur `??` | PHP ≥ 7.0 | **Confirmé** |
| `sanitize_text_field()` sur un tableau → `''` | Comportement de `_sanitize_text_fields` | **À VÉRIFIER** sur la version installée (utilisé dans mon analyse S8, pas dans une affirmation du code) |
| `wptexturize` accroché au filtre `the_title` | Filtre par défaut du cœur | **À VÉRIFIER** (ne conditionne plus le correctif, qui lit le titre en `'raw'`) ; conditionne B-14 |
| Titre filtré par kses pour un rôle sans `unfiltered_html` (`&` → `&amp;`) | Filtre `title_save_pre` | **À VÉRIFIER** par T-13 étape 1 (le correctif couvre les deux cas) |

**Version de PHP minimale.** Le code ajouté par le commit demande PHP **7.0** (`??`). Le thème
entier demande davantage : fonctions fléchées `fn` dans les gabarits (PHP 7.4) et
`str_starts_with` dans `inc/whatsapp.php` l. 89 (PHP 8.0, ou le remplacement fourni par
WordPress ≥ 5.9). `style.css` déclare `Requires PHP: 8.1`, comme l'architecture l. 80 :
cohérent. Le commit ne change pas ce minimum.

---

## 6. Verdict

**À corriger.**

- **B-1** : le scénario relevé (T-6, correction rapide après une erreur) est **corrigé par
  lecture**, de même que le double appui sur un formulaire invalide et le F5 après un échec
  d'envoi. La protection anti-robot est **renforcée**, pas affaiblie. La photo est bien
  supprimée quand aucun e-mail ne part. **Mais** l'objectif « aucune fausse confirmation » n'est
  pas atteint : le jeton consommé par un envoi en erreur donne encore T3 sans e-mail par le
  bouton « Retour » (**R-1, majeur**), et trois chemins mineurs subsistent (R-2, R-3, B-4).
- **B-2** : **corrigé par lecture et par calcul**. L'adresse WhatsApp de DEMO-12 est identique
  à celle de la maquette ; l'e-mail d'inscription n'a plus d'entité ; aucun autre titre ne finit
  en texte brut. Reste à trancher l'apostrophe droite contre l'apostrophe typographique (B-14)
  et à tester sur les trois plateformes (T-13).
- Aucune régression trouvée sur les noms de champs, les états, les gabarits, E-1 et E-2.
- `docs/architecture.md` doit être mis à jour (I-1 à I-10) avant de clore B-1 et B-2.

Rien de ce rapport n'a été exécuté : les tests T-5 à T-14 doivent passer sur une préproduction
avant de déclarer ces corrections terminées.
