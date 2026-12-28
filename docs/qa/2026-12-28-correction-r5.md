# QA — Correction du bug R-5 (délai SMTP appliqué à l'attente des réponses)

- **Date** : 28/12/2026
- **Commit vérifié** : `fdc79c8` (branche `feat/architecture`), « fix: délai SMTP appliqué aussi à l'attente des réponses du serveur »
- **Fichier modifié** : `wordpress/wp-content/themes/stellbags/inc/mail.php` (+60/−12). Aucun autre fichier touché (`git show fdc79c8 --stat` ; `git diff 3ba4612 fdc79c8 --stat` : 1 fichier). `inc/formulaires.php` n'a pas changé depuis `9deb660` (`git log -- inc/formulaires.php`).
- **Références** : `CLAUDE.md` ; `docs/architecture.md` v0.6 (10.1, 10.2, 12.5) ; rapports `docs/qa/2026-12-22-correction-r1.md` et `docs/qa/2026-12-22-correction-r4.md` (R-5, T-18, T-20, B-25 à B-28, I-17 à I-24).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP et WordPress ne sont pas installés : **rien n'a été exécuté**.
Les conclusions viennent de la lecture du code du thème et des sources de PHPMailer copiées hors
du dépôt (dossier temporaire de session, rien n'a été versé dans le projet) :

| Fichier lu | Version réelle (constante `VERSION` lue dans le fichier) | Branche WordPress |
|---|---|---|
| `PHPMailer-6.4.php`, `SMTP-6.4.php` | **6.8.1** | 6.4 |
| `PHPMailer-6.7.php`, `SMTP-6.7.php` | **6.9.2** | 6.7 |
| `PHPMailer-trunk.php`, `SMTP-trunk.php` | **7.4.1** | tronc |
| `pluggable-trunk.php` (`wp_mail`) | — | tronc |

Les noms de fichiers ne portent pas le numéro de PHPMailer mais celui de la branche WordPress ;
j'ai lu la constante `VERSION` de chaque fichier pour confirmer que ce sont bien les versions
annoncées par le Back-end. Je n'ai pas repris ses conclusions : chaque point ci-dessous a été
relu dans ces sources.

| Vérification | Méthode |
|---|---|
| Contenu exact du correctif | `git show fdc79c8` |
| Code après le commit | Lecture intégrale de `inc/mail.php` (144 lignes) |
| Existence et visibilité de `getSMTPInstance()`, `$Timelimit` | Lecture des déclarations, trois versions |
| Écritures de `Timelimit` et de `$this->smtp` dans PHPMailer | `grep "Timelimit\s*=\|Timelimit \*=\|->smtp = "` sur les six fichiers |
| Déroulé de chaque panne | Lecture « à la main » de `smtpConnect()`, `smtpSend()`, `postSend()`, `__destruct()`, `SMTP::connect()`, `getSMTPConnection()`, `hello()`, `startTLS()`, `authenticate()`, `sendCommand()`, `get_lines()`, `data()`, `quit()`, `connected()`, trois versions |
| Appels réseau cachés | `serverHostname()`, `isValidHost()` : aucune résolution DNS (`$_SERVER['SERVER_NAME']`, `gethostname()`, `filter_var`) |
| Nombre d'e-mails par requête | `grep wp_mail` dans `inc/` : un seul appel, dans `stellbags_envoyer_demande()` ; un seul destinataire (`stellbags_email_reception()`, `inc/reglages.php:119`) |
| Filet R-4 | Relecture de `stellbags_filet_envoi()`, `stellbags_filet_envoi_arret()`, `stellbags_traiter_devis()` (l. 140-212, 436-460 de `inc/formulaires.php`) |
| Secrets, préfixes, langue | Lecture du diff |

---

## 2. Critère par critère

### 2.1 R-5 lui-même

| Point | Constat dans les sources | Statut |
|---|---|---|
| `getSMTPInstance()` est publique | `public function getSMTPInstance()` ; crée `new SMTP()` si `$this->smtp` n'est pas un objet, puis le rend (6.8.1 l. 1981, 6.9.2 l. 1988, 7.4.1 l. 2194) | **Confirmé** |
| Elle rend l'instance que `smtpConnect()` utilisera | `smtpConnect()` ne remplace l'instance que si `null === $this->smtp` (6.8.1 l. 2104, 6.9.2 l. 2146, 7.4.1 l. 2372). Les seules autres écritures de `$this->smtp` sont `setSMTPInstance()` (jamais appelée par WordPress ni par PHPMailer) | **Confirmé** |
| `Timelimit` est publique | `public $Timelimit = 300;` (SMTP 6.8.1 l. 179, 6.9.2 l. 179, 7.4.1 l. 189) | **Confirmé** |
| PHPMailer ne l'écrase pas après `phpmailer_init` | Les **seules** écritures de `Timelimit` dans les six fichiers sont les deux lignes de `SMTP::data()`. `smtpConnect()` recopie `Timeout` (`setTimeout`), pas `Timelimit`. Dans `wp_mail()`, `phpmailer_init` (l. 628) est appelé juste avant `send()` (l. 634) | **Confirmé** |
| Le doublement de `DATA END` part de notre valeur et y revient | `$savetimelimit = $this->Timelimit; $this->Timelimit *= 2; sendCommand('DATA END'…); recordLastTransactionID(); $this->Timelimit = $savetimelimit;` — aucune instruction entre les deux ne peut lever d'exception (`sendCommand` et `client_send` rendent des booléens). 15 → 30 → 15 | **Confirmé** |
| `get_lines()` utilise bien `Timelimit` pour l'attente | `stream_select( $selR, $selW, $selW, $this->Timelimit )`, puis `fgets` borné par `stream_set_timeout( $this->Timeout )` | **Confirmé** |
| Réglage réappliqué à chaque e-mail | `phpmailer_init` à chaque `wp_mail` ; de toute façon un seul envoi par requête | **Confirmé** |
| Calcul du délai | `max( 1, (int) STELLBAGS_SMTP_DELAI )`, 15 par défaut, calculé une fois et appliqué aux deux propriétés | **Confirmé** |

**Verdict 2.1 : R-5 est corrigé dans le code**, pour les trois versions de PHPMailer lues. La
version installée chez l'hébergeur reste `À VÉRIFIER` (Q-A2) : le commentaire le dit.

### 2.2 Pire cas cumulé, recalculé (délai D = 15 s, port 587, `tls`, un hôte, un destinataire)

Le « temps critique » est celui qui s'écoule **avant le retour de `wp_mail`** : c'est pendant ce
temps qu'une requête tuée laisse le jeton et la photo (le ménage se fait juste après,
`inc/formulaires.php` l. 446-451). Le `QUIT` laissé au destructeur de `$phpmailer` (variable
globale) n'a lieu qu'à la fin du script, **après** les fonctions d'arrêt et donc après le ménage.

