# QA — Corrections B-29 et B-30 (commentaires du délai SMTP)

- **Date** : 28/12/2026
- **Commit vérifié** : `0f0aa79` (branche `feat/architecture`), « fix: commentaires du délai SMTP alignés sur l'architecture »
- **Fichier modifié** : `wordpress/wp-content/themes/stellbags/inc/mail.php` (+33/−18), seul fichier du commit (`git show 0f0aa79 --stat`).
- **Références** : `CLAUDE.md` ; `docs/architecture.md` v0.7 (10.1, 10.2, 12.1 Q-A14, 12.2 Q-A2, 12.5, 12.6) ; rapport `docs/qa/2026-12-28-correction-r5.md` (2.2, 2.5, 3).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP n'est pas installé : **rien n'a été exécuté**, pas même
`php -l`. Les conclusions viennent de la lecture du diff, du fichier entier après le commit
(159 lignes) et des sources de PHPMailer copiées hors du dépôt (dossier temporaire de session :
`PHPMailer-6.4.php`/`SMTP-6.4.php` = **6.8.1**, `PHPMailer-6.7.php`/`SMTP-6.7.php` = **6.9.2**,
`PHPMailer-trunk.php`/`SMTP-trunk.php` = **7.4.1**, constante `VERSION` relue ; `pluggable-trunk.php`
pour `wp_mail`). Je n'ai pas repris l'auto-évaluation du Back-end.

