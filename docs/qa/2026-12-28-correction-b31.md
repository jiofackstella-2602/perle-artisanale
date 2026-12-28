# QA — Correction B-31 (contrepartie du délai SMTP documentée dans `inc/mail.php`)

- **Date** : 28/12/2026
- **Commit vérifié** : `2ded278` (branche `feat/architecture`), « docs: contrepartie du délai SMTP documentée dans mail.php ». `HEAD` = `2ded278`, arbre de travail propre.
- **Fichier modifié** : `wordpress/wp-content/themes/stellbags/inc/mail.php` (+10/−0). Aucun autre fichier (`git show 2ded278 --stat`).
- **Références** : `CLAUDE.md` ; `docs/architecture.md` v0.8 (10.1, 10.2, 11.4 T-22, 12.1 Q-A14, 12.5, 12.6) ; `docs/specifications.md` (T5, Q9) ; mes rapports `docs/qa/2026-12-28-correction-r5.md` (2.3, 3 : B-31) et `docs/qa/2026-12-28-corrections-b29-b30.md`.
- **Commande** : documenter la contrepartie dans l'en-tête, **sans correction de code** (`docs/architecture.md` 12.5, ligne B-31).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement** : PHP et WordPress ne sont pas installés. **Rien n'a été exécuté**, `php -l` compris. Tout vient de la lecture du diff, du fichier, de `inc/formulaires.php` et des sources de PHPMailer copiées hors du dépôt (dossier temporaire de session : `SMTP-6.4.php` = 6.8.1, `SMTP-6.7.php` = 6.9.2, `SMTP-trunk.php` = 7.4.1, mêmes noms pour `PHPMailer-*.php`, et `pluggable-trunk.php`). Je n'ai pas repris l'auto-évaluation du Back-end.

| Vérification | Méthode |
|---|---|
| Contenu exact du changement | `git show 2ded278` ; `git diff 2ded278^ 2ded278 -U0` |
| Aucune ligne exécutable touchée | Lignes `+`/`−` du diff extraites dans un fichier temporaire, puis : nombre de `+` (10) et de `−` (0) ; recherche des lignes ajoutées qui ne commencent **pas** par ` *` suivi d'une espace ou d'une fin de ligne (résultat vide) ; recherche de `*/`, `?>`, `<?` dans les lignes ajoutées (résultat vide) ; nombre de retours chariot `\r` avant et après (0 et 0) ; premiers octets du fichier (`<?p`, pas de BOM) |
| Bloc de commentaire fermé | `grep -n '/\*\|\*/'` sur le fichier entier : ouverture l. 14 (`/**`), fermeture l. 89 (` */`), aucun `*/` entre les deux ; les autres blocs (2-8, 105-123, 131-140, 156) sont inchangés |
| Seuils D et 2 × D | `SMTP::get_lines()` (`stream_select( …, $this->Timelimit )`, sortie sur réponse vide) et `SMTP::data()` (`$this->Timelimit *= 2` autour de `sendCommand('DATA END', '.', 250)`), trois versions |
| Échec remonté jusqu'à T5 | `PHPMailer::smtpSend()` (`data()` faux → `throw new Exception(… 'data_not_accepted' …)`, 6.8.1 l. 2053, 6.9.2 l. 2095, 7.4.1 l. 2321) ; `wp_mail()` (`new WP_PHPMailer( true )` l. 289, `catch` → `return false` l. 660-673) ; `stellbags_traiter_devis()` / `…_inscription()` (`inc/formulaires.php` l. 442-458, 524-534) |
| « Le jeton est libéré » | `stellbags_traiter_formulaires()` l. 302-321 et `stellbags_remettre_jeton()` l. 135-141 |
| Cohérence documentaire | Lecture de `docs/architecture.md` v0.8 l. 1044-1100 (10.1), 1151 (10.2), 1245 (T-22), 1283 (Q-A14), 1327-1413 (12.5), 1415-1424 (12.6) ; `grep` de toutes les références à des numéros de ligne de `inc/mail.php` dans le document |
| Orthographe, secrets | Lecture mot à mot des 9 lignes ajoutées ; `grep` mot de passe dans le fichier |

---

## 2. Critère par critère

### 2.1 Aucun changement de comportement — **satisfait** (par lecture)