| Panne | Déroulé dans PHPMailer (identique 6.8.1, 6.9.2, 7.4.1) | Avant retour de `wp_mail` | Requête entière | Commentaire du code |
|---|---|---|---|---|
| Hôte injoignable / paquets ignorés | `stream_socket_client` borné par `Timeout` → échec, pas de `QUIT` | **D ≈ 15 s** (+ DNS) | 15 s | 15 s : **exact** |
| Connexion acceptée, **aucun accueil** | `get_lines()` attend D → réponse vide ≠ 220 → `close()` sans `QUIT` | **D ≈ 15 s** | 15 s | 15 s : **exact** |
| **Accueil 220 reçu, puis serveur muet** | EHLO (D) → réponse vide ≠ 421 → **HELO** (D) ; le résultat de `hello()` est ignoré par `smtpConnect()` ; `tls` → `STARTTLS` (D) → échec → exception → `quit()` dans le `catch` (D) | **4 D ≈ 60 s** | 60 s | **Absent** du commentaire ; contredit « pire cas réaliste environ 45 s » (B-29) |
| Idem avec `STELLBAGS_SMTP_CHIFFREMENT` = `ssl` (465) | EHLO (D), HELO (D), `authenticate()` sort aussitôt (`server_caps` vide), `quit()` (D) | 3 D ≈ 45 s (+ poignée TLS) | 45 s | — |
| Muet après `STARTTLS` réussi | EHLO (D), HELO (D), `authenticate()` immédiat, `quit()` (D) | 3 D ≈ 45 s (+ TLS) | 45 s | — |
| Muet après `AUTH` | AUTH (D) → exception → `quit()` (D) | 2 D ≈ 30 s | 30 s | — |
| Muet après `MAIL` | MAIL (D) → exception hors `smtpConnect` → `QUIT` au destructeur | D ≈ 15 s | 30 s | — |
| Muet après `RCPT` | RCPT (D) → pas de DATA → `quit()` en ligne (D) | 2 D ≈ 30 s | 30 s | — |
| Muet après le contenu (`DATA END`) | 2 D → exception → `QUIT` (D) au destructeur, en fin de script | **2 D ≈ 30 s** | 45 s | « 30 s, puis jusqu'à 15 s pour le QUIT en fin de requête » : **exact** |
| Serveur lent à chaque étape, réponses entières juste sous D (hypothèse du commentaire) | connexion D + accueil, EHLO, STARTTLS, EHLO, AUTH (**2 ou 3** échanges : CRAM-MD5 2, LOGIN 3, PLAIN 2 ; XOAUTH2 exclu, pas d'objet OAuth), MAIL, RCPT, DATA = **9 ou 10** réponses × D + 2 D + `QUIT` D | 195 à 210 s (le `QUIT` est en ligne après un succès) | **195 à 210 s** | « 9 à 11 réponses, 195 à 225 s » : borne haute **surestimée de 15 s** (B-30 a). L'erreur vient de mon rapport R-4 (« AUTH 1 à 3 ») |

Au-delà de l'hypothèse du commentaire, deux comportements de `get_lines()` font que le cas
« théorique » n'est **pas** un plafond :

- **réponse sur plusieurs lignes** (EHLO) : `stream_select` repart avec D **entier** à chaque
  ligne, et le contrôle `time() > $endtime` n'a lieu qu'après une ligne lue. Une réponse dont les
  lignes arrivent toutes juste sous D peut donc durer environ **2 D** ;
- **ligne envoyée octet par octet** : `fgets` lit jusqu'à 511 octets ou une fin de ligne, et le
  délai du flux (`Timeout`) s'applique, d'après le fonctionnement des flux PHP, **à chaque
  lecture** et non au total. Un serveur qui envoie un octet toutes les 14 s n'est pas borné par
  PHPMailer. Déduit du code de PHP, non exécuté : `À VÉRIFIER`. Ne concerne qu'un serveur
  défaillant ou hostile.

La phrase l. 46-48 (« une ligne commencée puis interrompue peut ajouter **jusqu'à un délai de
plus** ») est juste pour une ligne interrompue une fois, pas pour une ligne envoyée au
compte-gouttes (B-30 b).

**Verdict 2.2 : partiellement exact.** Trois des quatre cas annoncés sont justes. Le chiffre qui
sert de règle de réglage (« pire cas réaliste environ 45 s ») est **faux** : un serveur qui envoie
son accueil puis se tait coûte **4 × D ≈ 60 s** avant le retour de `wp_mail`, sur la
configuration par défaut (`tls`). Avec un délai de l'hébergeur de 60 s, la marge est nulle (B-29).

### 2.3 Ce qui reste non borné

| Point | Constat | Statut | Gravité |
|---|---|---|---|
| Résolution DNS de l'hôte | Faite par `stream_socket_client` avant le délai de connexion, par le résolveur du système. Aucune autre résolution dans PHPMailer (`serverHostname()`, `isValidHost()` lus). Si l'hôte a plusieurs adresses (IPv4 + IPv6), PHP répartit, à ma connaissance, le délai de connexion entre elles (`À VÉRIFIER`) | **Confirmé : non borné par le thème** | Mineur (résolveur de l'hébergeur, en général rapide ; `À VÉRIFIER`) |
| Négociation TLS après `STARTTLS` | `stream_socket_enable_crypto()` sur une socket bloquante, sans délai passé par PHPMailer. Elle est probablement bornée par le délai de connexion conservé par la couche OpenSSL de PHP, mais je ne peux pas le confirmer sans les sources de PHP ni exécution | **`À VÉRIFIER`**, correctement marqué dans le commentaire | Mineur |
| Écriture du message | `client_send()` → `fwrite()` ligne par ligne (≤ 1 000 octets), retour non contrôlé par `data()`. Si PHP applique le délai du flux à l'écriture (`À VÉRIFIER`), c'est **par appel** : un serveur qui cesse de lire au milieu d'une photo de 8 Mo (≈ 11 Mo en base64, plus de 140 000 lignes) bloquerait D par ligne restante. Dans les deux hypothèses, l'écriture **n'est pas bornée en pratique** | **Confirmé** (le commentaire est juste) | Mineur : serveur défaillant qui garde la connexion ouverte sans lire, cas pathologique |
| « Greet delay » | L'accueil est lu par `get_lines()` avec `Timelimit` : un accueil retardé de plus de D donne une réponse vide → `connect()` rend faux → échec de **tous** les envois | **Confirmé** | Mineur : à mesurer au premier test réel (T-22) |
| Serveur lent mais fonctionnel | Nouveau comportement dû à R-5 : une réponse normale plus lente que D (ou que 2 D pour `DATA END`, par exemple analyse antivirus d'une pièce jointe de 8 Mo) échoue, alors qu'elle passait avec 300 s. Si le serveur a **pris** le message mais répond après 30 s : T5 affichée, jeton libéré, nouvel essai → **doublon** | **Confirmé par lecture**, non signalé dans le commentaire | Mineur (B-31) |
| Envoi par `mail()` (sans `STELLBAGS_SMTP_HOTE`) | Non borné, inchangé, documenté l. 63-64 | **Confirmé** | Connu (R-4, limite 2) |

### 2.4 Non-régression

| Point | Résultat | Preuve |
|---|---|---|
| Sans `STELLBAGS_SMTP_HOTE` (ou sans utilisateur, mot de passe) | **Inchangé** : retour anticipé l. 67-69, avant tout réglage ; `getSMTPInstance()` n'est même pas appelée, aucune instance SMTP créée | `inc/mail.php` l. 67-69 |
| Envoi normal | **Inchangé** tant que chaque réponse arrive en moins de 15 s (30 s pour `DATA END`) ; sinon échec, voir B-31. Réglages `Host`, `Port`, `SMTPAuth`, `Username`, `Password`, `SMTPSecure`, `From`, `FromName`, `CharSet` non touchés | diff |
| `Timeout` | Même valeur qu'au commit `9deb660` (même expression, passée par `$delai`) | diff l. 99-101 |
| Filet R-4 | **Non touché** : `inc/formulaires.php` inchangé. Effet indirect favorable : la fenêtre A3 du rapport R-4 (attente du `250` final, filet encore armé) passe de 600 s à 30 s | `git diff 3ba4612 fdc79c8 --stat` |
| T-18 (hôte qui ignore les paquets) | **Inchangé** : la panne est à la connexion, bornée par `Timeout` comme avant ; `Timelimit` n'intervient pas → ≈ 15 s | `SMTP::connect()` |
| T-5 (double appui) et S1 à S14 | **Non affectés** : logique du jeton, des états et du filet non modifiée. Seule la durée d'un échec SMTP change (plus courte), ce qui ne modifie aucune branche | diff |
| `max_execution_time` | Inchangé : avec D = 15, `getSMTPConnection()` n'appelle pas `set_time_limit()` (seulement si D > `max_execution_time`, hors Windows) | `SMTP::getSMTPConnection()` |
| Noms de champs, états, gabarits, CSS | Non touchés | diff |
| Lien WhatsApp pré-rempli | **Non testé** : le commit n'y touche pas. T-13 (rapport B-1/B-2) reste à faire sur un vrai téléphone | — |
| Rendu à 360 px | **Non testé** : le commit ne change aucune sortie visible. T-2 (premier rapport) reste à faire | — |

### 2.5 Commentaires (B-25 pour `inc/mail.php`)

Points de B-25 du rapport R-4 qui concernaient ce fichier :

| Point de B-25 | État |
|---|---|
| « temps d'attente maximal de chaque échange […] chaque réponse » (faux avant R-5) | **Corrigé** : distinction juste entre `Timeout` et `Timelimit` (l. 26-31) |
| « doit rester inférieur au délai d'exécution […] sinon PHP peut être arrêté » | **Corrigé** : l. 50-52 exactes (Linux, `set_time_limit` relevé par PHPMailer pendant la connexion) |
| « valeur par défaut (300 s) À VÉRIFIER » | **Corrigé** : 300 s confirmé pour les deux propriétés |
| Filet de `inc/formulaires.php` l. 146-148 | **Toujours ouvert** : fichier hors du commit |

Relecture ligne à ligne du nouveau texte :

| Lignes | Affirmation | Verdict |
|---|---|---|
| 23-25 | 15 s par défaut, au moins 1 s, deux réglages | Exact |
| 26-27 | `Timeout` : connexion et ligne commencée | Exact (il borne peut-être aussi la poignée TLS et les écritures : `À VÉRIFIER`, non affirmé) |
| 28-31 | `Timelimit` : chaque réponse ; doublé pour `DATA END`, le temps d'une commande | Exact |
| 32-34 | Ni DNS, ni TLS (`À VÉRIFIER`), ni écriture | Exact, correctement marqué |
| 37-38 | Injoignable 15 s ; accepte puis se tait 15 s | Exact (sans accueil) |
| 39-40 | Muet après le contenu : 30 s puis `QUIT` jusqu'à 15 s en fin de requête | Exact |
| 41-45 | « 9 à 11 réponses », « 195 à 225 s » | **Inexact** : 9 ou 10, 195 à 210 s ; et pas un plafond (2.2) — B-30 a |
| 46-48 | Ligne interrompue : « jusqu'à un délai de plus » | **Incomplet** : pas de borne pour une ligne au compte-gouttes — B-30 b |
| 50-52 | `max_execution_time` sous Linux, relevé par PHPMailer | Exact |
| 52-55 | « délai du serveur web ou de PHP-FPM : s'il interrompt la requête, aucune fonction d'arrêt ne s'exécute » | **Imprécis** : vrai si le processus PHP est **tué** ; un délai du serveur web (mandataire) coupe souvent seulement la visiteuse, et PHP finit son ménage (rapport R-4, 2.1.b, ligne X) — B-30 c |
| 56-58 | « Le pire cas réaliste ci-dessus (environ 45 s) » | **Faux** : 60 s (2.2) — B-29 |
| 59-61 | Greet delay | Exact |
| 63-64 | Sans SMTP, `mail()` non borné | Exact |
| 82-84 | « 0 lèverait la limite de l'attente des réponses » | **Faux** : `stream_select( …, 0 )` interroge sans attendre (le manuel PHP réserve l'attente illimitée à `null`) ; avec 0, chaque réponse serait lue vide et **tout envoi échouerait** immédiatement. Sans conséquence sur le code (protégé par `max( 1, … )`) — B-30 d |
| 86-97 | Visibilités, valeurs par défaut, `smtpConnect()` ne remplace pas l'instance, seule écriture de `Timelimit`, versions lues, `phpmailer_init` avant chaque envoi | Exact (vérifié 2.1) |

Aucune affirmation inventée ; deux chiffres faux (B-29, B-30 a), une phrase fausse (B-30 d),
deux imprécisions (B-30 b, c). Rien d'invérifié qui ne soit marqué `À VÉRIFIER`, hormis la
nuance B-30 c.

### 2.6 `CLAUDE.md`

| Règle | Résultat |
|---|---|
| Aucun secret (règle 7) | **Satisfait** : seuls les exemples déjà présents (`smtp.exemple.net`, `'…'`) |
| Préfixes | **Satisfait** : aucune fonction ni constante nouvelle ; `STELLBAGS_SMTP_DELAI` déjà préfixée |
| Langue du code | **Satisfait** : variable `$delai`, français sans accent, comme le reste du fichier |
| Commentaires en français | Oui ; exactitude : voir 2.5 |
| `À COMPLÉTER` / `À VÉRIFIER` plutôt qu'une valeur inventée | **Satisfait** (Q-A2 pour le délai de l'hébergeur et la version de PHPMailer) |
| Message de commit | **Satisfait** : `fix: …` en français |
| Une tâche = un livrable | **Satisfait** : un seul fichier |

### 2.7 Tests manuels sur un vrai WordPress

Pré-requis : préproduction ou WordPress local au commit `fdc79c8` ou plus récent ; cache vidé ;
navigation privée déconnectée ; accès à la base (requête de lecture des jetons, rapport R-1, 2.7)
et à `wp-content/uploads/stb-temp/` ; un chronomètre ; `ncat` (fourni avec Nmap) sur la machine
qui joue le faux serveur. Noter pour chaque étape : durée de la requête, écran, e-mails reçus,
ligne de jeton, contenu de `stb-temp/`.

**Attention si le WordPress de test tourne sous Windows** : `max_execution_time` y compte le
temps réel, et PHPMailer ne le relève pas sous Windows. Avec la valeur courante (30 s), les cas de
45 et 60 s se termineraient par une erreur fatale « Maximum execution time exceeded » au lieu de
T5. Régler `max_execution_time` à 120 dans `php.ini` pour ces tests, ou faire les tests sur la
préproduction Linux.

**T-20 (révisé) — Serveur qui accepte la connexion puis se tait (R-5)**
1. Dans `wp-config.php` : `STELLBAGS_SMTP_HOTE` = adresse de la machine du faux serveur,
   `STELLBAGS_SMTP_PORT` = `2525`, utilisateur et mot de passe quelconques (faux), sans
   `STELLBAGS_SMTP_DELAI`.
2. **20-a, aucun accueil.** Sur la machine du faux serveur : `ncat -l -k 2525`. Envoyer un devis
   valide avec une photo de 1 Mo, après 5 s d'attente.
   Attendu : **T5 au bout d'environ 15 s**, lien WhatsApp ; aucun e-mail ; **aucune ligne** de
   jeton ; `stb-temp/` **vide**. Le terminal `ncat` n'affiche rien (PHPMailer ne parle pas
   avant l'accueil).
3. **20-b, accueil puis silence.** Arrêter `ncat`, lancer
   `ncat -l -k 2525 --sh-exec "printf '220 test ESMTP\r\n'; cat >&2; sleep 600"`. Même envoi.
   (`cat >&2` affiche dans le terminal ce que PHPMailer envoie ; sans `>&2`, ces commandes
   repartiraient vers PHPMailer comme de fausses réponses et fausseraient le test.)
   Attendu : **T5 au bout d'environ 60 s** (EHLO, HELO, STARTTLS, QUIT : 4 × 15 s), mêmes
   contrôles. Le terminal affiche les quatre commandes, chacune environ 15 s après la
   précédente. Si la requête est coupée avant (504 ou page blanche) : relever la durée exacte,
   c'est le délai de l'hébergeur (Q-A2), puis contrôler jeton et `stb-temp/` (B-29).
4. **20-c, muet après le contenu.** Arrêter `ncat`. Dans `wp-config.php`, ajouter
   `define( 'STELLBAGS_SMTP_CHIFFREMENT', '' );` (pas de TLS : le faux serveur ne le gère pas).
   Lancer :
   `ncat -l 2525 --sh-exec "printf '220 t\r\n250-t\r\n250 AUTH PLAIN\r\n334 \r\n235 ok\r\n250 ok\r\n250 ok\r\n354 go\r\n'; cat >&2; sleep 600"`
   (les réponses sont envoyées d'avance ; PHPMailer les lit une par une, dans l'ordre).
   Même envoi. Attendu : la page **T5 arrive au bout d'environ 30 s** ; le terminal affiche le
   message entier, puis le point final, puis **QUIT** juste après ; la requête se termine
   environ 15 s plus tard (le navigateur peut continuer à « charger » jusque-là). Jeton absent,
   `stb-temp/` vide dès l'affichage de T5.
5. **20-d, délai réglé.** Ajouter `define( 'STELLBAGS_SMTP_DELAI', 5 );` et refaire 20-a, 20-b,
   20-c : attendu **5 s, 20 s, 10 s** (+ 5 s de `QUIT`). Si 20-a donne 5 s mais 20-b reste à
   300 s ou plus, `Timelimit` n'est pas appliqué (R-5 non corrigé sur cette version de
   PHPMailer : relever `PHPMailer::VERSION`).
