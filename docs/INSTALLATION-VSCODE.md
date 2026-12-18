# Installer le kit STELLBAGS dans VS Code avec Claude Code

Guide pas à pas. Toutes les commandes se collent telles quelles dans un terminal.
Compte un peu moins d'une heure la première fois.

Ce qu'il te faut avant de commencer :
- un ordinateur sous macOS 13 ou plus récent, Windows 10 (build 1809) ou plus récent,
  ou Linux (Ubuntu 20.04+, Debian 10+) ;
- un abonnement Claude payant : Pro, Max, Ultra, Team ou Enterprise. Le plan gratuit
  de claude.ai ne donne pas accès à Claude Code ;
- une connexion internet.

---

## 1. Installer VS Code

Télécharge VS Code sur <https://code.visualstudio.com/> et installe-le.
Il te faut la version **1.94.0 ou plus récente** : si tu as déjà VS Code,
ouvre **Aide → Rechercher les mises à jour** avant de continuer.

## 2. Installer git

git sert à enregistrer l'historique du projet et, surtout, à **revenir en arrière**
quand un agent se trompe. C'est le filet de sécurité de tout ce kit : ne saute pas
cette étape.

- **Windows** : télécharge *Git for Windows* sur <https://git-scm.com/downloads/win>
  et installe-le en laissant les options par défaut. Il apporte aussi Git Bash, dont
  Claude Code a besoin pour exécuter des commandes.
- **macOS** : ouvre le Terminal et tape `git --version`. Si git n'est pas installé,
  macOS te propose de l'installer ; accepte.
- **Linux (Debian, Ubuntu)** :

  ```bash
  sudo apt update && sudo apt install git
  ```

Vérifie :

```bash
git --version
```

Tu dois voir un numéro de version, par exemple `git version 2.43.0`.

Si c'est ta première utilisation de git, indique-lui qui tu es (ça apparaît dans
l'historique) :

```bash
git config --global user.name "Ton Nom"
git config --global user.email "ton.email@exemple.com"
```

## 3. Installer l'extension Claude Code dans VS Code

Dans VS Code, ouvre la vue **Extensions** (`Ctrl+Shift+X`, ou `Cmd+Shift+X` sur Mac),
cherche **Claude Code**, et clique sur **Install** sur l'extension publiée par
Anthropic.

L'extension contient sa propre copie de Claude Code : pour le panneau de discussion
dans VS Code, tu n'as rien d'autre à installer.

Si tu veux aussi la commande `claude` dans le terminal, ce qui est pratique mais pas
obligatoire ici, installe le programme en ligne de commande :

- **macOS, Linux, WSL** :

  ```bash
  curl -fsSL https://claude.ai/install.sh | bash
  ```

- **Windows PowerShell** :

  ```powershell
  irm https://claude.ai/install.ps1 | iex
  ```

Puis ouvre un **nouveau** terminal et vérifie :

```bash
claude --version
```

Tu dois voir un numéro de version suivi de `(Claude Code)`. Si le terminal répond que
la commande est introuvable, le dossier d'installation n'est pas encore dans ton PATH :
ferme et rouvre le terminal, et si ça persiste, continue sans, l'extension VS Code
fonctionne de toute façon.

## 4. Se connecter

Ouvre un fichier dans VS Code, puis clique sur l'**icône Claude**, l'étoile orange,
en haut à droite de l'éditeur. Le panneau de discussion s'ouvre.

S'il affiche un écran de connexion, clique sur **Claude.ai subscription** et termine
la connexion dans ton navigateur.

Pour vérifier avec quel compte tu es connecté, tape `/` dans la zone de saisie du
panneau et choisis **Status**.

## 5. Poser le kit dans un dossier de projet