- Hunk unique `@@ -76,0 +77,10 @@` : **10 lignes ajoutées, 0 retirée**, insérées entre l'ancienne ligne 76 (` *` vide après le « greet delay ») et l'ancienne ligne 77 (` * Ce délai ne s'applique qu'à l'envoi par SMTP…`).
- Les 10 lignes commencent toutes par ` *` (9 lignes de texte, 1 ligne ` *` vide en l. 86). Elles sont toutes à l'intérieur du docblock ouvert l. 14 et fermé l. 89.
- Le texte ajouté ne contient **ni `*/`** (qui fermerait le bloc trop tôt), **ni `?>`**, ni `<?`. Le caractère `×` (l. 79) est de l'UTF-8 sans effet dans un commentaire.
- Aucune fin de ligne changée (0 `\r` avant et après), pas de BOM ajouté.
- Conséquence : le code exécutable (l. 90-129 et 141-169) est identique octet pour octet à celui de `0f0aa79`, seulement décalé de 10 lignes. Le seul risque restant est une erreur de syntaxe, que je ne vois pas et que `php -l` doit confirmer.

**Contrôle à faire dès que PHP est disponible** (QA ou DevOps), depuis la racine du dépôt :
```
php -l wordpress/wp-content/themes/stellbags/inc/mail.php
```
Attendu : `No syntax errors detected in wordpress/wp-content/themes/stellbags/inc/mail.php`. Version de PHP : au moins 8.0 (Q-A2).

### 2.2 Exactitude du texte ajouté (D = `STELLBAGS_SMTP_DELAI`, 15 s par défaut)