6. **Contre-épreuve** (facultative) au commit `3ba4612` : 20-a dure **300 s** ou est coupée par
   le serveur.
7. Retirer `STELLBAGS_SMTP_CHIFFREMENT` et `STELLBAGS_SMTP_DELAI`, rétablir le vrai SMTP.
8. Variante inscription : refaire 20-a sur `/formation/#inscription`.

**T-22 — Vrai serveur SMTP : greet delay et durée de `DATA END` (B-31)**
1. Préproduction, vrai SMTP de l'hébergeur. Créer temporairement
   `wp-content/mu-plugins/stb-test-smtp.php` (**jamais en production**, supprimé après) :
   ```php
   <?php
   // TEST QA R-5 — à supprimer après le test. Jamais en production.
   add_action( 'phpmailer_init', function ( $phpmailer ) {
   	$phpmailer->SMTPDebug   = 4;
   	$phpmailer->Debugoutput = 'error_log';
   }, 99 );
   ```
   (`SMTPDebug` et `Debugoutput` sont des propriétés publiques de PHPMailer ; le niveau 4 inclut
   les lectures de `get_lines()`. Le journal contiendra l'identifiant SMTP en clair à ce niveau :
   **vider le journal après le test**.)
2. Envoyer un devis avec une photo de **8 Mo**. Dans le journal PHP, relever l'heure de
   connexion, de l'accueil `220`, du point final et de la réponse `250` qui le suit.
