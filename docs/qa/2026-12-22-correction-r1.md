# QA — Correction du bug R-1 (jeton consommé sans e-mail)

- **Date** : 22/12/2026
- **Commit vérifié** : `9bda3d0` (branche `feat/architecture`), « fix: jeton de formulaire libéré quand aucun e-mail n'est parti »
- **Fichier modifié** : `wordpress/wp-content/themes/stellbags/inc/formulaires.php` (+99/−18). Aucun autre fichier du thème touché (`git show 9bda3d0 --stat`, `git diff 8fc4d18 9bda3d0 --stat`).
- **Références** : `CLAUDE.md` ; `docs/specifications.md` v1.1 (US-42, US-51, RG-24) ; `docs/architecture.md` v0.5 (6.11, 10.1) ; rapports `docs/qa/2026-12-22-corrections-e1-e2.md` et `docs/qa/2026-12-22-corrections-b1-b2.md` (R-1, S1 à S14, T-5 à T-14).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP, WordPress et Python ne sont pas installés. Rien n'a été
exécuté. Toutes les conclusions viennent de la **lecture du code**, de recherches `grep` et du
déroulé « à la main » de `stellbags_traiter_formulaires()`. Les tests à faire sur un vrai
WordPress sont en section 2.7. L'auto-évaluation du Back-end (message de commit, commentaires)
n'a pas été reprise : chaque affirmation a été recontrôlée sur le code.