| Lignes | Affirmation | Constat dans les sources | Verdict |
|---|---|---|---|
| 77-78 | « un serveur lent mais fonctionnel échoue désormais là où il passait avec 300 s » | Avant R-5 (`fdc79c8`), `Timelimit` gardait sa valeur par défaut 300 s (`public $Timelimit = 300;`, trois versions), soit 300 s par réponse et **600 s** pour `DATA END`. Le `Timeout` déjà réduit par R-4 ne joue pas ici : `fgets` ne s'exécute qu'après que `stream_select` a vu des données | **Exact** pour les réponses ordinaires ; **approximatif** pour la fin du message (600 s, pas 300 s). Voir B-34 a), facultatif |
| 78-80 | Échec si une réponse dépasse D, ou 2 × D pour la fin du message | `stream_select( $selR, $selW, $selW, $this->Timelimit )` ; rien reçu dans ce délai → `break`, réponse vide → code attendu absent → `sendCommand` rend faux. `data()` double `Timelimit` uniquement autour de `DATA END`, puis le remet. Identique en 6.8.1, 6.9.2, 7.4.1 | **Exact**. Pour une réponse sur plusieurs lignes (EHLO), le seuil s'applique à chaque ligne ; c'est déjà dit l. 52-53 (« environ 2 × le délai »), pas de contradiction |
| 79-80 | « par exemple analyse d'une photo de 8 Mo jointe » | Une photo, 8 Mo au maximum : `docs/specifications.md` l. 686 et Q9 | **Exact** (exemple, pas affirmation mesurée). La formulation « antivirus » de mon rapport n'est pas reprise : voir 2.3 |
| 80 | « donne un échec (T5) » | `data()` faux → exception `data_not_accepted` → `wp_mail` attrape et rend `false` → `$envoye` faux → état `echec` (`inc/formulaires.php` l. 457 et 533) → T5 (`docs/specifications.md` l. 771) | **Exact** |
| 80-81 | « Si le serveur a déjà pris le message, l'e-mail part quand même » | Seul le cas `DATA END` peut concerner un message déjà transmis : un dépassement sur l'accueil, EHLO, AUTH, MAIL ou RCPT arrive avant l'envoi du contenu (`smtpSend()` : MAIL, RCPT, puis `data()`). La phrase est conditionnelle, donc juste. Que le serveur livre un message dont il n'a pas pu confirmer la réception dépend du serveur : c'est le cas habituel des doublons SMTP | **Exact** (conditionnel) |
| 81 | « T5 est affiché à tort » | « le message T5 » : masculin, comme dans la spécification l. 351 | **Exact** |
| 81 | « le jeton est libéré » | Après `stellbags_traiter_devis()` (ou `…_inscription()`), l'état est `echec` ; comme la requête a elle-même enregistré le jeton (`! $deja_vu`), l. 319-321 appellent `stellbags_remettre_jeton( $cle, $precedente )` : jeton neuf → `delete_transient` ; jeton d'une autre saisie (S14) → empreinte précédente remise. Dans les deux cas, la même saisie renvoyée n'est plus vue comme un double appui | **Exact** au sens utile. Strictement, le jeton est « remis dans son état antérieur » ; « libéré » est le terme déjà employé en 10.1 (l. 1083) et suffit |
| 81-82 | « un nouvel essai de la visiteuse envoie un doublon » | F5 (même jeton, même saisie) : `get_transient` rend faux (ou l'ancienne empreinte, différente) → nouvel envoi. Nouvelle saisie : même résultat. T5 invite à réessayer (« Réessayez ou écrivez-nous sur WhatsApp ») | **Exact** |
| 82 | « Jamais de perte » | Le mécanisme ne peut produire que : succès réel (T3), ou `echec` (T5), que l'e-mail soit parti ou non. Il n'y a pas de chemin où un délai dépassé donne T3 sans e-mail : `wp_mail` ne rend vrai que si `send()` est allé au bout sans exception. Si le serveur n'a pas pris le message, la visiteuse le sait (T5) | **Exact**, au sens du projet (aucune confirmation sans e-mail) |
| 83-84 | Arbitrage : la règle de réglage (B-29) tire D vers le bas, B-31 vers le haut | Mot pour mot l'idée de 10.1 l. 1097-1098 ; « la règle de réglage ci-dessus » renvoie bien aux l. 59-72, situées au-dessus | **Exact** |
| 84-85 | « Mesure par T-22 ; valeur par défaut : question ouverte (Q-A14). Détail dans docs/architecture.md, 10.1 » | T-22 existe (l. 1245, rapport R-5 2.7) ; Q-A14 existe (l. 1283) ; 10.1 contient le paragraphe « Contrepartie » (l. 1080-1086) | **Exact**. Redite de Q-A14, déjà cité l. 71-72 : sans gravité |

**Verdict 2.2** : aucune affirmation fausse. Une approximation (300 s au lieu de 300 s / 600 s pour la fin du message), facultative à corriger.

### 2.3 Cohérence avec `docs/architecture.md` v0.8

| Point de 10.1 / 12.5 / 12.6 | Commentaire | Statut |
|---|---|---|
| Contrepartie : serveur lent, seuils D et 2 × D, T5 à tort, jeton libéré, doublon, jamais de perte (l. 1080-1084) | Tout repris, mêmes termes | **Cohérent** |
| « passait avec 300 s » (l. 1080-1081) | Même formulation | **Cohérent** (même approximation des deux côtés : B-34 a) |
| Greet delay dans le même paragraphe (l. 1084-1085) | Resté dans le paragraphe précédent (l. 73-75), juste au-dessus | **Cohérent** (placement différent, contenu identique) |
| Règle de réglage et arbitrage (l. 1088-1100) | Résumé l. 83-85 avec renvoi à 10.1 | **Cohérent** |
| 12.5, ligne B-31 : « à documenter dans l'en-tête de `inc/mail.php` » | Fait l. 77-85 | **Satisfait** |
| 12.6, `inc/mail.php` : « Restent des omissions : B-31 et B-32 » | B-31 n'est plus une omission | Document à mettre à jour (I-39) |

**Les quatre écarts signalés par le Back-end** :

1. **« antivirus » non repris** (« analyse d'une photo de 8 Mo jointe » au lieu de « analyse antivirus d'une pièce jointe de 8 Mo ») : **acceptable**. « antivirus » venait de mon rapport R-5 comme exemple, non vérifié chez l'hébergeur ; un exemple plus général (analyse antivirus ou antispam, serveur chargé) est même plus prudent. 10.1 dit d'ailleurs aussi « analyse d'une pièce jointe », sans « antivirus ».
2. **Seuils de T-22 absents** (accueil > D/2, `250` final > D) : **acceptable**. Ce sont des critères de recette, pas une description du code ; ils sont dans 10.1 (l. 1098-1100) et dans T-22, et le commentaire y renvoie. Les recopier créerait un troisième endroit à tenir à jour.
3. **Exemple des 74 s absent** : **acceptable**. Il justifie le mot « nettement » de la règle de réglage (B-29, I-35), pas la contrepartie B-31 ; il n'était pas dans la commande. Il est en 10.1 l. 1094-1095.
4. **Greet delay « à contrôler au premier test réel »** (l. 75) alors que 10.1 dit « T-22 mesure la marge réelle » : **acceptable**, pas une contradiction. T-22 est précisément le premier test réel sur le serveur de l'hébergeur (étape 2 : heure de l'accueil `220`). Écrire « (T-22) » à la fin de la l. 75 serait plus précis : B-34 b), facultatif.