3. Attendu : accueil en moins de 15 s, `250` final en moins de 30 s. Si l'un dépasse la moitié de
   ces valeurs, le signaler à l'Architecte avant la mise en ligne (choix de
   `STELLBAGS_SMTP_DELAI`).
4. Supprimer le fichier de test et vider le journal.

**T-18 (non-régression) — Hôte qui ignore les paquets**
Rejouer T-18 du rapport R-4 (2.7), étapes 1 à 7 : attendu inchangé, T5 au bout d'environ 15 s
(5 s avec `STELLBAGS_SMTP_DELAI` = 5), aucune ligne de jeton, `stb-temp/` vide ; puis, SMTP
rétabli, F5 → T3 et un e-mail avec la photo.

**T-5 (non-régression) — Double appui**
Rejouer T-5 du rapport B-1/B-2 avec le vrai SMTP : un seul e-mail, T3, `stb-temp/` vide, durée de
la requête du même ordre qu'avant le commit (quelques secondes). Puis variante avec le faux
serveur de 20-a : premier envoi en échec au bout de 15 s, la page affichée est celle de la seconde
requête (T3, R-2 connu) ; aucune ligne de jeton après la fin de la première requête.

---

## 3. Bugs, par gravité

### Bloquant

Aucun, par lecture.