Décompresse `kit-claude-code-stellbags.zip`. Tu obtiens un dossier `stellbags/`.
Place-le où tu ranges tes projets, par exemple dans `~/projets/` sur Mac et Linux,
ou `C:\Users\TonNom\projets\` sur Windows.

Ouvre un terminal dans ce dossier et initialise git :

```bash
cd ~/projets/stellbags
git init
git add .
git commit -m "chore: kit Claude Code initial pour STELLBAGS"
```

Sur Windows, utilise **Git Bash** pour ces commandes, et remplace la première ligne
par le chemin de ton dossier, par exemple `cd /c/Users/TonNom/projets/stellbags`.

La dernière commande affiche quelque chose comme `17 files changed`. Ce premier
enregistrement est ton point de retour : tant qu'il existe, aucun agent ne peut casser
le kit de façon définitive.

Ouvre ensuite le dossier dans VS Code : **Fichier → Ouvrir le dossier**, puis
choisis `stellbags`. Il est important d'ouvrir **le dossier**, pas un fichier seul :
c'est ainsi que Claude Code trouve `CLAUDE.md` et `.claude/agents/`.

## 6. Vérifier que les agents sont reconnus

Dans le panneau Claude Code, tape :

```
/agents
```

Sur les versions récentes de Claude Code, cette commande affiche un rappel : les
sous-agents se créent et se modifient en éditant directement les fichiers de
`.claude/agents/` et de `~/.claude/agents/`. Sur Claude Code 2.1.197 et antérieur,
elle ouvre un assistant avec un onglet **Library** qui liste les sous-agents du
projet ; tes huit agents doivent y apparaître.

La vérification qui marche dans tous les cas, c'est d'en appeler un (étape 7) : si
l'agent répond en respectant son périmètre, il est bien chargé.

Pour vérifier que `CLAUDE.md` est bien pris en compte, demande dans le panneau :

```
Résume-moi en trois lignes les règles de CLAUDE.md de ce projet.
```

S'il te parle de WordPress, du bouton WhatsApp et de l'interdiction de mettre en ligne
avec des images de démonstration, tout est en place.

## 7. Appeler un agent

Trois façons, au choix :

1. **En langage naturel**, le plus simple :

   ```
   Utilise le sous-agent analyste pour rédiger docs/specifications.md à partir du
   cahier des charges que je te joins.
   ```

2. **Par mention** : tape `@` dans la zone de saisie et choisis l'agent dans la liste,
   ou écris directement son nom préfixé :

   ```
   @agent-architecte Rédige docs/architecture.md à partir de docs/specifications.md.
   ```

3. **Pour toute une session**, depuis le terminal :

   ```bash
   claude --agent backend
   ```

Les huit noms à utiliser sont exactement : `analyste`, `architecte`, `ux-ui`,
`frontend`, `backend`, `qa`, `devops`, `redaction`.

Un conseil de méthode : **un agent, une tâche, une conversation**. Quand une tâche est
finie et que tu as enregistré le résultat avec git, ouvre une nouvelle conversation
pour la suivante. Les conversations longues font dériver les agents hors de leur
périmètre.

## 8. Enregistrer le travail après chaque tâche

Dès qu'un livrable te convient :

```bash
git add .
git commit -m "docs: spécifications fonctionnelles par l'agent analyste"
```

Fais-le **avant** de lancer l'agent suivant. C'est ce qui rend l'étape 9 possible.

## 9. Revenir en arrière quand un agent se trompe

Voir ce qui a changé depuis le dernier enregistrement :

```bash
git status
git diff
```

**Annuler toutes les modifications non enregistrées** et revenir au dernier commit :

```bash
git restore .
git clean -fd
```

`git restore .` remet les fichiers modifiés dans leur état enregistré. `git clean -fd`
supprime les fichiers et dossiers que l'agent a créés. Attention : ces deux commandes
suppriment définitivement le travail non enregistré. C'est exactement ce qu'on veut
quand un agent est parti de travers, mais vérifie d'abord avec `git status` que tu ne
perds rien que tu voulais garder.

**Annuler un seul fichier** :

```bash
git restore docs/architecture.md
```

**Annuler le dernier commit en gardant les fichiers tels quels** (pour corriger et
réenregistrer) :

```bash
git reset --soft HEAD~1
```

**Revenir complètement au commit précédent**, fichiers compris :

```bash
git reset --hard HEAD~1
```

**Retrouver l'historique et un ancien état** :

```bash
git log --oneline
git checkout <les-7-caractères-du-commit> -- docs/architecture.md
```

Il existe aussi, dans le panneau VS Code, une fonction de points de restauration
(*checkpoints*) qui permet de revenir sur les modifications d'une conversation. Elle
est pratique, mais elle ne remplace pas git : garde l'habitude de committer.

## 10. Travailler sur une branche pour les tâches risquées

Avant de lancer un agent sur du code existant :

```bash
git checkout -b feat/fiche-produit
```

Si le résultat est bon :

```bash
git checkout main
git merge feat/fiche-produit
```

Si le résultat est mauvais, tu jettes la branche entière :

```bash
git checkout main
git branch -D feat/fiche-produit
```

## 11. Si quelque chose ne marche pas

- **L'icône Claude n'apparaît pas** dans VS Code : ouvre un fichier (l'icône ne
  s'affiche que quand un fichier est ouvert), puis redémarre VS Code.
- **Le panneau redemande de se connecter** : tape `/` dans la zone de saisie et
  choisis **Switch account**.
- **Les agents ne répondent pas selon leur fiche** : vérifie que tu as bien ouvert le
  dossier `stellbags` lui-même, et que `.claude/agents/` est visible dans
  l'explorateur de VS Code. Les fichiers commençant par un point sont parfois masqués
  par le système : dans VS Code ils restent visibles.
- **Diagnostic général**, si tu as installé le programme en ligne de commande :

  ```bash
  claude doctor
  ```

La documentation officielle est sur <https://code.claude.com/docs/>.

---

## Ordre de travail conseillé

1. `analyste` → `docs/specifications.md`, puis `qa` relit, puis commit.
2. `architecte` → `docs/architecture.md`, puis `qa` relit, puis commit.
3. `ux-ui` → `docs/charte.md` et `maquettes/`, puis commit.
4. `backend` et `frontend`, chacun dans sa conversation, puis `qa`, puis commit.
5. `devops` et `redaction`, puis `qa`, puis commit.

Ne démarre une étape que lorsque la précédente est validée et enregistrée. Les agents
ne voient pas le travail des autres : tout ce dont ils ont besoin est dans `docs/` et
dans `CLAUDE.md`, c'est pourquoi ces fichiers passent en premier.