Aucun de ces écarts n'est gênant.

### 2.4 `CLAUDE.md`

| Règle | Résultat |
|---|---|
| Aucun secret (règle 7) | **Satisfait** : le texte ajouté ne contient ni hôte, ni identifiant, ni mot de passe. Les seules occurrences de `MOTDEPASSE` sont l'exemple existant `'…'` (l. 19) et le nom de la constante (l. 91, 99), inchangés |
| Orthographe | **Satisfait** : relu mot à mot, aucune faute (accords « affiché », « libéré » avec T5 et jeton, masculins ; « e-mail », « visiteuse », « arbitrage », « désormais »). Tournure un peu lourde « une photo de 8 Mo jointe » (« une photo jointe de 8 Mo » se lit mieux), sans faute |
| Langue | **Satisfait** : commentaire en français, aucun code touché |
| Ne rien inventer | **Satisfait** : chaque renvoi (B-29, B-31, T5, T-22, Q-A14, 10.1, 8 Mo) existe dans les documents |
| Une tâche = un livrable | **Satisfait** : un fichier, un paragraphe, rien d'autre |
| Message de commit | **Satisfait** : `docs: …` en français, type adapté à un changement de commentaire seul |

### 2.5 Tests obligatoires de ma fiche

- **Rendu à 360 px** : **non testé**. Le commit ne change aucune sortie visible. T-2 (premier rapport) reste à faire.
- **Lien WhatsApp pré-rempli** : **non testé**. Le commit n'y touche pas. T-13 (rapport B-1/B-2) reste à faire sur un vrai téléphone.
- **Aucun test manuel nouveau** : le comportement ne change pas (2.1). T-22 reste la mesure du risque décrit, inchangée.

### 2.6 Exception de clôture (`docs/architecture.md` 12.5, l. 1366-1371)

| Condition de l'exception | B-31 |
|---|---|
| « un point qui ne modifie que des commentaires » | **Oui** : la correction demandée pour B-31 était uniquement documentaire (12.5 : « Aucune correction de code demandée ») et le commit ne modifie qu'un commentaire |
| La QA a prouvé sur le diff qu'aucune ligne exécutable n'a changé | **Oui** (2.1) |
| Chaque bloc de commentaire est fermé | **Oui** (2.1 : l. 14 → l. 89, aucun `*/` ajouté) |
| `php -l` passé | **Non** : PHP absent |

**Conclusion** : B-31 remplit les conditions. Il est **« clos sous réserve de `php -l` »**, comme B-29 et B-30.

**Réserve à écrire avec la clôture** : ce qui est clos, c'est le **constat documentaire**. Le **risque** lui-même (faux T5 et doublon sur un serveur lent) n'est pas supprimé : il est assumé par conception et reste suivi par **T-22** (mesure avant la mise en ligne) et **Q-A14** (valeur par défaut). L'Architecte doit l'écrire, pour qu'on ne lise pas « B-31 clos » comme « plus de doublon possible ».

---

## 3. Bugs, par gravité

### Bloquant

Aucun.

### Majeur

Aucun.

### Mineur

Aucun nouveau. **B-31 documenté** (commit `2ded278`), vérifié par lecture.

### Cosmétique