### Majeur

Aucun.

### Mineur

**B-29 — Le « pire cas réaliste » donné comme règle de réglage est sous-estimé : 60 s, pas 45 s** (`inc/mail.php` l. 36-40 et 56-58).
- Constat : un serveur qui envoie son accueil `220` puis se tait coûte EHLO + HELO + STARTTLS +
  QUIT = **4 × D** avant le retour de `wp_mail`, soit 60 s avec D = 15 (configuration par défaut
  `tls`) ; 45 s avec `ssl`. Le cas n'est pas listé ; le chiffre de 45 s retenu pour comparer au
  délai de l'hébergeur est donc trop bas. De plus, pour « muet après le contenu », le temps qui
  compte pour le jeton et la photo est 30 s, pas 45 : le `QUIT` du destructeur vient après le
  ménage.
- Effet : si le DevOps choisit D d'après la règle écrite, avec un hébergeur qui **tue** les
  requêtes à 60 s (valeur courante des délais FastCGI), un serveur dans cet état reproduit R-4
  (jeton laissé, F5 → T3 sans e-mail, photo dans `stb-temp/`).
- Reproduction : T-20, étape 20-b.
- Correction attendue (Back-end) : ajouter le cas « accueil reçu puis silence : 4 × délai, 60 s
  avec 15 s » et remplacer la règle par « 4 × `STELLBAGS_SMTP_DELAI` doit rester sous le délai de
  l'hébergeur, avec une marge » (par exemple D ≤ 10 s si l'hébergeur coupe à 60 s). Le choix de
  la valeur par défaut (15 ou 10) revient à l'Architecte (I-25).