| Vérification | Méthode |
|---|---|
| Contenu exact du changement | `git show 0f0aa79` |
| Aucune ligne exécutable modifiée | 1) filtre des lignes `+`/`-` du diff qui ne commencent pas par `*` (après espaces) : **aucune** ; 2) même filtre sur `git diff -w` : 0 ligne ; 3) les deux versions du fichier (`0f0aa79~1` et `0f0aa79`) passées dans un filtre qui retire tout le texte compris entre `/*` et `*/`, puis comparées (`diff`, lignes vides ignorées) : **identiques** |
| Fermeture des commentaires | `grep -n '/\*\|\*/'` sur le fichier après le commit : ouvertures l. 2, 14, 95, 121, 146 ; fermetures l. 8, 79, 113, 130, 146. Chaque `/*` a son `*/`, aucun `*/` à l'intérieur du texte ajouté, aucun `/*` imbriqué |
| Exactitude des chiffres | Relecture dans les trois versions de PHPMailer de `smtpConnect()` (calcul de `$tls`, préfixe `ssl://`, `hello()`, `startTLS()`, `authenticate()`, `catch` → `quit()`), `SMTP::hello()`, `sendHello()`, `authenticate()` (contrôle de `server_caps`, mécanismes et nombre d'échanges), `get_lines()`, `quit()`, `getSMTPConnection()` (`set_time_limit`, `PHP_OS`), `smtpClose()`, `__destruct()` |
| Cohérence avec le document | Lecture de `docs/architecture.md` l. 1044-1160 (10.1, 10.2), 1266-1290 (12.1, 12.2), 1324-1412 (12.5, 12.6) |
| Langue, secrets | Lecture du texte ajouté, mot par mot |

---

## 2. Critère par critère

### 2.1 Aucun changement de comportement

| Point | Résultat | Statut |
|---|---|---|
| Lignes `+`/`-` du diff hors commentaire | 0 (toutes commencent par ` *` ou `\t *`) | **Satisfait** |
| Code identique hors commentaires (comparaison après retrait des blocs `/* … */`) | Identique, ligne à ligne | **Satisfait** |
| Blocs de commentaire fermés | En-tête l. 14-79, bloc intérieur l. 95-113 ; aucun `*/` dans le texte ajouté ; le bloc intérieur commence toujours par `/*` (et non `/**`), comme avant | **Satisfait** |
| Lignes de code au bon endroit | `$delai` l. 114, `Timeout` l. 116, `Timelimit` l. 117, `add_action` l. 119 (anciennement 99, 101, 102, 104 : décalage de +15, cohérent avec 33 − 18) | **Satisfait** |
| Syntaxe PHP | **Non vérifiable ici** (PHP absent). Contrôle à faire dès que PHP est disponible : `php -l wordpress/wp-content/themes/stellbags/inc/mail.php`, attendu « No syntax errors detected ». Le risque est très faible : un commentaire mal fermé aurait été vu par le contrôle des délimiteurs ci-dessus | **Non vérifiable** |

### 2.2 Exactitude des affirmations nouvelles ou modifiées (D = délai, 15 s par défaut)

| Affirmation (lignes après le commit) | Constat dans les sources (identique en 6.8.1, 6.9.2, 7.4.1 sauf mention) | Statut |
|---|---|---|
| l. 36-38 : durées comptées « avant le retour de wp_mail », ménage juste après ; 15 s, 587, `tls`, un hôte | Cadre du tableau 2.2 du rapport R-5 et de 10.1 (qui ajoute « un destinataire », sans effet sur les chiffres cités ici) | **Exact** |
| l. 39 : injoignable ou paquets ignorés ≈ 15 s | Inchangé, vérifié en R-5 (`stream_socket_client` borné par `Timeout`) | **Exact** |
| l. 40 : connexion acceptée, aucun accueil ≈ 15 s | `get_lines()` attend D, réponse vide ≠ 220, fermeture sans `QUIT` | **Exact** |
| l. 41-42 : accueil reçu puis silence ≈ **60 s (4 × D : EHLO, HELO, STARTTLS, QUIT)** | `hello()` : EHLO (D, réponse vide) → `helo_rply` ≠ `421` → HELO (D) ; `sendHello()` met `server_caps` à `null`. Avec `tls`, `$tls` vient de `SMTPSecure` (et non de `getServerExt('STARTTLS')`) → `startTLS()` (D) → faux → exception → `catch` → `quit()` (D, `sendCommand('QUIT')`). 4 D | **Exact** (B-29 corrigé) |
| l. 42 : ≈ **45 s (3 × D) avec `ssl`, port 465** (nouveau) | Préfixe `ssl://`, `$tls = false` ; EHLO (D), HELO (D) ; `startTLS` non appelé ; `authenticate()` rend faux **sans rien envoyer** (`if (!$this->server_caps)` : « Authentication is not allowed before HELO/EHLO », 6.8.1 l. 504, 6.9.2 l. 524, 7.4.1 l. 571) → exception → `quit()` (D). 3 D | **Exact**, avec une omission : la poignée TLS de `ssl://`, faite dans la connexion, s'ajoute (non chiffrée, `À VÉRIFIER`, voir B-32) |
| l. 43 : ce cas fixe la règle | Conforme à 10.1 (l. 1067) et 10.2 | **Exact** |
| l. 44-45 : muet après le contenu ≈ 30 s, puis QUIT jusqu'à 15 s « en fin de script, après le ménage » | `DATA END` à 2 D → exception dans `smtpSend()` → `wp_mail` rend faux ; le `QUIT` vient de `__destruct()` → `smtpClose()` de l'objet global, détruit en fin de script. En 7.4.1, `quit()` saute le `QUIT` si `state === 'DATA'` ; ici `state` vaut `'DATA END'` (`sendCommand` l. 1204), le `QUIT` est donc bien envoyé. « Jusqu'à » couvre tous les cas | **Exact** |
| l. 46-49 : **9 ou 10 réponses**, AUTH en 2 ou 3 échanges, **195 à 210 s** | Réponses : accueil, EHLO, STARTTLS, EHLO, AUTH (PLAIN 2, CRAM-MD5 2, LOGIN 3 ; XOAUTH2 exclu, aucun objet OAuth réglé ; liste `['CRAM-MD5', 'LOGIN', 'PLAIN', 'XOAUTH2']` relue dans les trois versions, aucun autre mécanisme en 7.4.1), MAIL, RCPT, DATA = 9 ou 10. 15 + 9×15 + 30 + 15 = 195 ; 15 + 10×15 + 30 + 15 = 210 | **Exact** (B-30 a corrigé) |
| l. 49 : « Ce n'est pas un plafond » | Voir les deux lignes suivantes | **Exact** |
| l. 52-53 : réponse EHLO sur plusieurs lignes ≈ **2 × D** (nouveau dans le code) | `get_lines()` : `stream_select(…, $this->Timelimit)` repart avec D entier à chaque ligne ; `$endtime = time() + Timelimit` n'est contrôlé (`time() > $endtime`) qu'**après** une ligne lue. Ligne 1 juste sous D → on continue ; ligne 2 juste sous 2 D → `time() > $endtime` → arrêt. ≈ 2 D (à la seconde près, `time()` est entier). Vaut pour toute réponse sur plusieurs lignes ; EHLO est le cas réaliste. Le chiffre figure déjà dans 10.1 (l. 1071) et dans le rapport R-5 (2.2) | **Exact** |
| l. 53-55 : ligne commencée puis interrompue **une fois** : jusqu'à un délai de plus | `stream_select` rend la main dès le premier octet ; `fgets` attend ensuite la fin de ligne, chaque attente bornée par `stream_set_timeout( Timeout )` ; une seule interruption → `fgets` rend la ligne partielle après D, `timed_out` → arrêt. + D | **Exact** (B-30 b corrigé) |
| l. 55-57 : ligne au compte-gouttes **non bornée** (`À VÉRIFIER`) | Juste en pratique. Précision : `fgets( …, MAX_REPLY_LENGTH )` avec `MAX_REPLY_LENGTH = 512` rend la main au plus tard après 511 octets, puis le contrôle `time() > $endtime` arrête la lecture. Une réponse est donc bornée **en théorie** à environ 512 × D (≈ 2 h avec 15 s), ce qui revient à « non bornée » face au délai d'un hébergeur. Mon rapport R-5 disait « pas borné par PHPMailer » : à nuancer de la même façon. Comportement des flux de PHP déduit, non relu dans les sources de PHP : le `À VÉRIFIER` est justifié | **Exact en pratique** ; nuance facultative (B-33) |
| l. 59-64 : règle « 4 × le délai nettement sous le délai du serveur web ou de PHP-FPM », non `max_execution_time` ; PHPMailer relève la limite pendant la connexion « hors Windows » | `getSMTPConnection()` : `if (strpos(PHP_OS, 'WIN') !== 0)` puis `set_time_limit($timeout)` si `0 !== $max && $timeout > $max` (6.8.1 l. 440-444, 6.9.2 l. 458-462, 7.4.1 l. 492-496). Règle identique à 10.1 (l. 1087-1092) et 10.2 | **Exact** (B-29 corrigé). « hors Windows » est un ajout juste |
| l. 64-66 : hébergeur à 60 s → 15 s sans marge, 10 s au plus | 4 × 15 = 60 ; 4 × 10 = 40. Identique à 10.1 (« D ≤ 10 s ») | **Exact**. Remarque : « nettement » est nécessaire, car une étape lente mais réussie s'ajoute aux 4 D (accueil reçu à 14 s puis silence : ≈ 74 s). Ni le code ni le document ne donnent ce chiffre ; la règle reste juste |
| l. 66-68 : processus PHP **tué** → aucune fonction d'arrêt | Un processus tué par un signal non intercepté (cas d'un délai de PHP-FPM, d'après le fonctionnement connu de FPM) n'exécute ni fonction d'arrêt ni destructeur. Non relu dans les sources de PHP-FPM | **Exact** (B-30 c corrigé) ; comportement de l'hébergeur `À VÉRIFIER`, bien marqué |
| l. 68-70 : coupure de la seule visiteuse (504) sans tuer PHP → ménage normal à la fin de l'envoi | PHP ne voit la déconnexion qu'en écrivant sur la sortie ; `wp_mail` et le ménage qui le suit (rapport R-5, `inc/formulaires.php` l. 446-451) ne produisent aucune sortie. Même si la déconnexion était vue plus tard, un abandon par la visiteuse exécute les fonctions d'arrêt. Le ménage a donc lieu | **Exact** ; `À VÉRIFIER` (Q-A2) justifié : on ne sait pas lequel des deux cas l'hébergeur applique |
| l. 70-72 : `À COMPLÉTER` (Q-A2), valeur par défaut 15 ou 10 s (Q-A14) | Q-A2 (12.2) et Q-A14 (12.1) existent et disent la même chose | **Exact** |
| l. 96-99 : « 0 ferait en plus échouer chaque réponse (attente nulle, réponse lue vide), donc tout envoi » | `stream_select( …, 0 )` interroge sans attendre ; `$endtime` reste à 0 (`if ($this->Timelimit > 0)`). Juste après l'envoi d'une commande, la réponse n'est pas encore arrivée : lecture vide, code attendu absent, échec. Seule exception théorique : une réponse déjà dans le tampon au moment de l'interrogation, impossible en pratique sur un réseau. Valeur de toute façon inatteignable (`max( 1, … )` l. 114) | **Exact en pratique** (B-30 d corrigé) |
| l. 96-98 (inchangé) : « une valeur nulle ou négative […] ferait échouer toute connexion » | Non modifié par ce commit. Pour une valeur négative, l'effet sur `stream_socket_client` et `stream_select` (PHP 8 refuse peut-être un délai négatif par une erreur plutôt que par un échec) n'a pas été vérifié | `À VÉRIFIER`, sans conséquence (inatteignable) ; hors périmètre de B-30 |

### 2.3 Cohérence avec `docs/architecture.md` v0.7

| Sujet | Commentaire de `inc/mail.php` | Document | Écart |
|---|---|---|---|
| 60 s, 4 × D, accueil puis silence | l. 41-43 | 10.1 l. 1067 ; 10.2 l. 1148 | Aucun |
| 45 s en `ssl`, 465 | l. 42 | 10.1 l. 1067 (« Avec `ssl` (port 465) : ≈ 45 s (3 × D) ») | Aucun : **déjà dans le document**, contrairement à ce que laissait supposer la demande |
| 9 ou 10 réponses, 195 à 210 s, pas un plafond | l. 46-51 | 10.1 l. 1071 | Aucun |
| EHLO sur plusieurs lignes ≈ 2 D | l. 52-53 | 10.1 l. 1071 | Aucun : **déjà dans le document** |
| Ligne interrompue une fois : + D | l. 53-55 | Absent de 10.1 | Le document ne le dit pas ; détail de fonctionnement, sans effet sur la règle. Ajout facultatif |
| Compte-gouttes non borné, `À VÉRIFIER` | l. 55-57 | 10.1 l. 1071 | Aucun (même nuance B-33 des deux côtés) |
| Règle 4 × D, serveur web / PHP-FPM, pas `max_execution_time`, hors Windows, exemple 60 s → 10 s | l. 59-66 | 10.1 l. 1087-1092 ; 10.2 l. 1148 | Aucun |
| Processus tué / 504 sans PHP tué, `À VÉRIFIER` Q-A2 | l. 66-70 | 10.1 l. 1111-1115 ; Q-A2 l. 1287 | Aucun : **le cas 504 est déjà dans le document** |
| Q-A14 (15 ou 10 s) | l. 71-72 | 10.1 l. 1093-1094 ; 12.1 l. 1280 | Aucun |
| 0 → chaque réponse échoue | l. 96-99 | 12.5 B-30 d, 12.6 | Aucun |
| Muet après AUTH, MAIL, RCPT | Absents | 10.1 l. 1068-1069 | Le commentaire renvoie à 10.1 pour le détail (l. 37-38) : acceptable |
| Contrepartie B-31 (serveur lent mais fonctionnel → T5 à tort, doublon) | **Absente** | 10.1 l. 1079-1085 ; 12.5 B-31 « à documenter dans l'en-tête de `inc/mail.php` » | **Écart restant**, hors de B-29/B-30 : B-31 n'était pas dans la commande. Reste ouvert (voir 3) |
| Poignée TLS de `ssl://` non chiffrée | Absente | Absente (10.1 ne cite que la négociation après `STARTTLS`) | Lacune commune (B-32) |

Le commentaire ne contredit le document sur aucun point. Les nouveautés du commentaire (45 s en
465, EHLO multiligne, 504) sont toutes déjà en 10.1.

### 2.4 Mentions `À COMPLÉTER` et `À VÉRIFIER`

| Mention | Justifiée ? | Cohérente avec le document ? |
|---|---|---|
| l. 33 `À VÉRIFIER` : négociation TLS après STARTTLS | Oui (PHPMailer ne la règle pas ; comportement de PHP non relu) | Oui (10.1 l. 1074) |
| l. 56 `À VÉRIFIER` : ligne au compte-gouttes | Oui (déduit du fonctionnement des flux de PHP, non exécuté) | Oui (10.1 l. 1071) |
| l. 70 `À VÉRIFIER (Q-A2)` : processus tué ou seule connexion coupée | Oui (dépend de l'hébergeur, inconnu) | Oui (10.1 l. 1115, Q-A2) |
| l. 71 `À COMPLÉTER` : valeur réelle selon le délai de l'hébergeur (Q-A2) | Oui (information manquante, hébergeur non choisi) | Oui (10.2, Q-A2) |
| l. 72 « question ouverte (Q-A14) » | Oui (décision de la direction) | Oui (12.1) |
| l. 110 `À VÉRIFIER (Q-A2)` : version de PHPMailer installée | Oui, inchangée | Oui (10.1 l. 1052) |

Aucune valeur inventée à la place d'une information manquante.

### 2.5 `CLAUDE.md`

| Règle | Résultat |
|---|---|
| Aucun secret (règle 7) | **Satisfait** : aucune ligne d'exemple de `wp-config.php` touchée ; le texte ajouté ne contient ni identifiant, ni mot de passe, ni hôte réel |
| Langue | **Satisfait** : commentaires en français ; relu mot par mot, aucune faute d'orthographe ou d'accord trouvée (« compte-gouttes », « c'est-à-dire », « Lequel des deux s'applique », « visiteuse »). Petite redondance l. 49-50 (« Ce n'est pas un plafond » puis « PHPMailer n'a pas de plafond global »), sans gravité |
| Code inchangé, pas de mélange de langues dans le code | **Satisfait** (aucune ligne de code touchée) |
| Une tâche = un livrable | **Satisfait** : un seul fichier, commentaires seulement |
| Message de commit | **Satisfait** : `fix: …` en français. Le type `docs` aurait aussi pu convenir, mais `fix` est défendable puisque B-29 est classé mineur |

### 2.6 Tests obligatoires de ma fiche

- **Rendu à 360 px** : **non testé**. Le commit ne change aucune sortie visible. T-2 (premier rapport) reste à faire.
- **Lien WhatsApp pré-rempli** : **non testé**. Le commit n'y touche pas. T-13 (rapport B-1/B-2) reste à faire sur un vrai téléphone.
- Aucun test manuel nouveau : le comportement ne change pas (2.1). Seul contrôle à faire quand PHP sera disponible : `php -l` (2.1).

---

## 3. Bugs, par gravité

### Bloquant

Aucun.

### Majeur

Aucun.

### Mineur

Aucun nouveau. **B-29 corrigé** (par lecture).

### Cosmétique

**B-30 corrigé** (a, b, c, d), par lecture.

**B-32 — La poignée TLS de `ssl://` (port 465) n'est citée ni dans le commentaire ni dans le document** (`inc/mail.php` l. 32-34 et 42 ; `docs/architecture.md` 10.1 l. 1067 et 1073-1074).
- Constat : avec `ssl`, la négociation TLS se fait dans `stream_socket_client` (préfixe `ssl://`), avant l'accueil. Les 45 s annoncées ne la comptent pas, et la liste « ce que ce délai ne borne pas » ne cite que la négociation après `STARTTLS`. Elle est peut-être bornée par le délai de connexion (`À VÉRIFIER`, sources de PHP non lues).
- Reproduction : lecture de `smtpConnect()` (préfixe `ssl://`, `$tls = false`) et de `SMTP::connect()` ; aucun test simple sans faux serveur TLS.
- Correction attendue, facultative : écrire « la négociation TLS (après STARTTLS, ou à la connexion avec « ssl ») » au lieu de « la négociation TLS après STARTTLS », et « ≈ 45 s, plus la négociation TLS » pour `ssl`. Architecte (10.1) puis Back-end (commentaire), pour rester alignés.

**B-33 — « non bornée » pour une ligne au compte-gouttes : vrai en pratique, borné en théorie** (`inc/mail.php` l. 55-57 ; `docs/architecture.md` 10.1 l. 1071 ; mon rapport R-5, 2.2).
- Constat : `fgets` lit au plus 511 octets (`MAX_REPLY_LENGTH = 512`, trois versions), puis `get_lines()` s'arrête sur `time() > $endtime`. Une réponse est donc bornée à environ 512 × D (≈ 2 h avec 15 s). L'erreur vient de mon rapport R-5.
- Effet : aucun ; ce plafond dépasse de loin tout délai d'hébergeur. Aucune correction exigée ; si l'on retouche ces lignes, écrire « n'est pas bornée en pratique ».

### Statut des constats liés

- **B-29** : **corrigé dans le commentaire** (commit `0f0aa79`), vérifié par lecture. Aucun test d'exécution n'est nécessaire (commentaire seulement), à part `php -l`.
- **B-30** (a, b, c, d) : **corrigé dans le commentaire** (commit `0f0aa79`), même réserve.
- **B-31** : **toujours ouvert** côté commentaire : l'en-tête de `inc/mail.php` ne dit toujours rien du serveur lent mais fonctionnel (T5 à tort, doublon au nouvel essai). Hors de la commande.
- **R-4, R-5, B-25 (`inc/formulaires.php`), B-26, B-27, B-28** : inchangés.

---

## 4. Incohérences entre agents

Aucune contradiction entre le commentaire et `docs/architecture.md` v0.7 (2.3). Aucun nom
nouveau : le commit n'introduit ni fonction, ni constante, ni champ.

À reporter dans `docs/architecture.md` par l'Architecte :

| # | Où | À écrire |
|---|---|---|
| I-29 | 12.5, tableau « Ouverts, non corrigés » | Retirer **B-29** et **B-30** et les placer dans « Corrigés dans le code, en attente des tests » avec : fichier `inc/mail.php` (en-tête l. 36-72, bloc de `stellbags_smtp()` l. 95-99), commit **`0f0aa79`**, tests : « aucun (commentaires seulement) ; `php -l` ; relu par la QA, rapport `docs/qa/2026-12-28-corrections-b29-b30.md` ». Puisqu'aucun comportement ne change, ils peuvent être **clos dès le `php -l` passé**, ce qui demande une exception écrite à la phrase « Aucun de ces points n'est clos avant le passage des tests » (l. 1362) ; à trancher par l'Architecte |
| I-30 | 12.5, liste des rapports (l. 1357-1360) et titre de la section (l. 1324, « mis à jour en v0.7 au commit `fdc79c8` ») | Ajouter `docs/qa/2026-12-28-corrections-b29-b30.md` ; mettre à jour le commit de référence (`0f0aa79`) |
| I-31 | 12.5, ligne **B-31** | Numéros de ligne périmés : « `inc/mail.php`, lignes 99-102 » → **114-117**. Préciser que l'en-tête n'en parle toujours pas après `0f0aa79` |
| I-32 | 12.6, ligne « `inc/mail.php`, commentaires d'en-tête et de `stellbags_smtp()` » | **Retirer** la ligne (contradiction levée par `0f0aa79`), ou la marquer « levée, commit `0f0aa79` » |
| I-33 | 10.1, l. 1067 et 1073-1074 (facultatif) | B-32 : poignée TLS de `ssl://` comptée en plus des 45 s et citée dans « ce que le délai ne couvre pas » (`À VÉRIFIER`) |
| I-34 | 10.1, l. 1071 (facultatif) | B-33 : « n'est pas bornée **en pratique** » ; ajout possible de la ligne interrompue une fois (+ D), que le commentaire dit et que le document ne dit pas |
| I-35 | 10.1, règle de réglage (facultatif) | Justifier « nettement » par un exemple : une étape lente mais réussie s'ajoute aux 4 D (accueil à 14 s puis silence ≈ 74 s avec 15 s) |
| I-36 | En-tête du document | Mentionner `0f0aa79` dans l'historique (v0.7.1 ou v0.8, au choix) |

---

## 5. Éléments suspects d'être inventés

Aucun. Éléments cités dans le texte modifié :

| Élément | Statut |
|---|---|
| `wp_mail`, action `phpmailer_init` | **Confirmés** (`pluggable-trunk.php` l. 628, `do_action_ref_array( 'phpmailer_init', … )`) |
| `PHPMailer::$Timeout`, `SMTP::$Timelimit`, `getSMTPInstance()`, `smtpConnect()` | **Confirmés** dans les trois versions (rapport R-5, 2.1, relus pour ce rapport) |
| EHLO, HELO, STARTTLS, QUIT, mécanismes AUTH (2 ou 3 échanges) | **Confirmés** (`SMTP::hello()`, `sendHello()`, `startTLS()`, `authenticate()`, `quit()`) |
| `max_execution_time`, relèvement par PHPMailer hors Windows | **Confirmés** (`getSMTPConnection()`, `ini_get('max_execution_time')`, `set_time_limit`, `PHP_OS`) |
| `request_terminate_timeout` (PHP-FPM) | Directive connue de PHP-FPM ; non relue dans une source ici : `À VÉRIFIER` (sans enjeu, elle est donnée comme exemple, « ou équivalent ») |
| Code HTTP 504 | Code standard (délai dépassé côté passerelle) |
| `stb-temp/`, Q-A2, Q-A14 | Existent dans le document (10.1, 12.1, 12.2) |

Restent `À VÉRIFIER`, sans soupçon d'invention : comportement de l'hébergeur à l'expiration
(Q-A2) ; borne de la négociation TLS (`STARTTLS` et `ssl://`) ; lecture « par appel » des flux de
PHP ; effet d'une valeur négative (inatteignable) ; version de PHPMailer installée.

---

## 6. Verdict

**Validé** pour B-29 et B-30.

- **Aucun changement de comportement** : prouvé par trois contrôles du diff (2.1) ; tous les
  blocs de commentaire sont fermés. `php -l` reste à passer quand PHP sera disponible.
- **Chiffres exacts** : 60 s (4 D), 45 s en `ssl` (3 D), 9 ou 10 réponses, 195 à 210 s, EHLO
  multiligne ≈ 2 D, ligne interrompue une fois + D, comportement avec 0, distinction processus
  tué / 504 : tous confirmés dans PHPMailer 6.8.1, 6.9.2 et 7.4.1.
- **Aligné sur `docs/architecture.md` v0.7** : aucune contradiction ; les nouveautés du
  commentaire figurent déjà en 10.1.
- Deux précisions cosmétiques facultatives (B-32, B-33), communes au code et au document,
  n'empêchent pas la validation. **B-31 reste ouvert** (hors de la commande).
- L'Architecte doit reporter I-29 à I-32 dans le document (I-33 à I-36 facultatifs).
- Non testés ici, car non touchés par le commit : rendu à 360 px (T-2) et lien WhatsApp
  pré-rempli (T-13).