**B-34 — Deux précisions facultatives dans le commentaire de `inc/mail.php`** (l. 77-78 et 75 ; et `docs/architecture.md` 10.1 l. 1080-1081 pour a).
- a) « là où il passait avec 300 s » : pour la fin du message, l'ancienne limite était **600 s** (300 s doublés par `SMTP::data()`). Formulation exacte : « avec 300 s (600 s pour la fin du message) ». Même approximation dans 10.1 ; la ligne R-5 de 12.5 (l. 1383) écrit déjà « 300 s, 600 s pour la fin du message ».
  - Reproduction : lecture de `SMTP::data()` (`$this->Timelimit *= 2`) avec `public $Timelimit = 300;`.
- b) l. 75 « à contrôler au premier test réel » : ajouter « (T-22) », comme le paragraphe B-31 et 10.1 l. 1085-1086.
- Effet : aucun sur le code ni sur la compréhension du risque. **Aucune correction exigée** ; à faire seulement si l'on retouche ces lignes, en même temps que B-32 et B-33.

### Statut des constats liés

- **B-31** : **documenté** dans l'en-tête (l. 77-85), commit `2ded278`. **Clos sous réserve de `php -l`** (2.6), avec la réserve sur le risque, suivi par T-22 et Q-A14.
- **B-29, B-30** : inchangés (clos sous réserve de `php -l`). Le `php -l` à passer est le même fichier : un seul contrôle clôt les trois points.
- **B-32, B-33** : inchangés, facultatifs.
- **R-4, R-5, B-25 (`inc/formulaires.php`), B-26, B-27, B-28** : inchangés.

---

## 4. Incohérences entre agents

Aucune contradiction entre le commentaire et `docs/architecture.md` v0.8 (2.3). Aucun nom nouveau : ni fonction, ni constante, ni champ.

**Numéros de ligne de `inc/mail.php` cités dans `docs/architecture.md`** (recherche faite sur tout le document). Décalage : **+10 à partir de l'ancienne ligne 77** (le texte est inséré après l'ancienne ligne 76).

| Ligne du document | Référence | Ancienne → nouvelle | À changer |
|---|---|---|---|
| 1384 (B-29) | en-tête lignes 41-43 et 59-66 | inchangées | Non |
| 1385 (B-30) | en-tête lignes 46-57 et 66-70 | inchangées | Non |
| 1385 (B-30) | bloc de `stellbags_smtp()` **lignes 95-99** | → **105-109** (contrôlé : ancienne 95 = `/*`, nouvelle 105 = `/*`) | **Oui** |
| 1403 (B-31) | greet delay lignes 73-75 | inchangées | Non (la phrase entière disparaît, I-37) |
| 1403 (B-31) | **lignes 114-117** (calcul de `$delai`, `Timeout`, `Timelimit`) | → **124-127** (contrôlé : `$delai` l. 124, `Timeout` l. 126, `Timelimit` l. 127) | **Oui** |
| 1404 (B-32) | en-tête lignes 32-34 et 42 | inchangées | Non |
| 1412 (B-33) | lignes 55-57 | inchangées | Non |

Seules **deux** références bougent. Aucune autre référence à une ligne de `inc/mail.php` dans le document (`inc/formulaires.php` et `front-page.php` ne sont pas concernés).

À reporter par l'Architecte :

| # | Où | À écrire |
|---|---|---|
| I-37 | 12.5, ligne **B-31** | La retirer de « Ouverts, non corrigés » et la placer avec B-29 et B-30 : « Contrepartie de R-5 documentée dans l'en-tête, sans changement de code (prouvé par la QA sur le diff). **Clos sous réserve de `php -l`** (exception ci-dessus) » ; fichier : `inc/mail.php`, en-tête **lignes 77-85** (code concerné : lignes **124-127**) ; commit **`2ded278`** ; tests : « aucun sur WordPress (commentaires seulement) ; `php -l` ; relu par la QA, rapport `docs/qa/2026-12-28-correction-b31.md`, verdict Validé ». Ajouter : « le risque (faux T5, doublon) reste assumé et suivi par T-22 et Q-A14 ». Supprimer « **Toujours absent de l'en-tête après `0f0aa79`** : seul le « greet delay » y est cité (lignes 73-75), ni T5 à tort ni le doublon » |
| I-38 | 12.5, ligne **B-30** | « bloc de `stellbags_smtp()` lignes 95-99 » → **105-109** |
| I-39 | 12.6, ligne « `inc/mail.php`, commentaires d'en-tête et de `stellbags_smtp()` » (l. 1423) | « Restent des omissions, pas des contradictions : B-31 et B-32 » → « Reste une omission facultative : B-32 (B-31 documenté, commit `2ded278`) » |
| I-40 | Titre de 12.5 (l. 1327, « au commit `0f0aa79` ») ; liste des rapports (l. 1360-1363) ; Sources (l. 31-32) | Commit de référence → `2ded278` ; ajouter `docs/qa/2026-12-28-correction-b31.md` ; Sources : code relu au commit `2ded278` |
| I-41 | 10.1, paragraphe « Contrepartie » (l. 1080) (facultatif) | Ajouter « documenté dans l'en-tête de `inc/mail.php` (commit `2ded278`) » ; et, avec B-34 a), « 300 s (600 s pour la fin du message) » |
| I-42 | En-tête du document | Mentionner `2ded278` et B-31 dans l'historique (v0.8.1 ou v0.9, au choix) |