**B-31 — Faux échec possible sur un serveur lent mais fonctionnel, avec doublon au nouvel essai** (`inc/mail.php` l. 99-102 ; non documenté).
- Constat : avec 15 s par réponse et 30 s pour `DATA END`, un serveur qui accepte le message mais
  répond `250` au-delà de 30 s (analyse d'une pièce jointe de 8 Mo, serveur chargé) fait afficher
  T5 alors que l'e-mail part ; le jeton est libéré (échec) ; un nouvel essai envoie un second
  e-mail. Contrepartie attendue de R-5, jamais une perte.
- Reproduction : non reproductible à la demande ; T-22 mesure la marge réelle.
- Correction attendue : aucune dans le code à ce stade ; le documenter dans l'en-tête et dans
  l'architecture (I-26), et ajuster D si T-22 montre une marge faible.

### Cosmétique

**B-30 — Quatre inexactitudes restantes dans les commentaires de `inc/mail.php`.**
- a) l. 41-43 : « 9 à 11 réponses », « 195 à 225 s » → **9 ou 10** (AUTH : 2 ou 3 échanges),
  **195 à 210 s**. L'erreur vient de mon rapport R-4 (« AUTH 1 à 3 échanges ») : je la corrige
  ici. Ajouter que ce n'est pas un plafond (réponse EHLO sur plusieurs lignes : jusqu'à environ
  2 délais).
