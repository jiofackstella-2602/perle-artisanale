# Polices du thème

Deux fichiers sont attendus ici, et deux seulement. Le texte courant du site
n'utilise aucune police téléchargée : il prend celle déjà installée sur le
téléphone de la visiteuse, ce qui ne coûte rien à charger.

| Fichier attendu | Police | Graisse | Où elle sert |
|---|---|---|---|
| `cormorant-garamond-600.woff2` | Cormorant Garamond | 600 | Titres, nom des produits, logo |
| `dancing-script-600.woff2` | Dancing Script | 600 | Uniquement la phrase d'accroche |

## Tant que les fichiers ne sont pas là

Le site fonctionne. Le thème vérifie la présence de chaque fichier avant de le
déclarer : s'il manque, aucune règle `@font-face` n'est écrite, aucune requête
n'est lancée vers un fichier absent, et le texte s'affiche dans la police
système. C'est lisible, simplement moins habillé.

## ACTION HUMAINE REQUISE : récupérer les deux fichiers

Les deux familles sont publiées par Google Fonts sous licence SIL Open Font
License, qui autorise l'hébergement sur son propre serveur. Il faut :

1. télécharger chacune des deux familles depuis Google Fonts ;
2. n'en garder que la graisse 600, au format WOFF2 ;
3. renommer les fichiers exactement comme dans le tableau ci-dessus ;
4. les déposer dans ce dossier.

**Pourquoi les héberger ici plutôt que d'appeler Google** : une requête vers un
serveur tiers ajoute un temps de connexion que la 3G paie cher, et transmet
l'adresse IP des visiteuses à un tiers, ce que la question Q15 cherche
justement à éviter.

Une fois les fichiers en place, vérifier le rendu de la phrase d'accroche de
l'accueil : c'est le seul endroit où la police manuscrite se voit vraiment.
