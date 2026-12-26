# WM Livraison

Application web de gestion des commandes de livraison, réalisée en HTML, CSS,
JavaScript, PHP et MySQL pour fonctionner sous XAMPP.
L'application est configurée pour Libreville : montants en francs CFA (XAF),
indicatif gabonais `+241` et fuseau horaire `Africa/Libreville`.

## État du projet

Le MVP est fonctionnel : inscription, connexion, tableau de bord, consultation,
création, modification et suppression des commandes, changement de statut et
déconnexion. Le backend utilise PHP/PDO et l'interface HTML/CSS/JavaScript
appelle l'API sur le même domaine.

## Prérequis

- Windows avec XAMPP (Apache, PHP et MySQL/MariaDB)
- Visual Studio Code
- Un navigateur web

## Installation de la base de données

1. Placez le projet dans `C:\xampp\htdocs\wm-livraison`.
2. Ouvrez le panneau de contrôle XAMPP et démarrez **Apache** et **MySQL**.
3. Ouvrez `http://localhost/phpmyadmin`.
4. Sélectionnez l'onglet **Importer**, choisissez
   `backend\database\schema.sql`, puis cliquez sur **Importer**.
5. Vérifiez que la base `wm_livraison` apparaît et contient les tables
   `utilisateurs` et `commandes`.

Le script SQL crée lui-même la base de données. Le compte MySQL `root` sans mot
de passe est la configuration XAMPP locale habituelle, mais elle peut différer
selon votre installation.

Pour une base existante créée avec une ancienne version du projet, sauvegardez
d'abord la base puis importez `backend\database\migrations\001_currency_xaf.sql`
dans phpMyAdmin. Cette migration arrondit les anciennes décimales et ne convertit
pas les montants précédemment saisis en euros vers le XAF : convertissez les
données réelles séparément avant de l'appliquer.

## Configuration locale

Copiez `.env.example` vers `.env` et adaptez les valeurs de connexion à votre
MySQL local. Le fichier `.env` est ignoré par Git et ne doit contenir aucun
secret publié. À ce stade, le backend n'est pas encore écrit : le chargement de
ces paramètres sera ajouté avec la configuration PDO.

## Vérification de l'API

Après le démarrage d'Apache et MySQL :

- `http://localhost/wm-livraison/api/csrf` renvoie un jeton CSRF au format JSON.
- `http://localhost/wm-livraison/api/commandes` renvoie `401` sans session,
  ce qui confirme que la route est protégée.
- Les écritures nécessitent le cookie de session et le jeton CSRF reçu depuis
  `/api/csrf`, envoyé dans l'en-tête `X-CSRF-Token`.

Pour tester le parcours complet, ouvrez
`http://localhost/wm-livraison/`, créez un compte, ajoutez une commande depuis
le menu, modifiez son statut ou ses informations, puis déconnectez-vous. Chaque
compte ne voit que ses propres commandes.

## Tests exécutés

- Syntaxe PHP vérifiée avec `C:\xampp\php\php.exe -l`.
- Connexion PDO à `wm_livraison` vérifiée sous XAMPP.
- Fuseau serveur et affichage des prix configurés pour Libreville et le XAF.
- API testée avec deux comptes : CSRF, authentification, CRUD, validation des
  statuts et isolation des commandes.
- Parcours HTML testé dans le navigateur, y compris la connexion, l'ajout et la
  modification d'une commande et la déconnexion sur petit écran.

## Structure

- `frontend/` : pages, styles, scripts et images du navigateur
- `backend/config/` : configuration PHP et connexion PDO
- `backend/controllers/` : traitement des requêtes de l'API
- `backend/models/` : accès aux données
- `backend/routes/` : routes REST
- `backend/middleware/` : authentification et protections des requêtes
- `backend/public/` : point d'entrée public de l'API
- `backend/database/` : scripts SQL
- `docs/` : conception et documentation

Pour le périmètre et les règles fonctionnelles, voir
[`docs/conception.md`](docs/conception.md).

## Versionner et publier sur GitHub

Les fichiers locaux `.env` et les configurations privées sont exclus par
`.gitignore`. Avant chaque commit, vérifiez les fichiers concernés :

```powershell
git status
git add .
git commit -m "feat: décrire la modification"
```

Pour publier le projet, créez d'abord un dépôt GitHub vide, puis associez-le
comme dépôt distant et envoyez la branche principale :

```powershell
git remote add origin https://github.com/<votre-compte>/wm-livraison.git
git branch -M main
git push -u origin main
```

Ne copiez jamais le contenu de `.env` dans un dépôt public.