Rien à changer en 10.2 (l. 1151), en 11.4 (T-22, l. 1245), ni dans Q-A14 (l. 1283) : ils ne citent pas de numéro de ligne et restent justes.

---

## 5. Éléments suspects d'être inventés

Aucun. Éléments cités par le texte ajouté :

| Élément | Statut |
|---|---|
| Seuil D par réponse (`SMTP::$Timelimit`, `stream_select`) | **Confirmé** en 6.8.1, 6.9.2, 7.4.1 (`get_lines()`) |
| Doublement pour la fin du message (`SMTP::data()`) | **Confirmé** en 6.8.1 (l. 789), 6.9.2 (l. 809), 7.4.1 (l. 915) |
| Ancienne valeur 300 s | **Confirmé** (`public $Timelimit = 300;`) ; 600 s pour `DATA END` (B-34 a) |
| Échec → `wp_mail` faux | **Confirmé** (`WP_PHPMailer( true )`, `catch` → `return false`, `pluggable-trunk.php`) |
| État `echec`, `stellbags_remettre_jeton()` | **Confirmés** (`inc/formulaires.php` l. 135-141, 319-321, 457, 533) |
| T5, photo de 8 Mo | **Confirmés** (`docs/specifications.md` l. 351, 686, 771, Q9) |
| B-29, T-22, Q-A14, 10.1 | **Existent** (`docs/architecture.md` l. 1384, 1245, 1283, 1080) |

Reste `À VÉRIFIER`, sans soupçon d'invention : le comportement d'un serveur SMTP réel qui finit d'accepter un message après le départ du client (livraison ou abandon). Le texte reste juste dans les deux cas, puisqu'il est au conditionnel (« Si le serveur a déjà pris le message »). La durée réelle de l'accueil et du `250` final relève de T-22.

---

## 6. Verdict

**Validé** pour B-31.

- **Aucun changement de comportement** : prouvé sur le diff (10 lignes ` *` ajoutées, 0 retirée, aucun `*/`, `?>` ni changement de fin de ligne ; bloc l. 14-89 fermé). `php -l wordpress/wp-content/themes/stellbags/inc/mail.php` reste à passer quand PHP sera disponible.
- **Texte exact** : seuils D et 2 × D, échec remonté jusqu'à T5, jeton remis par `stellbags_remettre_jeton()`, doublon au nouvel essai, « jamais de perte » : tous vérifiés dans PHPMailer 6.8.1, 6.9.2, 7.4.1, dans `wp_mail()` et dans `inc/formulaires.php`. Une approximation, « 300 s » (600 s pour la fin du message), cosmétique et facultative (B-34).
- **Aligné sur `docs/architecture.md` v0.8** : aucune contradiction ; les quatre écarts signalés par le Back-end sont acceptables.
- **Exception de clôture** : remplie. B-31 est **clos sous réserve de `php -l`**, et le risque reste suivi par T-22 et Q-A14.
- **Dans le document** : I-37 à I-40 sont à reporter par l'Architecte (I-41, I-42 facultatifs). Seules deux références de ligne changent : B-30 95-99 → 105-109, B-31 114-117 → 124-127.
- **Non testés ici**, car le commit n'y touche pas : rendu à 360 px (T-2) et lien WhatsApp pré-rempli (T-13).