- b) l. 46-48 : « jusqu'à un délai de plus » → vrai pour une ligne interrompue une fois ; une
  ligne envoyée au compte-gouttes n'est pas bornée (`À VÉRIFIER`).
- c) l. 52-55 : « aucune fonction d'arrêt ne s'exécute » → seulement si le processus PHP est
  **tué** ; un délai du serveur web peut ne couper que la visiteuse.
- d) l. 82-84 : « 0 lèverait la limite de l'attente des réponses » → **faux** : 0 ferait échouer
  chaque réponse immédiatement. Supprimer la parenthèse ou écrire « 0 ferait échouer chaque
  réponse ».
- Correction attendue (Back-end), sans changement de code.

### Statut des constats précédents

- **R-5** : **corrigé dans le code** (commit `fdc79c8`), en attente de T-20.
- **R-4** : toujours **corrigé partiellement** : pannes de connexion et serveur muet maintenant
  bornées ; reste ouvert, par nature, pour une requête tuée par l'hébergeur avant le ménage
  (DNS, TLS, écriture, ou délai de l'hébergeur inférieur à 4 × D). À ne clore qu'après T-18, T-19
  et T-20.
- **B-25** : fermé pour `inc/mail.php` (sauf B-29, B-30) ; **ouvert** pour `inc/formulaires.php`
  l. 146-148.
- **B-26, B-27, B-28, B-24, R-2, R-3, B-4, B-13, B-15, B-16, B-19, B-20** : inchangés, ouverts.
  B-26 : la fenêtre concernée passe de 600 s + 300 s à 30 s, le constat reste vrai.

---

## 4. Incohérences entre agents

`docs/architecture.md` v0.6 ne contient encore ni `STELLBAGS_SMTP_DELAI`, ni `Timelimit`, ni R-5
(`grep` : aucun résultat) ; l. 1013 et 1032 décrivent toujours l'état d'avant R-4. Les points I-17
à I-24 du rapport R-4 restent à reporter. **I-17** doit être écrit dans sa version « après R-5 »
(les deux propriétés sont maintenant réglées). En complément :

| # | Où | À écrire | Qui |
|---|---|---|---|
| I-25 | 10.2, ligne `STELLBAGS_SMTP_DELAI` (créée par I-17) | Règle de réglage : « une panne d'un seul échange peut coûter jusqu'à **4 fois** le délai avant la fin de l'envoi (accueil reçu puis silence : EHLO, HELO, STARTTLS, QUIT), soit 60 s avec 15 s ; choisir le délai pour que 4 fois sa valeur reste sous le délai de l'hébergeur (Q-A2), avec une marge ». Arbitrer la valeur par défaut (15 ou 10 s) | Architecte |
| I-26 | 10.1, « Envoi interrompu » (réécrit par I-20) | Ajouter : délai appliqué à la connexion **et** à chaque réponse (R-5, commit `fdc79c8`) ; restent non bornés : résolution DNS, écriture du message, négociation TLS (`À VÉRIFIER`) ; contrepartie : un serveur lent (> 15 s par réponse, > 30 s pour la fin du message) fait échouer l'envoi, avec doublon possible au nouvel essai (B-31) ; un « greet delay » supérieur au délai fait échouer tous les envois | Architecte |
| I-27 | 12.5 | **R-5** dans « Corrigés dans le code, en attente des tests » (commit `fdc79c8`, T-20) ; **R-4** reste « partiellement » ; ajouter B-29, B-30, B-31 dans « Autres constats » ; B-25 réduit à `inc/formulaires.php` | Architecte |
| I-28 | 11.4 (tests avant mise en ligne) et 12.2 Q-A2 | Ajouter T-20 et T-22 à la recette de préproduction ; Q-A2 : relever aussi la version de WordPress installée (donc de PHPMailer) et noter si les tests locaux se font sous Windows (`max_execution_time` en temps réel) | Architecte, DevOps |

Aucun nom croisé nouveau : le commit n'introduit ni fonction, ni constante, ni champ.
`STELLBAGS_SMTP_DELAI` est écrit de la même façon dans le code et dans mes rapports.

---

## 5. Éléments suspects d'être inventés

Aucun. Tout ce que le commit utilise existe et a été lu dans les sources :

| Élément | Statut |
|---|---|
| `PHPMailer::getSMTPInstance()` (publique) | **Confirmé** 6.8.1, 6.9.2, 7.4.1 |
| `SMTP::$Timelimit` (publique, 300 s) | **Confirmé** 6.8.1, 6.9.2, 7.4.1 |
| `PHPMailer::$Timeout` (publique, 300 s) | **Confirmé** 6.8.1, 6.9.2, 7.4.1 |
| Doublement pour `DATA END` dans `SMTP::data()` | **Confirmé** 6.8.1, 6.9.2, 7.4.1 |
| Action `phpmailer_init` appelée avant `send()` | **Confirmé** (tronc) |
| `SMTPDebug`, `Debugoutput` (utilisés seulement dans T-22, pas dans le code) | Propriétés publiques de PHPMailer, connues ; non relues ligne à ligne ici : `À VÉRIFIER` avant le test |
| `ncat --sh-exec` (outil de test, hors code) | Option de Nmap/ncat connue ; `À VÉRIFIER` sur la version installée (`ncat --help`) |

Restent **À VÉRIFIER**, sans être suspects d'invention : version de PHPMailer installée chez
l'hébergeur ; borne de la négociation TLS ; application du délai du flux aux écritures et
lecture « par appel » de `fgets` ; répartition du délai de connexion entre plusieurs adresses ;
durée de la résolution DNS ; délai de l'hébergeur et nature de la coupure (processus tué ou
connexion coupée).

