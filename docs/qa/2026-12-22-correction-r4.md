# QA — Correction du bug R-4 (envoi interrompu : délai SMTP et filet d'arrêt)

- **Date** : 22/12/2026
- **Commit vérifié** : `9deb660` (branche `feat/architecture`), « fix: délai d'attente SMTP et filet de sécurité si l'envoi est interrompu »
- **Fichiers modifiés** : `wordpress/wp-content/themes/stellbags/inc/formulaires.php` (+128/−6), `wordpress/wp-content/themes/stellbags/inc/mail.php` (+19). Aucun autre fichier du thème touché (`git show 9deb660 --stat` ; `git diff 9bda3d0 9deb660 --stat -- wordpress/` : 2 fichiers).
- **Références** : `CLAUDE.md` ; `docs/specifications.md` v1.1 (US-42, US-51, RG-23, Q9) ; `docs/architecture.md` v0.6 (6.1, 6.11, 10.1 « Envoi interrompu », 10.2, 11.4, 12.5) ; rapports `docs/qa/2026-12-22-corrections-e1-e2.md`, `docs/qa/2026-12-22-corrections-b1-b2.md`, `docs/qa/2026-12-22-correction-r1.md` (R-4, T-18).

---

## 1. Ce qui a été vérifié, et comment

**Limite de l'environnement.** PHP, WordPress et Python ne sont pas installés : **rien n'a été
exécuté**. Le cœur de WordPress n'est pas dans le dépôt. Pour ne pas en rester à des souvenirs,
j'ai **téléchargé et lu** les fichiers sources publics du cœur (dépôt `WordPress/wordpress-develop`,
copies de lecture dans un dossier temporaire hors du dépôt, rien n'a été versé dans le projet) :

| Fichier du cœur lu | Versions lues | Pourquoi |
|---|---|---|
| `wp-includes/PHPMailer/SMTP.php` | PHPMailer **6.8.1** (branche WP 6.4), **6.9.2** (branche WP 6.7), **7.4.1** (tronc) | `$Timeout`, `$Timelimit`, `connect()`, `get_lines()`, `set_time_limit`, `data()`, `quit()` |
| `wp-includes/PHPMailer/PHPMailer.php` | 6.8.1, 7.4.1 | `$Timeout`, `smtpConnect()`, `smtpSend()`, `getSMTPInstance()`, `__destruct()` |
| `wp-includes/pluggable.php` (`wp_mail`) | tronc | ordre `phpmailer_init` → `send()` → `wp_mail_succeeded`, exceptions attrapées |
| `wp-includes/class-wp-fatal-error-handler.php` | branche 6.4, tronc | la limite « `exit` du gestionnaire d'erreurs fatales » |
| `wp-includes/error-protection.php`, `wp-settings.php` | tronc | ordre d'enregistrement des fonctions d'arrêt |
| `wp-includes/functions.php` | tronc | `wp_delete_file()`, `_default_wp_die_handler()` |

La version de WordPress qui sera installée chez l'hébergeur n'est pas connue (Q-A2) : les trois
versions de PHPMailer lues se comportent **de la même façon** sur tous les points ci-dessous, mais
la version réellement installée reste **À VÉRIFIER**.

| Vérification | Méthode |
|---|---|
| Contenu exact du correctif | `git show 9deb660` |
| Logique après le commit | Lecture intégrale de `inc/formulaires.php` (586 lignes) et de `inc/mail.php` (96 lignes) |
| Appels des nouvelles fonctions | `grep` de `stellbags_filet_envoi`, `stellbags_remettre_jeton`, `register_shutdown_function`, `set_time_limit`, `ignore_user_abort`, `STELLBAGS_SMTP_DELAI`, `Timelimit` dans `wordpress/` et `docs/` |
| Déroulé des points d'arrêt | Déroulé « à la main » de `stellbags_traiter_formulaires()`, `stellbags_traiter_devis()`, `stellbags_traiter_inscription()`, puis de `wp_mail()` et de PHPMailer dans les sources lues |
| Non-régression E-1, E-2, B-2 | `grep` de `stellbags_logo_complet`, `stellbags_pages_sans_cache`, `DONOTCACHEPAGE`, `stellbags_titre_brut` ; `git log` de `inc/whatsapp.php`, `gabarits/`, `style.css` |
| Sorties ajoutées, secrets | `git show 9deb660 \| grep "^+"` sur `echo`, `print`, `password`, `motdepasse` : aucun résultat |
| Mon propre rapport R-1 | Relu : une erreur de ma part y est corrigée en 2.1.c (T-18) |

L'auto-évaluation du Back-end (message de commit, commentaires du code) n'a pas été reprise :
chaque affirmation a été confrontée au code du thème et aux sources du cœur.

---

## 2. Critère par critère

### 2.1 R-4 lui-même : la requête est-elle bornée ?

#### 2.1.a Ce que règle réellement `PHPMailer::$Timeout`

Constat dans les sources (identique en 6.8.1, 6.9.2, 7.4.1) :

| Étape de l'envoi | Ce qui la borne | Valeur après le commit |
|---|---|---|
| Ouverture de la connexion (`stream_socket_client`, `SMTP::getSMTPConnection`) | paramètre `$timeout` = `PHPMailer::$Timeout` | **15 s** (borné) |
| Résolution DNS de l'hôte | résolveur du système, **pas** `$Timeout` | non borné par le thème (en général quelques secondes, `À VÉRIFIER` selon l'hébergeur) |
| **Attente de chaque réponse du serveur** (`SMTP::get_lines()`) | `stream_select( …, $this->Timelimit )` **puis** `fgets` limité par `stream_set_timeout( $this->Timeout )` | **300 s** : c'est `SMTP::$Timelimit` qui borne l'attente, et le commit ne le change pas |
| Réponse finale après le contenu (`DATA END`, `SMTP::data()`) | `Timelimit` **doublé** le temps de cette commande | **600 s** |
| `QUIT` (après un envoi réussi, et dans `PHPMailer::__destruct()` après un échec) | `get_lines()` donc `Timelimit` | **300 s** |
| Négociation TLS après `STARTTLS` (`stream_socket_enable_crypto`) | dépend de PHP (délai de connexion ou délai du flux) | **À VÉRIFIER** : non réglé explicitement par PHPMailer |
| Connexion `ssl://` (port 465) | même appel que la connexion, la poignée de main TLS est faite dans `stream_socket_client` | probablement 15 s, **À VÉRIFIER** |
| Écriture du message (`fwrite` sur une socket bloquante) | délai du flux, `À VÉRIFIER` | — |