| Vérification | Méthode |
|---|---|
| Contenu exact du correctif | `git show 9bda3d0` |
| Logique complète après le commit | Lecture intégrale de `inc/formulaires.php` (470 lignes) |
| Noms des champs envoyés | `grep name=` sur `gabarits/formulaire-devis.php`, `gabarits/formulaire-inscription.php`, `page-sur-mesure.php`, `page-formation.php` (les deux pages n'ont aucun champ propre ; elles incluent les gabarits) ; lecture intégrale des deux gabarits |
| Noms des champs lus | Lecture de `stellbags_valider_contact()`, `stellbags_traiter_devis()`, `stellbags_traiter_inscription()`, `stellbags_recevoir_photo()` |
| Champs attendus par l'architecture | `docs/architecture.md` l. 630-666 (tables Devis et Inscription) |
| Délai d'envoi d'un e-mail | Lecture de `inc/mail.php` (`stellbags_smtp`, `stellbags_envoyer_demande`) ; recherche de `set_time_limit`, `ignore_user_abort`, `register_shutdown_function` dans le thème : **aucun** |
| Non-régression E-1, E-2, B-2 | `grep` de `stellbags_logo_complet`, `stellbags_pages_sans_cache`, `DONOTCACHEPAGE`, `stellbags_titre_brut` ; `inc/whatsapp.php` non modifié depuis `8fc4d18` (`git log -- inc/whatsapp.php`) |
| Annotations `phpcs` | Lecture ; aucun fichier `phpcs.xml` dans le dépôt, donc pas de jeu de règles à confronter |

Notation : P = page du formulaire, J1 = son jeton, t0 = son instant signé, E1, E2 = empreintes
de deux saisies différentes. « Libération » = bloc des lignes 227-233.

Ordre du traitement après le commit : genre → nonce (refus → `echec`) → pot de miel (`ok` sans
e-mail) → instant signé (`echec`) → délai 3 s (`ok` sans e-mail) → **si jeton non vide :
empreinte E, `$precedente = get_transient`, déjà vu ssi `$precedente === E`, sinon
`set_transient( E )`** → traitement (`$envoyer = ! $deja_vu`) → **si pas déjà vu et état ≠ `ok` :
`delete_transient` si `$precedente` est faux, sinon `set_transient( $precedente )`** → clé
`instant` ajoutée au résultat.

Contrôle de l'affirmation centrale du commentaire l. 213-216 (« pour une requête qui a
enregistré le jeton, `ok` ne peut venir que d'un envoi réussi ») : **exacte**. Pot de miel et
délai rendent `ok` avant le bloc du jeton (l. 149-173) ; avec `$envoyer` vrai,
`stellbags_traiter_devis()` ne rend `ok` que si `stellbags_envoyer_demande()` (donc `wp_mail`)
rend vrai (l. 335, 342) ; idem l. 413 pour l'inscription. Avec `$envoyer` faux, `echec` est
impossible (l. 335 : `$envoye = true`).

---

## 2. Critère par critère

### 2.1 Scénarios S1 à S14, repris après le commit

| # | Scénario | Déroulé par lecture | E-mails | Écran | Statut |
|---|---|---|---|---|---|
| S1 | T-6 : erreur, correction et renvoi en 1 s | 1er envoi : J1 neuf → E1 posé → `erreur` → **J1 supprimé**. Réaffichage : instant t0, jeton J2. 2e envoi : délai passé, J2 neuf → e-mail | **1** | erreurs, puis T3 | Inchangé, conforme |
| S2 | T-5 : double appui valide (A puis B) | A pose E ; B lit E → déjà vu → contrôle sans e-mail → `ok`. A envoie → `ok`, garde E | **1** | T3 (réponse de B) | Conforme, hors panne d'envoi (R-2) |
| S3 | Double appui invalide | A pose E → `erreur` → supprime. B : selon l'ordre, déjà vu (`erreur`, ne touche pas au jeton) ou neuf (`erreur`, supprime) | **0** | erreurs, saisies conservées, jeton neuf | Conforme |
| S4 | F5 après T3, dans l'heure | Même POST, même photo (le navigateur renvoie le corps entier) → même E → déjà vu → `ok` sans e-mail | **0** de plus | T3 | Conforme |
| S5 | F5 après T3, après une heure | Transient expiré → neuf → second e-mail | **1** de plus | T3 | Inchangé (B-15) |
| S6 | F5 après un échec d'envoi | 1er essai : `echec` → J1 supprimé. F5 : J1 neuf → nouvel essai | **1** si l'essai réussit | T5 puis T3 | Conforme |
| S7 | Robot rapide (< 3 s) | `ok` avant le jeton | 0 | T3 | Inchangé |
| S8 | Instant falsifié | `echec` avant le jeton | 0 | T5 | Inchangé |
| S9 | Robot qui rejoue instant + signature + nonce | Un e-mail par requête, avec ou sans jeton | 1 / requête | T3 | Inchangé ; voir 2.1.b |
| S10 | Page ouverte avant `8fc4d18` (sans signature) | `echec` avant le jeton | 0 | T5, formulaire vide (B-13) | Inchangé |
| S11 | Pot de miel rempli | `ok` avant le jeton | 0 | T3 | Inchangé (B-4) |
| S12 | Nonce expiré | `echec` avant le jeton | 0 | T5 | Inchangé (R-3 pour le renvoi rapide qui suit) |
| **S13** | **R-1 : erreur, « Retour », renvoi de P (J1) corrigé** | 1er envoi : J1 neuf → E1 posé → `erreur` → `$precedente` faux → **J1 supprimé**. Retour sur P (J1, t0). Renvoi corrigé : délai passé, J1 neuf → E2 posé → e-mail → `ok`, E2 gardé | **1** | erreurs, puis T3 | **Corrigé** |
| S13-b | Idem, mais la visiteuse revient en arrière **deux** fois (P → R1 erreur J2 → R2 erreur J3 → retour sur R1, puis sur P) | Chaque jeton ayant servi à une `erreur` a été supprimé ; quel que soit le formulaire renvoyé, son jeton est neuf | **1** | T3 | **Corrigé** |
| **S14** | **T3 (E1), « Retour », numéro modifié, renvoi (J1, E2)** | `$precedente` = E1 ≠ E2 → pas déjà vu → E2 posé → e-mail → `ok`, E2 gardé | **2** au total (la 2e version contient le numéro corrigé) | T3 | **Changement voulu**, voir 2.2 |
| S14-0 | T3 (E1), « Retour », renvoi **sans** modification | E1 = E1 → déjà vu → `ok` sans e-mail | **1** au total | T3 | Conforme (si la photo est conservée par le navigateur ; sinon voir S16) |
| S14-a | S14, puis « Retour » de nouveau et renvoi sans nouvelle modification (E2) | `$precedente` = E2 = E2 → déjà vu → sans e-mail | **2** au total | T3 | Conforme |
| S14-a' | S14, puis « Retour » et remise des valeurs d'origine (E1) | E2 ≠ E1 → nouvel e-mail, **doublon exact du premier** | **3** au total | T3 | Mineur, très improbable (B-21) |
| S14-b | T3 (E1), « Retour », modification **avec une erreur** (E2'), renvoi, puis F5 sur la première confirmation | Renvoi : E1 ≠ E2' → E2' posé → `erreur` → **E1 remis** (`set_transient( $precedente )`). Écran d'erreur avec jeton neuf J2. La première confirmation n'est plus dans l'historique (remplacée par le nouvel envoi) : le F5 n'est possible que si elle est restée ouverte dans un **autre onglet**. F5 : E1 = E1 → déjà vu → sans e-mail | **1** au total | erreurs, puis T3 dans l'autre onglet | **Conforme** |
| S14-c | S14-b, puis correction de l'erreur sur l'écran d'erreur (J2) | J2 neuf → e-mail | **2** au total | T3 | Conforme |
| S14-d | S14-b, puis « Retour » sur P (J1) et renvoi corrigé (E2) | `$precedente` = E1 ≠ E2 → e-mail | **2** au total | T3 | Conforme |
| S14-e | T3 (E1), « Retour », modification, renvoi qui tombe en **échec d'envoi** (E2) | E2 posé → `echec` → E1 remis. F5 de la page T5 (E2) : E1 ≠ E2 → nouvel essai réel | 1, puis +1 si l'essai réussit | T5, puis T3 | Conforme |

#### 2.1.a Double appui pendant que l'envoi de A est encore en cours

L'envoi SMTP d'une photo de 8 Mo en 3G côté serveur peut prendre plusieurs secondes. B arrive
pendant ce temps :
- A a déjà posé E : B est déjà vu, contrôle sans e-mail, `ok` immédiat, T3 affichée.
  - A réussit → **1 e-mail**, conforme.
  - A échoue → A supprime le jeton et rend T5, mais l'écran montre T3 (réponse de B) : **R-2,
    toujours ouvert**, inchangé par le commit. Seul effet nouveau, favorable : un F5 sur cette
    T3 trouve J1 supprimé et refait un vrai essai.
  - A est **interrompu** (délai d'exécution PHP dépassé pendant l'envoi) → E reste posé une heure,
    voir **R-4** (nouveau constat, antérieur au commit).

#### 2.1.b Requêtes A et B entrelacées autour de `get_transient` (g), `set_transient` (s), libération (r)

Chaque requête fait g, puis s si elle n'est pas « déjà vu », puis r si elle a posé le jeton et
qu'aucun e-mail n'est parti. Les fonctions de transient ne sont **pas atomiques** (lecture puis
écriture d'option).

**Cas 1 — même saisie E (double appui), jeton neuf**

| Ordre | Effet | E-mails | Affiché (B) |
|---|---|---|---|
| gA sA gB … | B déjà vu ; A seul décide | 1 si A réussit ; 0 si `erreur` ; 0 si `echec` (R-2) | T3 / erreurs / **T3 sans e-mail (R-2)** |
| gA sA rA gB sB … (A en `erreur` ou `echec`, fini avant B) | B trouve le jeton supprimé → refait le contrôle ou l'essai | 0 (`erreur`) ; 1 si l'essai de B réussit | erreurs / T3 avec e-mail : **mieux qu'avant** |
| gA gB sA sB (ou sB sA) | Les deux lisent « faux » → **deux e-mails** | **2** | T3 | Course antérieure au commit (la fenêtre g→s ne contient qu'un appel, quelques millisecondes au plus). Non aggravée |
| gA gB sA sB, puis A `echec` / B `ok` | rA supprime le jeton posé par B → un F5 sur la T3 de B renvoie un e-mail | 1, puis +1 au F5 | T3 | Fenêtre infime. Négligeable |

**Cas 2 — même saisie E2 (double appui sur un renvoi S14), E1 déjà posé**

| Ordre | Effet | E-mails |
|---|---|---|
| gA(E1) sA(E2) gB(E2) | B déjà vu ; A envoie | 1 de plus ; si A échoue → A remet E1, B affiche T3 sans e-mail (R-2) |
| gA(E1) sA rA(E1 remis, A en `erreur`) gB(E1) | B ≠ E1 → refait le contrôle → `erreur` → remet E1 | 0 |

**Cas 3 — deux saisies différentes sur le même jeton en même temps** (nécessite deux onglets
ouverts sur la même page, ou une page dupliquée). Exemple : A (E2, finira en `erreur`) lit E1 et
pose E2 ; B (E3, valide) lit E2, pose E3, envoie ; A remet E1 **par-dessus E3**. Conséquence : un
F5 sur la confirmation de B renvoie un second e-mail E3. Ou bien : X (E2', `erreur`) et Y (F5 de
la première confirmation E1) simultanés : Y lit E2' ≠ E1 et renvoie un doublon de E1. Doublons
seulement, jamais de demande perdue. **Théorique**, sans correction demandée (B-22).

**Conclusion 2.1.b** : aucun ordre ne produit T3 sans qu'un e-mail de la même saisie soit parti
ou en cours, sauf l'échec de A pendant que B attend (R-2, connu). Les ordres défavorables ne
produisent que des **doublons**, dans des fenêtres de quelques millisecondes ou avec deux onglets.

#### 2.1.c Photo vidée par le navigateur après un retour arrière

Le comportement des navigateurs sur un `<input type="file">` restauré par « Retour » n'a pas pu
être vérifié ici (**À VÉRIFIER** : Chrome Android, Chrome ordinateur, Firefox, Safari iOS ; la
restauration dépend aussi du cache « page précédente/suivante » du navigateur). Les deux cas :

| Cas | Photo conservée | Photo vidée |
|---|---|---|
| S13 (retour après `erreur`) | Jeton supprimé → envoi avec la photo | Jeton supprimé → envoi **sans** la photo. La visiteuse voit « Aucun fichier choisi » ; c'est le comportement d'un formulaire réaffiché, antérieur |
| S14-0 (retour après T3, rien modifié) | E identique → pas de second e-mail | E différent (clé `photo` absente) → **second e-mail, identique au premier, sans photo** (B-20, mineur) |
| S14 (retour après T3, numéro modifié) | 2e e-mail avec la photo | 2e e-mail sans la photo ; l'atelier a la photo dans le 1er. Acceptable |
| F5 d'une confirmation (S4) | Le corps POST, fichier compris, est renvoyé tel quel → E identique → pas d'e-mail | sans objet |

Aucun de ces cas ne perd une demande ni n'affiche une fausse confirmation.

#### 2.1.d Jetons enregistrés à `1` avant le déploiement

Un transient posé par l'ancien code vaut `1` (entier avec un cache objet, chaîne `"1"` lue dans
`wp_options`). Dans les deux cas, `$precedente === $empreinte` est faux (comparaison stricte avec
une chaîne de 32 caractères hexadécimaux). Effets, pendant au plus une heure après le
déploiement :
- F5 d'une confirmation obtenue juste avant le déploiement → traité comme une nouvelle demande →
  **second e-mail** (doublon). Jamais de demande perdue.
- Double appui à cheval sur le déploiement → au pire deux e-mails.
- En cas d'`erreur` ou d'`echec`, `1` est remis tel quel (`set_transient( $cle, '1' )`) : sans
  effet nocif.

Transitoire, à noter dans la procédure de déploiement (I-15). Pas de correction demandée.

### 2.2 Jugement sur le changement de comportement S14 (à trancher par la direction de projet)

**Avant** : retour arrière après T3, saisie modifiée, renvoi → T3 **sans e-mail** ; l'atelier n'a
que la première version (par exemple un numéro faux). **Après** : un second e-mail avec la
version modifiée.

Analyse, sans trancher :
- **US-42 n'est pas contredit.** Le critère vise le « double appui sur le bouton » : deux envois
  identiques. S14 est une saisie différente, envoyée volontairement.
- **Le risque est asymétrique.** Avant : une correction perdue avec une confirmation qui dit le
  contraire (si le numéro était faux, l'atelier ne peut plus joindre la cliente). Après : au
  pire un doublon lisible, dans la même boîte, avec le même nom dans l'objet (RG-21). Le second
  risque est nettement moins grave pour l'atelier.
- **Limites du nouveau choix** : rien dans le second e-mail ne dit qu'il remplace le premier ;
  l'atelier doit comparer les deux. Doublons possibles en S14-0 si le navigateur vide la photo
  (B-20) et en S14-a' (B-21).
- **Avis QA** : le choix est cohérent avec l'objectif du projet (déclencher un contact) et avec
  l'esprit de US-42 ; il mérite d'être validé et inscrit dans l'architecture (I-12). Une
  amélioration facultative serait d'ajouter dans l'e-mail une ligne « Nouvelle version d'une
  demande envoyée depuis le même formulaire » quand `$precedente` est une empreinte différente ;
  c'est une décision d'Analyste, pas un défaut.

### 2.3 Critère B1-g : « plus aucun chemin vers T3/T4 sans e-mail pour une humaine »

| Chemin | État |
|---|---|
| R-1 (S13) | **Fermé** par lecture |
| S14 (saisie modifiée après T3) | **Fermé** (un e-mail part) |
| R-2 (double appui + panne d'envoi) | Ouvert, exclu du critère par la demande |
| R-3 (envoi en moins de 3 s par une humaine) | Ouvert, exclu |
| B-4 (pot de miel rempli par le navigateur) | Ouvert, exclu, `À VÉRIFIER` |
| **R-4 (nouveau constat) : requête interrompue après `set_transient`** | **Ouvert**. Voir section 3 |

**Verdict B1-g : satisfait par lecture pour tous les chemins applicatifs, en dehors de R-2, R-3,
B-4 — et en dehors de R-4**, chemin que mon rapport précédent n'avait pas relevé. R-4 est
antérieur au commit (l'ancien code posait `1` au même endroit) et n'est pas aggravé par lui.

### 2.4 L'empreinte

#### 2.4.a Champs : gabarits → empreinte → traitement

| Formulaire | Champ envoyé (gabarit) | Dans l'empreinte | Lu par le traitement | Architecture 6.11 |
|---|---|---|---|---|
| Devis | `nom` | oui (texte) | oui | oui |
| Devis | `telephone` | oui (texte) | oui | oui |
| Devis | `type` | oui (texte) | oui | oui |
| Devis | `couleurs` | oui (texte) | oui | oui |
| Devis | `quantite` | oui (entier) | oui | oui |
| Devis | `date` | oui (texte) | oui | oui |
| Devis | `photo` (fichier) | oui (nom + taille) | oui | oui |
| Devis | `message` | oui (texte long) | oui | oui |
| Inscription | `nom`, `telephone` | oui | oui | oui |
| Inscription | `niveau` (liste ou caché) | oui (entier) | oui | oui |
| Inscription | `session` | oui (entier) | oui | oui |
| Inscription | `message` | oui (texte long) | oui | oui |

**Satisfait** : aucun champ visible n'est oublié, aucun nom n'est inventé. Les champs techniques
(nonce, genre, instant, signature, jeton, pot de miel) sont exclus ; le genre est ajouté en dur,
ce qui sépare les deux formulaires.

#### 2.4.b Nettoyage identique au traitement ?

| Champ | Empreinte | Traitement | Conséquence |
|---|---|---|---|
| textes | `sanitize_text_field( wp_unslash() )` | idem | Identique |
| `message` | `sanitize_textarea_field( wp_unslash() )` | idem | Identique |
| entiers | `absint()` | idem | Identique |
| `couleurs` | pas de troncature | `mb_substr( …, 0, 200 )` | L'empreinte est **plus** fine que l'e-mail : deux saisies qui ne diffèrent qu'après le 200e caractère (impossible par le formulaire, `maxlength="200"`) donneraient deux e-mails identiques. Sans effet |
| `niveau`, `session` | ID brut | ramené à 0 si le type de contenu est faux | Même remarque : plus fine, jamais moins |
| `photo` | `sanitize_file_name( name ) . '\|' . absint( size )` | fichier complet | **Moins fine** : une autre photo avec **le même nom et la même taille à l'octet près** serait prise pour la même. Très improbable (B-23, cosmétique) |

Propriété recherchée : **empreinte égale ⇒ e-mail identique** (sinon une modification serait
perdue). Elle est **vérifiée** pour tous les champs texte et entiers, puisque l'empreinte est au
moins aussi fine que les valeurs envoyées ; seule exception, la photo (B-23).

Risque de maintenance : la liste des champs est écrite deux fois (empreinte et traitement). Un
champ ajouté au formulaire sans être ajouté à `stellbags_empreinte_saisie()` serait ignoré par
l'empreinte, et sa modification après T3 donnerait de nouveau T3 sans e-mail. À inscrire dans
l'architecture comme règle (I-11).

#### 2.4.c Champ envoyé sous forme de tableau (`nom[]=x`, `quantite[]=5`, `photo[]`)

- Texte en tableau : `wp_unslash` accepte un tableau ; `sanitize_text_field` / `sanitize_textarea_field` rendent alors `''` (comportement de `_sanitize_text_fields`, **À VÉRIFIER** sur la version installée, déjà signalé). Même valeur dans l'empreinte et dans le traitement → `erreur` « Merci d'indiquer votre nom ». Pas d'avertissement PHP par lecture.
- Entier en tableau : `absint` d'un tableau non vide donne `1` dans les deux fonctions. Cohérent.
- `photo[]` : `$_FILES['photo']['name']` est un tableau → exclu de l'empreinte par `is_string` ; le traitement le voit non vide, `stellbags_recevoir_photo()` trouve `error` en tableau non vide → `erreur` « La photo n'a pas pu être envoyée ». Pas d'e-mail, jeton libéré.
- Seul un robot peut produire ces cas. **Satisfait**.

#### 2.4.d Données personnelles conservées

- Seul `md5( serialize( $champs ) )` est stocké : ni nom, ni numéro, ni message **en clair**. **Satisfait** au sens strict.
- **Réserve (B-19, mineur)** : un md5 sans clé de données à faible entropie est une donnée **pseudonymisée**, pas anonyme. Pour une inscription sans message (champs : genre, nom, téléphone, niveau, session), quelqu'un qui obtient une copie de la base et connaît un nom peut retrouver le numéro par force brute (environ 10⁸ numéros camerounais mobiles, quelques secondes de calcul). Correction attendue (Back-end) : remplacer `md5(...)` par `wp_hash( serialize( $champs ) )`, qui utilise les clés de `wp-config.php` (absentes de la base) ; aucun autre changement nécessaire, la comparaison reste une égalité de chaînes.
- **Durée réelle** : le commentaire l. 86-87 dit « une heure au plus ». C'est faux pour la base : un transient expiré reste dans `wp_options` jusqu'à sa prochaine lecture ou jusqu'à la purge quotidienne des transients expirés (tâche planifiée du cœur depuis WordPress 4.9, **À VÉRIFIER**). Durée réelle : jusqu'à environ 25 h. À corriger dans le commentaire et à écrire dans l'architecture (I-13).

### 2.5 Non-régression

| # | Point | Résultat | Preuve |
|---|---|---|---|
| T-5 | Double appui valide / invalide | **Conforme par lecture** (S2, S3) | l. 193-208, 227-233 |
| T-6 | Correction rapide après erreur | **Conforme** (S1) ; le jeton de l'erreur est maintenant supprimé, sans effet puisque le réaffichage porte J2 | l. 59, 67, 227-229 |
| T-7 | F5 après échec d'envoi | **Conforme** (S6) : l'ancien `'echec' === …` est englobé par `'ok' !==` | l. 227 |
| T-8 | Instant falsifié | **Inchangé** : contrôle avant le jeton | l. 155-164 |
| T-9 | Robot rapide | **Inchangé** | l. 170-173 |
| E-1 | `stellbags_logo_complet` | **En place** | `inc/affichage.php:214`, `front-page.php:26` |
| E-2 | `stellbags_pages_sans_cache`, `DONOTCACHEPAGE`, priorité 0 | **En place** | `inc/requetes.php:165-173` |
| B-2 | `stellbags_titre_brut` | **En place**, `inc/whatsapp.php` non modifié depuis `8fc4d18` | `inc/whatsapp.php:32` ; lignes Niveau/Session l. 405-410 |
| Noms de champs | `stellbags_genre`, `stellbags_<genre>_nonce`, `stellbags_instant`, `stellbags_signature`, `stellbags_jeton`, `stellbags_site`, champs visibles | **Inchangés** | l. 61-70 ; gabarits non modifiés |
| États | `ok`, `erreur`, `echec`, clé `instant` | **Inchangés** | l. 235-239 |
| Anti-robot | pot de miel, instant signé, délai | **Inchangé** (code avant l. 175 identique) ; le jeton n'a jamais été une protection anti-robot (jeton vide accepté) : qu'un robot puisse réutiliser un jeton avec un contenu différent n'affaiblit rien | diff |
| B-18 | Commentaire l. 65 imprécis | **Corrigé** | l. 65-66 |
| Variables | `$precedente` initialisée à `false`, `$empreinte` utilisée seulement dans le bloc qui la définit | Pas d'avertissement PHP par lecture | l. 192-202 |
| Lien WhatsApp pré-rempli | Non touché par le commit | Calcul DEMO-12 du rapport précédent toujours valable ; rendu réel non testé (T-13) | `git diff 8fc4d18 9bda3d0 --stat` |
| Rendu à 360 px | Le commit ne change **aucune sortie visible** (ni HTML, ni CSS, ni texte) | Rendu non testé ici ; T-2 du premier rapport reste à faire | diff |

### 2.6 Fonctions et annotations utilisées

Le code du cœur de WordPress n'est pas dans le dépôt : confirmations par connaissance de l'API.

| Élément | Signature | Statut |
|---|---|---|
| `get_transient( string $transient )` | rend la valeur, ou `false` si absente ou expirée (et supprime alors l'expirée) | **Confirmé** |
| `set_transient( string $transient, mixed $value, int $expiration = 0 ): bool` | nom limité à 172 caractères ; ici 48 | **Confirmé** |
| `delete_transient( string $transient ): bool` | | **Confirmé** |
| `sanitize_textarea_field( string $str ): string` | WordPress ≥ 4.7, conserve les retours à la ligne | **Confirmé** |
| `sanitize_file_name( string $filename ): string` | filtrable (`sanitize_file_name`) ; déterministe d'une requête à l'autre | **Confirmé** |
| `absint( mixed $maybeint ): int` | | **Confirmé** |
| `sanitize_text_field`, `wp_unslash` | `wp_unslash` récursif sur un tableau | **Confirmé** ; rendu `''` sur un tableau : **À VÉRIFIER** (cf. 2.4.c) |
| `serialize( mixed $value ): string`, `md5( string $string ): string` | PHP natif ; sérialisation déterministe pour un même tableau de mêmes types | **Confirmé** |
| `HOUR_IN_SECONDS` | constante du cœur | **Confirmé** |
| `// phpcs:disable … -- note` / `// phpcs:enable …` / `// phpcs:ignore … -- note` | syntaxe PHP_CodeSniffer ≥ 3.2 | **Confirmé** |
| `WordPress.Security.NonceVerification.Missing` | code d'erreur de WPCS ≥ 2.0 | **Confirmé** par connaissance ; non exécuté (pas de `phpcs.xml` dans le dépôt) |
| `WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize` | groupe `serialize` du sniff WPCS | **Confirmé** par connaissance ; non exécuté |
| `$_FILES` contrôlé par `WordPress.Security.ValidatedSanitizedInput` | dépend de la version de WPCS | **À VÉRIFIER** en lançant `phpcs` (l. 117-119 n'ont pas d'annotation pour ce sniff) |
| Purge quotidienne des transients expirés | tâche `delete_expired_transients`, WordPress ≥ 4.9 | **À VÉRIFIER** |
| `PHPMailer::$Timeout` par défaut à 300 s | conditionne R-4 | **À VÉRIFIER** sur la version de PHPMailer livrée avec WordPress |

Aucune extension ajoutée. Aucun contenu client fabriqué. Aucun secret.

### 2.7 Tests manuels sur un vrai WordPress

Pré-requis : préproduction au commit `9bda3d0` ou plus récent ; WP Super Cache actif et vidé ;
navigation privée, déconnectée ; adresse de réception consultable ; accès à la base (phpMyAdmin)
pour lire les jetons : `SELECT option_name, option_value FROM <préfixe>options WHERE option_name
LIKE '\_transient\_stellbags\_jeton\_%';` (le préfixe de table dépend de l'installation). Noter
pour chaque étape : l'heure, l'écran, le nombre d'e-mails, la ligne de jeton.

**T-11 — Retour arrière après une erreur (R-1), version finale**
1. Ouvrir `/sur-mesure/`. Dans les outils de développement, noter la valeur de `stellbags_jeton` (J1).
2. Remplir tout sauf le téléphone, attendre 5 s, envoyer. Attendu : erreur sous le téléphone, saisies conservées, aucun e-mail. En base : **aucune ligne** pour J1 (jeton supprimé).
3. Appuyer sur « Retour » du navigateur. Vérifier que `stellbags_jeton` vaut de nouveau J1 (si la page a été rechargée et porte un autre jeton, le noter : le test reste valable mais ne reproduit plus R-1 ; le refaire sur un autre navigateur).
4. Saisir le téléphone, envoyer. Attendu : **T3 et un e-mail**. En base : une ligne J1 dont la valeur est une chaîne de 32 caractères hexadécimaux, sans nom ni numéro lisible.
5. Refaire 1 à 4 sur `/formation/#inscription` (nom vide). Attendu : T4 et un e-mail.
6. Refaire sur Chrome Android, Chrome ordinateur, Firefox, Safari iOS si disponible.

**T-15 — Variantes S14**
- **a. Saisie modifiée, puis renvoi sans modification** : `/sur-mesure/` valide → T3, 1 e-mail. « Retour », changer le numéro, envoyer → T3, **2e e-mail avec le nouveau numéro**. « Retour » encore, ne rien changer, envoyer → T3, **pas** de 3e e-mail.
- **b. Retour sans modification** : après une T3, « Retour », envoyer sans rien changer → T3, pas de second e-mail. Avec une photo jointe : noter si le champ photo est encore rempli après « Retour » ; s'il est vide, un second e-mail sans photo est attendu (B-20).
- **c. Renvoi modifié en erreur, puis F5 sur la première confirmation** :
  1. Ouvrir `/sur-mesure/` dans un onglet, remplir, attendre 5 s. **Dupliquer l'onglet** (menu du navigateur) avant d'envoyer, pour garder une copie identique ; envoyer dans le 1er onglet → T3, 1 e-mail.
  2. Dans le 2e onglet (même J1), vider le téléphone, envoyer → erreur, aucun e-mail. En base : la valeur de J1 est **la même** qu'après l'étape 1.
  3. Revenir au 1er onglet (T3), F5, accepter le renvoi → T3, **aucun** e-mail.
  4. Dans le 2e onglet, saisir le téléphone et envoyer → T3, 2e e-mail.
- **d. Renvoi modifié en échec d'envoi** : comme T-7 ; après une T3, couper l'envoi, « Retour », modifier, envoyer → T5. Rétablir l'envoi, F5 → T3 et un e-mail avec la version modifiée.
- Faire trancher par la direction de projet que le 2e e-mail de T-15 a est le comportement voulu.

**T-16 — Double appui pendant un envoi lent**
1. Préproduction avec SMTP réel ; joindre une photo de 7 à 8 Mo.
2. Appuyer deux fois sur « Envoyer ma demande » à une seconde d'écart.
3. Attendu : T3, **un** e-mail avec la photo ; `uploads/stb-temp/` vide.
4. Variante R-2 : SMTP coupé (hôte inexistant) et double appui ; noter l'écran (T3 attendu par lecture : R-2 confirmé) puis F5 : nouvel essai réel attendu.

**T-17 — Jetons posés avant le déploiement**
1. Avant de déployer `9bda3d0`, envoyer un devis valide → T3. Garder l'onglet.
2. Déployer, vider le cache, dans l'heure.
3. F5 sur l'onglet, accepter → attendu par lecture : T3 et un **second** e-mail (doublon transitoire). Noter le résultat.

**T-18 — Requête interrompue (R-4)**
1. Préproduction : `STELLBAGS_SMTP_HOTE` sur une adresse qui ne répond pas (paquets ignorés, pas refusés) ; `max_execution_time` de l'hébergement noté (souvent 30 s).
2. Envoyer un devis valide ; attendre la fin : noter l'écran (page d'erreur critique attendue si le délai PHP est dépassé).
3. En base : la ligne J1 existe-t-elle encore ? Dans `uploads/stb-temp/` : la photo est-elle restée ?
4. Rétablir le SMTP, F5 et accepter → si T3 **sans** e-mail : R-4 confirmé.

**Non-régression à rejouer** : T-5, T-6, T-7, T-8, T-9 du rapport précédent, sans changement de
procédure ; ajouter à T-5 étape 3 et T-6 étape 2 la lecture de la base (aucune ligne restante
après une erreur). T-13 (lien WhatsApp DEMO-12) et le rendu à 360 px des deux formulaires
(Chrome, mode appareil 360 × 800) restent à faire.

---

## 3. Bugs, par gravité

### Bloquant

Aucun, par lecture.

### Majeur

Aucun nouveau. **R-1 est corrigé par lecture** (S13, S13-b), sous réserve de T-11.

### Mineur

**R-4 — Requête interrompue entre `set_transient` et la libération : T3 sans e-mail au F5** (`inc/formulaires.php` l. 200 et 227-233 ; `inc/mail.php` l. 22-36). Antérieur au commit, non relevé jusqu'ici.
- Cause : le jeton est posé avant l'envoi ; si PHP s'arrête pendant l'envoi (délai d'exécution dépassé pendant une connexion SMTP qui ne répond pas ; `stellbags_smtp()` ne fixe pas `$phpmailer->Timeout`, dont la valeur par défaut serait 300 s, `À VÉRIFIER`), la libération ne s'exécute jamais. La visiteuse voit une page d'erreur, fait F5 : même saisie, jeton « déjà vu » → T3 **sans e-mail**. La photo reste aussi dans `stb-temp/` (contraire à Q9).
- Reproduction : T-18.
- Correction attendue (Back-end, à valider par l'Architecte) : fixer un délai SMTP court dans `stellbags_smtp()` (par exemple `$phpmailer->Timeout = 15;`, inférieur au délai PHP le plus courant), et/ou libérer le jeton et supprimer la photo dans une fonction enregistrée par `register_shutdown_function` quand l'état final n'a pas été atteint.

**R-2, R-3, B-4, B-13, B-15, B-16** : inchangés, toujours ouverts (voir rapport précédent).

**B-19 — Empreinte en md5 sans clé : pseudonymisation faible** (l. 123). Voir 2.4.d. Correction attendue : `wp_hash()` au lieu de `md5()`.

**B-20 — Retour arrière après T3, photo vidée par le navigateur : doublon sans photo** (l. 117-120). Voir 2.1.c. Dépend du navigateur (`À VÉRIFIER` par T-15 b). Aucune demande perdue ; pas de correction demandée, à mentionner dans la décision S14.

### Cosmétique

**B-21 — S14-a' : retour aux valeurs d'origine après une S14 → doublon exact du premier e-mail.** Très improbable.

**B-22 — Restauration de `$precedente` non atomique** (l. 231) : avec deux onglets sur la même page et deux saisies différentes envoyées en même temps, un F5 peut produire un doublon. Théorique, jamais de demande perdue.

**B-23 — Photo différente, même nom et même taille à l'octet près, prise pour la même** (l. 119). Théorique.

**B-24 — Commentaire inexact** (l. 86-87) : « conservé, une heure au plus ». Voir 2.4.d : jusqu'à la purge quotidienne en base. Correction attendue : « une heure de validité ; effacé en base à la prochaine lecture ou lors de la purge quotidienne des transients expirés ».

---

## 4. Incohérences entre agents

Les points I-1 à I-10 du rapport précédent restent à reporter (l. 490, 500, 640, 641, 666, 710,
870, 871 de `docs/architecture.md` sont **inchangés**, vérifié par `grep`). À ajouter pour R-1 :

| # | Où | À écrire | Qui |
|---|---|---|---|
| I-11 | 6.11, table des champs techniques, ligne `stellbags_jeton` (l. 641) | « Jeton à usage unique. Le transient `stellbags_jeton_<md5(jeton)>` (une heure) contient l'empreinte de la saisie visible (`stellbags_empreinte_saisie`). Même jeton et même empreinte : saisie contrôlée, aucun e-mail (double appui, F5). Empreinte différente : nouvelle demande, traitée normalement. Si aucun e-mail n'est parti (`erreur`, `echec`), le jeton est remis dans son état antérieur : supprimé s'il était neuf, empreinte précédente remise sinon. » Plus la règle de maintenance : **tout champ ajouté à un formulaire doit être ajouté à `stellbags_empreinte_saisie()`** | Architecte |
| I-12 | 6.11 ou 10.1 | Décision S14, une fois validée : « Retour arrière après une confirmation, saisie modifiée, renvoi : un second e-mail part avec la nouvelle version » ; avec la mention des doublons possibles (B-20, B-21) | Direction de projet, puis Architecte |
| I-13 | 10.1, ligne « Conservation » (l. 873) | « Aucune demande conservée ; seul un condensé (empreinte) de la saisie est gardé une heure dans un transient, effacé en base au plus tard à la purge quotidienne » (et, si B-19 est corrigé, « condensé à clé `wp_hash` ») | Architecte |
| I-14 | Table des fonctions (l. 490-500) | Ajouter `stellbags_empreinte_saisie( $genre )` — « Condensé des champs visibles nettoyés, mémorisé avec le jeton ; appelée après vérification du nonce » (`formulaires.php`) | Architecte |
| I-15 | Procédure de déploiement (11.x) | « Pendant l'heure qui suit le déploiement de `9bda3d0`, un F5 sur une confirmation obtenue avant peut renvoyer un second e-mail (jetons à `1`) » | Architecte, DevOps |
| I-16 | 10.1, ligne « Échec d'envoi » / 10.2 | Délai SMTP maximal à fixer (R-4), si la correction est retenue | Architecte |

Noms croisés vérifiés identiques entre gabarits, empreinte, traitement et architecture 6.11 :
`nom`, `telephone`, `type`, `couleurs`, `quantite`, `date`, `photo`, `message`, `niveau`,
`session`. États `ok`, `erreur`, `echec` inchangés.

---

## 5. Éléments suspects d'être inventés

Aucun. Toutes les fonctions appelées existent dans WordPress ou PHP (2.6). Points restant
`À VÉRIFIER`, sans être suspects d'invention : rendu `''` de `sanitize_text_field` sur un
tableau, purge quotidienne des transients expirés, contrôle de `$_FILES` par WPCS, délai
PHPMailer par défaut, comportement des navigateurs sur un champ fichier après « Retour ».

---

## 6. Verdict

**Validé** pour la correction de R-1, par lecture, avec les conditions suivantes avant de clore :

- **R-1 est corrigé** : après une `erreur` ou un `echec`, le jeton est remis dans l'état trouvé ;
  le retour arrière puis le renvoi corrigé envoie un e-mail (S13, S13-b). La logique « `ok`
  seulement si un e-mail est parti » est exacte. Les entrelacements A/B ne produisent au pire que
  des doublons ; aucune demande n'est perdue hors R-2.
- **S14** : le nouveau comportement (second e-mail pour une saisie modifiée) est cohérent avec
  US-42 et moins risqué que l'ancien ; **il doit être validé par la direction de projet** (2.2).
- **B1-g** : satisfait en dehors de R-2, R-3, B-4 **et de R-4**, nouveau constat mineur,
  antérieur au commit (arrêt de PHP pendant l'envoi).
- **Aucune régression** trouvée sur T-5 à T-9, E-1, E-2, B-2, les noms de champs, les états et
  l'anti-robot.
- À corriger ensuite par le Back-end, sans bloquer : B-19 (`wp_hash` au lieu de `md5`), B-24
  (commentaire), R-4 (délai SMTP).
- `docs/architecture.md` : I-1 à I-10 toujours en attente, plus I-11 à I-16.

Rien n'a été exécuté : T-11, T-15 à T-18 et la non-régression doivent passer sur une
préproduction avant de déclarer R-1 terminé en production.