---

## 6. Verdict

**À corriger** (commentaires et documentation seulement ; le code de R-5 est juste).

- **R-5** : **corrigé dans le code**. `Timelimit` est public, réglé sur l'instance que
  `smtpConnect()` utilisera, jamais réécrit par PHPMailer sauf le doublement temporaire de
  `DATA END`, qui part de notre valeur et y revient. Vérifié dans les trois versions.
- **Pire cas** : trois des quatre chiffres sont exacts ; le « pire cas réaliste » est **60 s, pas
  45 s** (accueil reçu puis silence), et c'est ce chiffre qui sert à choisir le délai (B-29,
  mineur). Le pire cas théorique vaut 195 à 210 s, et n'est pas un vrai plafond (B-30).
- **Non borné** : DNS, écriture du message (confirmés) ; négociation TLS (`À VÉRIFIER`) ; greet
  delay et serveur lent font maintenant échouer l'envoi (B-31). Tous mineurs.
- **Non-régression** : aucune régression trouvée par lecture (sans SMTP, envoi normal sous les
  délais, filet R-4, T-5, T-18, S1 à S14).
- **`CLAUDE.md`** : respecté.
- **Non testés ici** : lien WhatsApp pré-rempli et rendu à 360 px (le commit n'y touche pas ;
  T-13 et T-2 restent à faire).

Rien n'a été exécuté. R-5 ne peut être clos qu'après T-20 (20-a à 20-d) sur une préproduction ;
R-4 après T-18, T-19 et T-20.