Conclusion : **`$Timeout` borne la connexion, pas l'attente des réponses.** Le commentaire de
`inc/mail.php` l. 23-24 (« temps d'attente maximal de chaque échange […] connexion, puis chaque
réponse attendue ») est **faux** pour les réponses. Le bon réglage existe et il est public :
`$phpmailer->getSMTPInstance()->Timelimit` (méthode `getSMTPInstance()` publique, propriété
`$Timelimit` publique, toutes deux confirmées dans les trois versions ; `smtpConnect()` réutilise
l'instance SMTP existante si elle a déjà été créée).

#### 2.1.b `set_time_limit()` dans `SMTP.php`

Confirmé (`SMTP::getSMTPConnection()`, les trois versions) : **hors Windows**, si
`max_execution_time` n'est pas nul, si le délai de connexion lui est **supérieur** et si
`set_time_limit` n'est pas désactivée, PHPMailer appelle `@set_time_limit( $timeout )`, ce qui
**relance** le compteur de PHP. Conséquences :

- avec la valeur par défaut d'avant le commit (300 s), PHPMailer **relevait lui-même** la limite
  de PHP à 300 s : PHP ne pouvait donc pas s'arrêter sur son délai d'exécution pendant
  l'ouverture de la connexion, contrairement à ce que supposait mon rapport R-1 ;
- avec 15 s et un `max_execution_time` courant (30 s), l'appel n'a pas lieu ;
- si `STELLBAGS_SMTP_DELAI` est un jour réglé **au-dessus** de `max_execution_time`, PHPMailer
  relève la limite. La phrase de `inc/mail.php` l. 25-28 (« doit rester nettement inférieur au
  délai d'exécution […] sinon PHP peut être arrêté pendant l'envoi ») ne décrit donc pas le
  vrai risque.

**Point capital, documenté par PHP** (note de `set_time_limit()` dans le manuel) : sous Linux,
`max_execution_time` ne compte **pas** le temps passé à attendre le réseau (« stream
operations »), seulement le temps d'exécution du script ; sous Windows, c'est le temps réel.
Un hébergement mutualisé tourne sous Linux. Donc, en production :

- une attente SMTP, même de 300 s, **ne déclenche pas** l'erreur fatale « Maximum execution
  time exceeded » ;
- ce qui interrompt une requête trop longue, c'est le **serveur** : délai de PHP-FPM
  (`request_terminate_timeout`), de LiteSpeed, d'Apache ou d'un mandataire. Selon le cas, il
  **tue** le processus (aucune fonction d'arrêt) ou **coupe seulement la connexion** de la
  visiteuse (PHP continue jusqu'au bout et fait le ménage normal). Lequel des deux s'applique
  dépend de l'hébergeur : **À VÉRIFIER** (Q-A2).

(Variante PHP compilée en ZTS avec `ZEND_MAX_EXECUTION_TIMERS` : nature de l'horloge
`À VÉRIFIER` ; c'est rare en mutualisé, où PHP-FPM est en NTS.)

#### 2.1.c Pire cas, envoi de devis avec pièce jointe (SMTP 587, STARTTLS, une seule adresse d'hôte)

Échanges attendus : accueil, EHLO, STARTTLS, (négociation TLS), EHLO, AUTH (1 à 3 échanges selon
la méthode), MAIL, RCPT, DATA, DATA END, QUIT, soit 11 à 13 attentes de réponse.

| Panne | Avant le commit | **Après le commit** | Avec la correction demandée (R-5, `Timelimit` = délai) |
|---|---|---|---|
| Hôte qui ignore les paquets (cas de T-18) | jusqu'à 300 s (connexion) | **≈ 15 s** + DNS, puis `echec` (T5) | ≈ 15 s |
| Hôte qui refuse la connexion | immédiat | immédiat | immédiat |
| Hôte qui **accepte** la connexion puis se tait (surchargé, filtrage, ralentissement volontaire) | 300 s | **300 s** | ≈ 15 s |
| Serveur muet après le contenu (`DATA END`) | 600 s (+ 300 s de `QUIT` au destructeur) | **600 s (+ 300 s)** | ≈ 30 s (+ 15 s) |
| Serveur lent à **chaque** étape, juste sous la limite (théorique) | ≈ 3 900 s | ≈ 11 × 300 + 600 s | ≈ 11 × 15 + 30 + 15 ≈ **210 s** |

**Verdict 2.1 : partiellement satisfait.** La requête est maintenant bornée à environ 15 s quand
la panne est au niveau de la **connexion** (serveur éteint, adresse fausse, paquets ignorés).
Elle **ne l'est pas** quand le serveur accepte la connexion puis ne répond pas : l'attente reste
de 300 s (600 s pour `DATA END`), au-delà du délai de n'importe quel serveur web. Ce cas
reproduit exactement R-4 (jeton laissé, F5 → T3 sans e-mail, photo dans `stb-temp/`) si
l'hébergeur tue la requête. Nouveau bug **R-5** (section 3). Même corrigé, il n'existe pas de
plafond global dans PHPMailer : le pire cas théorique d'un serveur lent à chaque étape reste
d'environ 210 s ; le cas réaliste (une seule étape en panne) passe à 15-30 s.

#### 2.1.d La constante

- `defined( 'STELLBAGS_SMTP_DELAI' ) ? max( 1, (int) STELLBAGS_SMTP_DELAI ) : 15` : 15 par
  défaut, au moins 1. **Satisfait.** Une valeur non numérique (`'abc'`) donne 1 s : tolérable,
  la constante est posée par le DevOps.
- Le réglage n'est appliqué que si `STELLBAGS_SMTP_HOTE`, `…_UTILISATEUR` et `…_MOTDEPASSE`
  sont définies (retour anticipé l. 34-36). **Satisfait.**
- Appliqué à chaque appel de `wp_mail` (le crochet `phpmailer_init` est appelé avant chaque
  `send()`, `pluggable.php`), avant `smtpConnect()`, qui fait `setTimeout( $this->Timeout )` :
  **satisfait**.
- Documentée dans l'en-tête de `inc/mail.php`, avec `À COMPLÉTER` pour la valeur réelle (Q-A2) :
  **satisfait**, sauf l'explication (2.1.a, 2.1.b), à corriger (B-25).

### 2.2 Le filet : déroulé de chaque point d'arrêt

Notation : J = jeton de la requête, E = empreinte posée par elle, P = valeur trouvée avant
(`$precedente`, faux si jeton neuf). « Arrêt PHP » = erreur fatale (mémoire épuisée, exception
non attrapée…) : les fonctions d'arrêt s'exécutent. « Tué » = processus arrêté par le serveur :
**aucune** fonction d'arrêt (limite 1, confirmée en 2.3).

Ordre réel dans le code :
`set_transient(E)` (l. 284) → **armement** {cle, precedente} (l. 286-292) → traitement →
[devis : dépôt de la photo → **armement** {fichier} (l. 416-421)] → `stellbags_envoyer_demande()`
→ **désarmement** (l. 446 / 527) → [devis : suppression de la photo l. 449-451] → résultat →
remise du jeton si état ≠ `ok` (l. 319-321) → **remise à zéro** (l. 324-331).

| # | Point d'arrêt (arrêt PHP) | Filet | Jeton après | Photo après | E-mails | F5 ensuite | Statut |
|---|---|---|---|---|---|---|---|
| A0 | Avant l'armement (contrôles, empreinte, `get_transient`) | non armé, pas de fonction d'arrêt | intact (absent ou P) | pas encore déposée | 0 | nouvel essai | Conforme |
| A0' | Entre le retour de `set_transient` et l'appel d'armement | non armé | **E reste** | — | 0 | T3 sans e-mail | Fenêtre sans entrée-sortie (une construction de tableau) : négligeable |
| A1 | Entre l'armement et l'envoi : contrôles, dépôt de la photo, construction du message | armé | **remis** (supprimé si neuf, P sinon) | **supprimée** si déjà armée | 0 | nouvel essai réel | **Conforme** |
| A1' | Pendant `wp_handle_upload()`, après le déplacement du fichier et avant l'armement {fichier} (filtres `wp_handle_upload` d'une extension) | armé (jeton seul) | remis | **reste dans `stb-temp/`** | 0 | nouvel essai | Fenêtre courte, dépend d'une extension : cosmétique |
| A2 | Pendant `wp_mail`, **avant** que le serveur ait accepté le message (construction MIME de la pièce jointe — le cas réaliste d'épuisement mémoire —, connexion, MAIL, RCPT, envoi du contenu) | armé | remis | supprimée | 0 | nouvel essai réel | **Conforme** |
| A3 | Pendant `wp_mail`, **après** acceptation du message : attente du `250` final alors que le serveur a pris le message, `QUIT`, action `wp_mail_succeeded` (une extension qui s'y accroche et plante) | **armé** | **libéré alors que l'e-mail est parti** | supprimée | 1 | **second e-mail (doublon)** | Doublon, jamais de perte. Contredit le « jamais » du commentaire l. 152-155 (B-26) |
| A4 | Entre le retour de `wp_mail` et le désarmement | — | — | — | — | — | Aucune instruction susceptible d'échouer : sans objet |
| A5 | Après le désarmement, avant la remise du jeton (suppression de la photo, `stellbags_resultat`, `stellbags_saisies`) | désarmé | si `echec` : **E reste** ; si `ok` : E (juste) | supprimée sauf arrêt dans `wp_delete_file` | 0 ou 1 | si `echec` : T3 sans e-mail | Fenêtre sans réseau (un `unlink`, des affectations) : négligeable (B-27) |
| A6 | Après la remise à zéro (affichage de la page) | désarmé, vidé | état final juste | supprimée | 0 ou 1 | normal | Conforme |
| A7 | Jeton **déjà vu** (`$envoyer` faux), avec photo | armé {fichier} seulement ; `cle` reste `''` | **non touché** (appartient à la 1re requête) | supprimée | 0 | — | **Conforme** : le filet ne peut pas libérer le jeton d'une autre requête |
| A7' | Jeton déjà vu, sans photo, ou inscription déjà vue | jamais armé, aucune fonction d'arrêt enregistrée | non touché | — | 0 | — | Conforme |
| A8 | Inscription (pas de photo), arrêt en A1/A2 | armé {cle} | remis | — | 0 | nouvel essai | Conforme |
| A9 | Devis avec photo **et** erreur de validation | la photo n'est contrôlée que s'il n'y a pas d'autre erreur (l. 412) ; si `stellbags_recevoir_photo()` refuse, elle rend `''` sans déposer → armé {cle} seulement | remis par le chemin normal, ou par le filet si arrêt | rien dans `stb-temp/` | 0 | — | Conforme |
| A10 | Jeton vide (robot ou champ retiré), avec photo | armé {fichier}, `cle` = `''` | — | supprimée | selon l'envoi | — | Conforme |
| K | **Tué** par le serveur, à n'importe quel point | rien ne s'exécute | **E reste** | **reste** | 0 ou 1 | T3 sans e-mail si aucun e-mail n'était parti | R-4 inchangé dans ce cas (limite 1) |
| X | Mandataire qui coupe la visiteuse (504) mais PHP continue | — | chemin normal à la fin de l'envoi | supprimée | selon l'envoi | F5 **pendant** que la 1re requête attend : déjà vu → T3 ; si elle échoue ensuite → T3 sans e-mail | Même mécanisme que R-2, connu |

Points demandés :

| Exigence | Résultat |
|---|---|
| Un e-mail réellement parti ne voit jamais son jeton libéré | **Non satisfait au sens strict** (A3) : entre l'acceptation du message par le serveur et le retour de `wp_mail`, le filet est encore armé. Il faut un arrêt PHP à ce moment précis (rare sous Linux, 2.1.b) ; la conséquence est un **doublon**, jamais une perte. Satisfait pour tout arrêt postérieur au retour de `wp_mail` |
| Une requête dont le jeton était déjà vu ne libère jamais le jeton d'une autre requête | **Satisfait** : la clé n'est confiée au filet que dans la branche « pas déjà vu » (l. 283-292) ; l'état est une variable statique propre à la requête PHP |
| Le filet ne peut agir qu'une fois | **Satisfait** : enregistrement unique (`$enregistre`), et `stellbags_filet_envoi_arret()` désarme avant d'agir (l. 195) |
| Il n'affiche rien | **Satisfait** : ni `echo` ni `print` ; `wp_delete_file()` fait un `@unlink` ; les fonctions de transient n'affichent rien, sauf une erreur de base de données quand `$wpdb` affiche ses erreurs (`WP_DEBUG` et `WP_DEBUG_DISPLAY`, préproduction seulement) |
| Ordre armement, désarmement, remise à zéro cohérent dans les deux traitements | **Satisfait** : même séquence dans le devis et l'inscription ; le retour anticipé sur `erreur` (l. 425-429, 503-507) laisse le filet armé jusqu'à la remise normale, ce qui est voulu. Réserve B-27 : le désarmement porte aussi sur la photo et sur un jeton d'`echec`, avant leur ménage normal |
| Retours anticipés de `stellbags_traiter_formulaires()` | Tous **avant** l'armement (nonce, pot de miel, instant, délai) : aucun ne laisse le filet armé |

**Comportement inchangé quand tout se passe bien** : le filet est armé puis désarmé et vidé ;
la fonction d'arrêt est enregistrée (une seule fois) et sort immédiatement (`! $filet['arme']`).
Coût négligeable, et seulement sur un POST de formulaire.

### 2.3 Limites annoncées par le Back-end

| Limite annoncée | Verdict | Preuve |
|---|---|---|
| 1. Requête tuée par le serveur : aucune fonction d'arrêt | **Confirmée.** Et, en production sous Linux, c'est **le cas principal** d'interruption pendant une attente SMTP (2.1.b) : le filet ne couvre donc pas le scénario qu'annonce son commentaire (« délai d'exécution dépassé pendant l'envoi »). Il couvre l'épuisement mémoire et les exceptions non attrapées | Manuel PHP (`set_time_limit`, note sur Linux) ; comportement des gestionnaires de processus `À VÉRIFIER` chez l'hébergeur |
| 2. Envoi par `mail()` sans SMTP : non borné | **Confirmée** : `stellbags_smtp()` sort avant de régler `Timeout` ; `PHPMailer::mailSend()` passe par `mail()` puis le programme `sendmail` du serveur, qui ne lit pas ce délai. En pratique `sendmail` dépose en file locale et rend la main vite (`À VÉRIFIER` chez l'hébergeur) | `inc/mail.php` l. 34-36 ; `PHPMailer::postSend()` |
| 3. Doublon possible si la fermeture SMTP bloque | **Confirmée et élargie** : (a) la fermeture (`QUIT`) attend jusqu'à **300 s** (`Timelimit`), pas 15 s ; (b) le doublon n'apparaît que si un **arrêt PHP** survient pendant cette attente (filet armé → jeton libéré → F5 → second e-mail). Si la requête est **tuée** à ce moment, le jeton reste et le F5 ne renvoie rien (juste, puisque l'e-mail est parti), mais la photo reste ; (c) même risque pendant l'attente du `250` final et dans une action `wp_mail_succeeded` (A3) | `SMTP::quit()`, `SMTP::data()`, `PHPMailer::smtpSend()`, `wp_mail()` |
| 4. Le gestionnaire d'erreurs fatales de WordPress pourrait empêcher notre fonction d'arrêt (`exit`) | **Infirmée dans la configuration par défaut.** Le gestionnaire est enregistré **avant** le thème (`wp-settings.php` → `wp_register_fatal_error_handler()` → `register_shutdown_function`), donc s'exécute avant le filet ; mais son modèle par défaut appelle `wp_die()` avec `'exit' => false` (confirmé en branche 6.4 et au tronc), et `_default_wp_die_handler()` ne fait `die()` que si `exit` est vrai. Le filet s'exécute donc ensuite. **Reste vraie** si : un fichier `wp-content/php-error.php` (gabarit d'erreur personnalisé) ou `wp-content/fatal-error-handler.php` appelle `exit`/`die` ; une extension met `exit` à vrai par le filtre `wp_php_error_args` ; une extension remplace le gestionnaire de `wp_die`. Le manuel PHP confirme qu'un `exit` dans une fonction d'arrêt empêche les suivantes | `class-wp-fatal-error-handler.php`, `error-protection.php`, `functions.php` l. 4289-4290 (tronc) |

Effet de bord relevé : avant notre filet, le gestionnaire de WordPress peut envoyer un e-mail de
**mode de récupération** à l'administrateur si l'erreur vient d'un thème ou d'une extension. Cet
envoi passe par `wp_mail`, donc par notre réglage SMTP : si c'est justement le SMTP qui est en
panne, il attend lui aussi, avant le filet. Si l'erreur est dans `wp-includes/` (PHPMailer, cas
le plus probable d'épuisement mémoire), il n'y a pas d'e-mail de récupération. `À VÉRIFIER` sur
T-19.

### 2.4 Non-régression

| # | Point | Résultat | Preuve |
|---|---|---|---|
| R-1 | Remise du jeton extraite dans `stellbags_remettre_jeton()` | **Identique** à l'ancien bloc (même condition l. 319, mêmes deux branches) | diff l. 135-141, 319-321 |
| S1-S14 | Scénarios du rapport R-1 quand l'envoi se termine | **Inchangés** : le filet est désarmé avant toute décision et vidé avant la clé `instant` ; aucune condition de la logique R-1 n'a changé | diff |
| T-5 | Double appui | Inchangé (S2, S3) ; un arrêt PHP de A pendant que B attend libère maintenant le jeton : un F5 sur la T3 de B refait un vrai essai (mieux qu'avant ; l'écran T3 sans e-mail reste R-2) | l. 281-293 |
| T-7 | F5 après un échec d'envoi | Inchangé (jeton supprimé par la remise normale) ; l'échec arrive maintenant en ≈ 15 s pour un hôte injoignable | l. 319-321 ; `inc/mail.php` l. 54 |
| T-11 | Retour arrière après erreur | Inchangé | l. 319-321 |
| Inscription | `if ( ! $envoyer \|\| stellbags_envoyer_demande(…) )` remplacé par `$envoye = ! $envoyer \|\| …` | **Même évaluation** : `\|\|` court-circuite aussi dans une affectation, aucun e-mail quand `$envoyer` est faux | l. 524 |
| Anti-robot | Pot de miel, instant signé, délai | Inchangés (code avant l. 259 non modifié) | diff |
| E-1 | `stellbags_logo_complet` | En place | `inc/affichage.php:214` |
| E-2 | `stellbags_pages_sans_cache`, `DONOTCACHEPAGE`, priorité 0 | En place | `inc/requetes.php:165-173` |
| B-2 | `stellbags_titre_brut` | En place ; `inc/whatsapp.php` non modifié depuis `8fc4d18` | `git log -- inc/whatsapp.php` |
| Noms de champs et d'états | `stellbags_genre`, `stellbags_<genre>_nonce`, `stellbags_instant`, `stellbags_signature`, `stellbags_jeton`, `stellbags_site`, champs visibles ; `ok`, `erreur`, `echec`, `instant` | **Inchangés** | diff ; gabarits non modifiés |
| Lien WhatsApp pré-rempli | Non touché par le commit | Non testé ici (T-13 du rapport B-1/B-2 toujours à faire) | `git diff 9bda3d0 9deb660 --stat -- wordpress/` |
| Rendu à 360 px | Le commit ne change **aucune sortie visible** (ni gabarit, ni CSS, ni texte) | Non testé ici ; T-2 du premier rapport reste à faire | idem |
| Page vue après un arrêt PHP | Page « erreur critique » de WordPress (500), **pas T5** ni lien WhatsApp | Antérieur au commit ; contraire à l'esprit de US-42 (« si l'envoi échoue, T5 avec un lien WhatsApp »). Voir I-23 | `class-wp-fatal-error-handler.php` |

### 2.5 Fonctions, propriétés et syntaxe

| Élément | Constat | Statut |
|---|---|---|
| `PHPMailer::$Timeout` | Propriété publique, entier, **300** par défaut ; transmise à `SMTP::setTimeout()` et à `SMTP::connect()` dans `smtpConnect()` | **Confirmé** (6.8.1, 7.4.1). Version installée `À VÉRIFIER` |
| `SMTP::$Timelimit` | Propriété publique, **300** par défaut ; borne `stream_select()` dans `get_lines()` ; doublée pour `DATA END` | **Confirmé** (6.8.1, 6.9.2, 7.4.1). **Non réglée par le commit** (R-5) |
| `PHPMailer::getSMTPInstance()` | Publique, crée l'instance si besoin | **Confirmé** |
| `set_time_limit()` dans `SMTP.php` | Dans `getSMTPConnection()`, hors Windows, si `$timeout > max_execution_time` | **Confirmé** |
| `register_shutdown_function( callable )` | PHP 4+ ; fonctions appelées dans l'ordre d'enregistrement ; un `exit` dans l'une arrête les suivantes ; non appelées si le processus est tué | **Confirmé** (manuel PHP) |
| `Throwable` | Interface PHP 7.0+ ; attrape `Exception` et `Error`. Une erreur fatale (mémoire, délai) n'est **pas** un `Throwable` : le `try` ne protège que contre une exception levée pendant le ménage | **Confirmé** |
| `static $filet = array( … )` | Initialisation statique par un tableau littéral : autorisée de longue date (expression constante) | **Confirmé** |
| `array_intersect_key()`, `array_merge()` | PHP 5.1+ ; clés chaînes : les valeurs de `$modif` remplacent, les clés inconnues sont ignorées | **Confirmé** |
| `wp_delete_file( $file )` | WordPress 4.2+ ; filtre `wp_delete_file`, puis `@unlink` ; rend un booléen depuis 6.7 (non utilisé ici) | **Confirmé** (source lue) |
| `delete_transient`, `set_transient`, `HOUR_IN_SECONDS` | — | **Confirmé** (rapport R-1) |
| Action `wp_mail_succeeded` | WordPress 5.9+, appelée **dans** le `try` de `wp_mail()` qui n'attrape que `PHPMailer\PHPMailer\Exception` | **Confirmé** (source lue) |
| `// phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch` | Code d'erreur du sniff `EmptyStatement` de PHP_CodeSniffer | Confirmé par connaissance ; non exécuté (pas de `phpcs.xml`). Le `catch` contient `unset( $e )` : il n'est pas vide, l'annotation est superflue (sans effet) |

**Version minimale de PHP pour ce commit : 7.0** (`Throwable`, `??` déjà présent). Le thème exige
déjà PHP 8.0 (`str_starts_with`, architecture 1.4) : **pas de changement**.

Aucune extension ajoutée. Aucune fonction ni propriété inventée.

### 2.6 `CLAUDE.md`

| Règle | Résultat |
|---|---|
| Aucun secret (règle 7) | **Satisfait** : seuls des exemples (`smtp.exemple.net`, `'…'`) déjà présents, et `define( 'STELLBAGS_SMTP_DELAI', 15 )`, qui n'est pas un secret |
| Préfixes `stellbags_`, `STELLBAGS_` | **Satisfait** (`stellbags_remettre_jeton`, `stellbags_filet_envoi`, `stellbags_filet_envoi_arret`, `STELLBAGS_SMTP_DELAI`) |
| Langue du code : un seul registre par fichier | **Satisfait** : noms français sans accent (`filet`, `arme`, `cle`, `precedente`, `fichier`, `enregistre`, `modif`), comme le reste de `formulaires.php` et de `mail.php` |
| Commentaires en français, exacts | Français : oui. **Exactitude : non** sur quatre points (B-25, B-26) |
| `À COMPLÉTER` plutôt qu'une valeur inventée | **Satisfait** : valeur réelle du délai renvoyée à Q-A2 |
| Message de commit | **Satisfait** : `fix: …` en français |
| Une tâche = un livrable | **Satisfait** : seuls `inc/mail.php` et `inc/formulaires.php` touchés |

### 2.7 Tests manuels sur un vrai WordPress

Pré-requis : préproduction (ou WordPress local) au commit `9deb660` ou plus récent ; WP Super
Cache actif et vidé ; navigation privée, déconnectée ; adresse de réception consultable ; accès
à la base pour lire les jetons (requête du rapport R-1, 2.7) et au dossier
`wp-content/uploads/stb-temp/`. Noter pour chaque étape : heure de début et de fin de la requête
(durée), écran, nombre d'e-mails, ligne de jeton, contenu de `stb-temp/`. Relever aussi, auprès
de l'hébergeur, `max_execution_time` **et** le délai du serveur web ou de PHP-FPM
(`request_terminate_timeout` ou équivalent) : ACTION HUMAINE REQUISE si l'accès à ces réglages
demande le compte d'hébergement.

**T-18 (révisé) — Hôte SMTP qui ignore les paquets**
*Correction de mon rapport R-1 : j'y attendais une « page d'erreur critique ». Sous Linux, le
délai PHP ne compte pas l'attente réseau, et l'ancien code relevait la limite à 300 s : avant le
commit, on obtenait plutôt une coupure par le serveur, ou T5 au bout de 300 s.*
1. Dans `wp-config.php` de la préproduction, régler `STELLBAGS_SMTP_HOTE` sur une adresse qui ne
   répond pas, par exemple `192.0.2.1` (plage réservée à la documentation, RFC 5737, non
   routée), sans définir `STELLBAGS_SMTP_DELAI`.
2. Ouvrir `/sur-mesure/`, remplir, joindre une photo de 1 à 2 Mo, attendre 5 s, envoyer.
3. Attendu par lecture : **T5 au bout d'environ 15 s** (plus la résolution DNS, nulle ici),
   lien WhatsApp, aucun e-mail. En base : **aucune ligne** pour le jeton. `stb-temp/` : **vide**.
4. F5, accepter le renvoi : nouvel essai réel, de nouveau ≈ 15 s et T5.
5. Rétablir le vrai SMTP, F5 : **T3 et un e-mail**, avec la photo.
6. Refaire avec `define( 'STELLBAGS_SMTP_DELAI', 5 );` : T5 au bout d'environ 5 s.
7. Refaire 2 à 5 sur `/formation/#inscription`.

**T-19 — Filet d'arrêt (erreur fatale provoquée)**
Le filet ne se déclenche que sur un arrêt PHP, qu'on ne peut pas obtenir de façon fiable par
une panne SMTP sous Linux (2.1.b). On le provoque avec une extension « obligatoire » temporaire,
**jamais en production**, supprimée à la fin du test.
1. Créer `wp-content/mu-plugins/stb-test-filet.php` sur la préproduction :
   ```php
   <?php
   // TEST QA R-4 — à supprimer après le test. Jamais en production.
   add_action( 'phpmailer_init', function () {
   	throw new Error( 'Test du filet R-4' );
   }, 99 );
   ```
   (`phpmailer_init` est appelé avant le `try` de `wp_mail()` : l'erreur n'est pas attrapée, PHP
   s'arrête avant tout envoi.)
2. `/sur-mesure/`, saisie valide avec photo, attendre 5 s, envoyer.
3. Attendu par lecture : page « Il y a eu une erreur critique sur ce site » (500), aucun e-mail,
   **aucune ligne** de jeton en base, **`stb-temp/` vide**, aucun texte ajouté par le thème sous
   la page d'erreur (code source de la page).
4. Supprimer le fichier de test. F5, accepter : **T3 et un e-mail**. → filet confirmé.
5. Contre-épreuve sans le correctif (commit `9bda3d0`, ou fonction d'arrêt neutralisée) : même
   étape 2 → ligne de jeton présente, photo restée, F5 → T3 **sans** e-mail (R-4 reproduit).
6. Variante inscription : même test sur `/formation/#inscription` (pas de photo).
7. Variante « jeton déjà vu » : remettre le fichier de test **après** une T3 obtenue normalement
   sur un devis avec photo ; F5 de cette T3 → l'envoi n'a pas lieu (`$envoyer` faux), donc pas
   d'erreur : T3, aucun e-mail, `stb-temp/` vide, ligne de jeton **inchangée**.
8. Variante limite 4 : créer un `wp-content/php-error.php` de test qui affiche un texte puis
   appelle `die();`, refaire 2-3 → attendu par lecture : ligne de jeton **présente**, photo
   **restée** (le filet n'a pas tourné). Supprimer le fichier.

**T-20 — Serveur qui accepte la connexion puis se tait (R-5)**
1. Sur une machine joignable par le WordPress de test (le plus simple : WordPress local, et
   `ncat -l -k 2525` de Nmap, ou `nc -l -k 2525`, qui accepte sans jamais répondre), régler
   `STELLBAGS_SMTP_HOTE` sur cette machine, `STELLBAGS_SMTP_PORT` sur `2525`.
2. Envoyer un devis valide ; chronométrer.
3. Attendu par lecture **au commit `9deb660`** : la requête dure **bien plus de 15 s**, jusqu'à
   300 s, ou est coupée par le serveur web ; si elle est coupée : jeton présent, photo restée,
   F5 → T3 sans e-mail (R-4 toujours ouvert dans ce cas).
4. Attendu **après la correction R-5** : T5 au bout d'environ 15 s, jeton absent, `stb-temp/` vide.

**T-21 — Doublon après envoi (A3, facultatif)**
1. Fichier de test comme T-19, mais sur l'action `wp_mail_succeeded` au lieu de `phpmailer_init`.
2. Envoyer un devis valide : page d'erreur critique, **un** e-mail reçu ; en base, ligne de
   jeton **absente** (libérée par le filet).
3. Supprimer le fichier de test, F5 : attendu par lecture **un second e-mail** (doublon). Sert à
   documenter B-26, pas à bloquer.

**Non-régression à rejouer** : T-5, T-6, T-7, T-8, T-9 (rapport B-1/B-2), T-11, T-15, T-16 (rapport
R-1), avec en plus, à chaque fin d'envoi, le contrôle de `stb-temp/` (vide) et de la durée de
la requête (inchangée quand le SMTP répond). T-13 (lien WhatsApp DEMO-12 pré-rempli, ouvert sur
un vrai téléphone) et le rendu à 360 px des deux formulaires (Chrome, mode appareil 360 × 800,
puis un Android réel) restent à faire : ce commit n'y touche pas, ils n'ont pas été testés.

---

## 3. Bugs, par gravité

### Bloquant

Aucun, par lecture.

### Majeur

Aucun.

### Mineur

**R-5 — Le délai SMTP ne borne pas l'attente des réponses : R-4 reste ouvert quand le serveur accepte la connexion puis se tait** (`inc/mail.php` l. 48-54).
- Cause : `$phpmailer->Timeout` ne règle que la connexion et la lecture d'une ligne déjà
  commencée. L'attente de chaque réponse est bornée par `SMTP::$Timelimit` (300 s, 600 s pour
  `DATA END`), que le commit ne touche pas (2.1.a).
- Effet : serveur SMTP surchargé ou filtrant, qui accepte puis ne répond pas → requête de 300 s
  ou plus → coupée par l'hébergeur → jeton laissé, F5 → **T3 sans e-mail**, photo laissée dans
  `stb-temp/` (Q9). C'est R-4, dans un cas que le commit ne couvre pas.
- Reproduction : T-20.
- Correction attendue (Back-end) : dans `stellbags_smtp()`, régler aussi
  `$phpmailer->getSMTPInstance()->Timelimit` avec le même délai, par exemple :
  ```php
  $delai = defined( 'STELLBAGS_SMTP_DELAI' ) ? max( 1, (int) STELLBAGS_SMTP_DELAI ) : 15;
  $phpmailer->Timeout = $delai;
  $phpmailer->getSMTPInstance()->Timelimit = $delai;
  ```
  Puis corriger l'en-tête (B-25). Risque à noter : un serveur qui retarde volontairement son
  accueil de plus de 15 s (« greet delay », rare sur le port 587 authentifié) échouerait ; T-18
  étape 5 le détecte.

**R-4 — statut** : **corrigé partiellement**. Fermé pour une panne de connexion (T-18) ; ouvert
pour un serveur muet (R-5) et, par nature, pour toute requête tuée par l'hébergeur avant la fin
du ménage (limite 1). À ne pas clore avant T-18, T-19 et T-20.

**R-2, R-3, B-4, B-13, B-15, B-16, B-19, B-20** : inchangés, toujours ouverts.

### Cosmétique

**B-24** — toujours ouvert (commentaire « une heure au plus », non touché par ce commit).

**B-25 — Commentaires inexacts sur le délai** (`inc/mail.php` l. 23-28 et 48-52 ; `inc/formulaires.php` l. 146-148).
- « temps d'attente maximal de chaque échange […] puis chaque réponse attendue » : faux, voir R-5.
- « doit rester nettement inférieur au délai d'exécution […] sinon PHP peut être arrêté » : sous
  Linux, l'attente réseau n'est pas comptée par PHP, et PHPMailer relève lui-même la limite si
  le délai la dépasse. La vraie contrainte est le délai du serveur web ou de PHP-FPM (Q-A2).
- « valeur par défaut (300 s) À VÉRIFIER » : vérifié, 300 s ; la mention peut être levée.
- Le filet cite en premier « délai d'exécution dépassé pendant l'envoi », cas qui ne se produit
  pratiquement pas sous Linux ; ses vrais déclencheurs sont la mémoire épuisée et une exception
  non attrapée.
- Correction attendue (Back-end) : réécrire ces phrases selon 2.1.a et 2.1.b.

**B-26 — « Un e-mail parti ne peut jamais voir son jeton libéré » est faux au sens strict** (`inc/formulaires.php` l. 152-155).
Le filet reste armé entre l'acceptation du message par le serveur et le retour de `wp_mail`
(attente du `250` final, `QUIT` jusqu'à 300 s, action `wp_mail_succeeded`). Un arrêt PHP à ce
moment libère le jeton : F5 → doublon (A3, T-21). Jamais de perte. Correction attendue :
reformuler le commentaire (« sauf arrêt pendant la fin de la session SMTP : doublon possible »).
Réduire la fenêtre demanderait un crochet sur la fin de transaction de PHPMailer : non demandé.

**B-27 — Désarmement global avant le ménage normal** (`inc/formulaires.php` l. 446, 527).
Le désarmement porte aussi sur la photo et sur un jeton dont l'envoi a échoué, alors que leur
ménage normal vient après (suppression l. 449-451, remise l. 319-321). Un arrêt dans cette
fenêtre (sans réseau : un `unlink` et des affectations) laisserait la photo ou le jeton
d'`echec`. Négligeable. Amélioration facultative : après un envoi réussi, retirer seulement la
clé (`'cle' => ''`) et laisser le filet armé jusqu'à la remise à zéro.

**B-28 — Annotation `phpcs` superflue** (l. 204) : le `catch` contient `unset( $e )`, il n'est
pas vide. Sans effet.

---

## 4. Incohérences entre agents

Les points I-1 à I-16 des rapports précédents ne sont pas repris ici. À reporter dans
`docs/architecture.md` pour R-4 :

| # | Où | À écrire | Qui |
|---|---|---|---|
| I-17 | 10.2, table des constantes SMTP ; supprimer la phrase « Aucune constante ne règle aujourd'hui le délai SMTP » | Ligne `STELLBAGS_SMTP_DELAI` : « Facultative. Délai SMTP en secondes, 15 par défaut, au moins 1. Appliqué à la connexion (`PHPMailer::$Timeout`) et, après R-5, à l'attente de chaque réponse (`SMTP::$Timelimit`, doublé pour la fin du message). Sans effet sans SMTP configuré (envoi par `mail()`). Valeur à fixer **sous le délai du serveur web ou de PHP-FPM** de l'hébergeur (Q-A2), pas seulement sous `max_execution_time` » | Architecte |
| I-18 | 6.1, table des fonctions internes | `stellbags_remettre_jeton( $cle, $precedente )` — remet le jeton dans l'état trouvé : supprimé si `$precedente` est faux, empreinte précédente remise sinon ; `stellbags_filet_envoi( $modif = null )` — lit ou modifie l'état du filet (`arme`, `cle`, `precedente`, `fichier`), enregistre la fonction d'arrêt au premier armement ; `stellbags_filet_envoi_arret()` — fonction d'arrêt : si le filet est armé, supprime la photo et remet le jeton, une seule fois, sans rien afficher. Toutes dans `formulaires.php` | Architecte |
| I-19 | 6.11, « Ordre des contrôles » | Ajouter : « filet armé après l'enregistrement du jeton et après le dépôt de la photo ; désarmé dès le retour de `wp_mail` ; remis à zéro après la remise du jeton » | Architecte |
| I-20 | 10.1, paragraphe « Envoi interrompu » (actuellement « R-4, ouvert […] non faite au commit `9bda3d0` ») | Le réécrire : délai SMTP (I-17) ; filet d'arrêt et ce qu'il couvre (arrêt PHP : mémoire, exception non attrapée) ; **limites** : requête tuée par l'hébergeur (rien ne s'exécute ; seul le délai SMTP protège) ; sous Linux, l'attente réseau ne déclenche pas le délai PHP ; envoi par `mail()` non borné ; doublon possible si PHP s'arrête après acceptation du message (B-26) ; un gabarit `wp-content/php-error.php` ou `fatal-error-handler.php` qui appelle `exit` désactive le filet | Architecte |
| I-21 | 10.1, ligne « Conservation », dernière phrase | « Exception : si la requête est **tuée par l'hébergeur** pendant l'envoi, la photo reste dans `stb-temp/` (le filet ne s'exécute pas) ; prévoir son nettoyage » — la piste d'un nettoyage périodique de `stb-temp/` (fichiers de plus d'une heure) est à arbitrer par l'Architecte, elle n'est demandée par personne aujourd'hui | Architecte |
| I-22 | 12.5, ligne R-4 | Passer R-4 dans « Corrigés dans le code, en attente des tests » avec la mention **« partiellement »** : commit `9deb660`, tests T-18, T-19, T-20 (rapport R-4) ; ajouter **R-5** dans « Ouverts » (Mineur, `inc/mail.php`, `Timelimit`, Back-end) et B-25 à B-28 dans « Autres constats » | Architecte |
| I-23 | 11.4, étape 5 (réglages) et 12.2 Q-A2 | Étape 5 : `STELLBAGS_SMTP_DELAI` facultative avec les constantes SMTP ; **ne pas installer de `wp-content/php-error.php` qui appelle `exit`** (s'il en faut un pour afficher T5 et le lien WhatsApp au lieu de la page d'erreur de WordPress, il doit se terminer sans `exit`). Q-A2 : ajouter « délai du serveur web / PHP-FPM (`request_terminate_timeout` ou équivalent) et comportement à l'expiration (processus tué ou seulement connexion coupée) ; ports SMTP sortants autorisés » | Architecte, DevOps |
| I-24 | 1.4 | Rien à changer : ce commit demande PHP 7.0, le thème 8.0 | — |

Noms croisés vérifiés identiques entre le code, l'architecture 6.11 et les gabarits : champs
techniques, champs visibles, états `ok`, `erreur`, `echec`, clé `instant`. Les trois nouvelles
fonctions et la constante **n'existent pas encore** dans `docs/architecture.md` (`grep` : aucun
résultat) : c'est attendu, le code est en avance sur le document (I-17, I-18).

---

## 5. Éléments suspects d'être inventés

Aucun. Toutes les fonctions et propriétés utilisées existent (2.5), vérifiées dans les sources
du cœur pour `PHPMailer::$Timeout`, `SMTP::$Timelimit`, `getSMTPInstance()`, `wp_delete_file()`,
`wp_mail_succeeded` et le gestionnaire d'erreurs fatales. Restent **À VÉRIFIER**, sans être
suspects d'invention : version de PHPMailer installée chez l'hébergeur ; délai de la négociation
TLS après `STARTTLS` et des écritures ; durée de la résolution DNS ; comportement du serveur à
l'expiration de son délai (processus tué ou connexion coupée) ; mémoire disponible pour les
fonctions d'arrêt après une erreur « mémoire épuisée » ; nature de l'horloge de
`max_execution_time` en PHP ZTS.

---

## 6. Verdict

**À corriger.**

- **Délai SMTP** : utile mais **incomplet**. La connexion est bornée à 15 s (le cas de T-18) ;
  l'attente des réponses ne l'est pas (300 s, 600 s pour la fin du message) : R-5, une ligne à
  ajouter dans `stellbags_smtp()`.
- **Filet d'arrêt** : **juste** dans tous les points d'arrêt déroulés, avec trois réserves
  mineures ou cosmétiques : il ne libère jamais le jeton d'une autre requête, n'agit qu'une
  fois, n'affiche rien, et suit le même ordre dans les deux traitements ; mais il peut libérer
  le jeton d'un e-mail déjà accepté (doublon, B-26), et il ne couvre pas le cas principal en
  production (requête tuée par l'hébergeur).
- **Limites annoncées** : 1, 2, 3 confirmées (3 élargie) ; **4 infirmée** dans la configuration
  par défaut de WordPress (`'exit' => false`), vraie seulement avec un gabarit d'erreur
  personnalisé qui appelle `exit`.
- **Non-régression** : aucune régression trouvée par lecture (R-1, S1 à S14, T-5, T-7, T-11,
  anti-robot, E-1, E-2, B-2, noms de champs et d'états).
- **Commentaires** : quatre affirmations inexactes (B-25, B-26) à corriger avec R-5.
- **Ma propre erreur** : le résultat attendu de T-18 dans le rapport R-1 était faux (2.1.b) ;
  la version révisée est en 2.7.

Rien n'a été exécuté. R-4 ne peut être clos qu'après la correction de R-5 et le passage de T-18,
T-19 et T-20 sur une préproduction, plus la non-régression de 2.7.
