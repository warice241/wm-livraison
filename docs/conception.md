# Conception — WM Livraison

## 1. Objectif du MVP

WM Livraison permet à un utilisateur de créer un compte, de se connecter et de
gérer ses propres commandes de livraison. L'application doit fonctionner avec
Apache et MySQL fournis par XAMPP, PHP côté serveur et HTML/CSS/JavaScript côté
navigateur.
Elle cible Libreville : le prix est exprimé en francs CFA (XAF), le téléphone
peut être saisi avec l'indicatif `+241` et les dates utilisent
`Africa/Libreville` (UTC+1).

Le périmètre de l'examen est volontairement limité aux clients, commandes et
statuts de livraison. Le paiement en ligne, le suivi GPS, les rôles
administrateur/livreur et les notifications ne font pas partie du MVP.

## 2. Utilisateurs et parcours

1. Un visiteur crée un compte avec son nom, son adresse e-mail et un mot de
   passe.
2. Il se connecte et arrive sur le tableau de bord.
3. Il consulte ses statistiques et la liste de ses commandes.
4. Il crée une commande, ouvre son détail, la modifie ou la supprime.
5. Il peut faire évoluer son statut : **En attente**, **En cours**, **Livrée**
   ou **Annulée**.
6. Il se déconnecte ; les pages et routes privées ne sont plus accessibles.

## 3. Architecture retenue

Le frontend reste composé de pages HTML, d'une feuille CSS et de scripts
JavaScript qui appellent l'API en `fetch`. Le backend est du PHP sans framework,
organisé autour d'un point d'entrée API, de contrôleurs, de modèles PDO et d'un
middleware de session. Le navigateur ne se connecte jamais directement à MySQL.

À terme, la racine du projet sera placée dans `C:\xampp\htdocs\wm-livraison`.
Apache servira les fichiers du frontend et réécrira les URL `/api/...` vers le
point d'entrée PHP. Les fichiers internes du backend ne devront pas être
accessibles comme des pages publiques.

```text
wm-livraison/
├── .env.example
├── .gitignore
├── .htaccess
├── README.md
├── docs/
│   └── conception.md
├── frontend/
│   ├── assets/
│   │   ├── css/
│   │   ├── images/
│   │   └── js/
│   ├── pages/
│   └── index.html
└── backend/
    ├── config/
    ├── controllers/
    ├── middleware/
    ├── models/
    ├── public/
    │   └── index.php
    ├── routes/
    └── database/
        └── schema.sql
```

### Responsabilités

- `frontend/` : pages de connexion, inscription, tableau de bord et gestion des
  commandes ; styles responsive et appels JavaScript à l'API.
- `backend/config/` : connexion PDO et configuration de l'application.
- `backend/routes/` : association des méthodes HTTP et URL aux contrôleurs.
- `backend/controllers/` : validation des requêtes et construction des réponses
  HTTP/JSON.
- `backend/models/` : accès aux utilisateurs et commandes avec requêtes PDO
  préparées.
- `backend/middleware/` : contrôle de session et de jeton CSRF.
- `backend/public/index.php` : point d'entrée unique de l'API.
- `backend/database/schema.sql` : création de la base et des tables.
- `backend/database/migrations/` : adaptations du schéma pour une base existante.
- `docs/` : conception et documentation du projet.

## 4. Données et relation

La base `wm_livraison` contient au minimum :

- `utilisateurs` : `id` (clé primaire), `nom`, `email` (unique),
  `mot_de_passe` (empreinte créée avec `password_hash()`), `date_creation`.
- `commandes` : `id` (clé primaire), `utilisateur_id` (clé étrangère),
  `nom_client`, `telephone`, `lieu_depart`, `lieu_arrivee`, `description`,
  `prix` en FCFA entiers, `statut`, `date_creation`.

La relation est de un à plusieurs : un utilisateur possède plusieurs commandes ;
chaque commande appartient à un seul utilisateur. La suppression d'un compte
n'est pas proposée dans le MVP. Les commandes sont toujours filtrées par
`utilisateur_id` côté serveur, y compris pour les opérations sur une commande
par identifiant.

## 5. Contrat API

Toutes les réponses de l'API seront en JSON. Les mutations et les routes privées
nécessiteront une session valide ; les opérations de modification seront
protégées par un jeton CSRF. L'inscription ouvre directement une session afin
que le nouvel utilisateur puisse accéder au tableau de bord.

| Méthode | URL | Accès | Résultat attendu |
| --- | --- | --- | --- |
| `GET` | `/api/csrf` | Public | Obtenir un jeton CSRF pour le formulaire |
| `POST` | `/api/register` | Public + CSRF | Créer un compte (`201`) |
| `POST` | `/api/login` | Public + CSRF | Ouvrir une session (`200`) |
| `POST` | `/api/logout` | Session + CSRF | Fermer la session (`200`) |
| `GET` | `/api/me` | Session | Lire le compte connecté (`200`) |
| `GET` | `/api/dashboard` | Session | Lire les statistiques du compte (`200`) |
| `GET` | `/api/commandes` | Session | Lister les commandes du compte (`200`) |
| `POST` | `/api/commandes` | Session + CSRF | Créer une commande (`201`) |
| `GET` | `/api/commandes/{id}` | Session | Lire une commande du compte (`200`) |
| `PUT` | `/api/commandes/{id}` | Session + CSRF | Modifier une commande (`200`) |
| `PATCH` | `/api/commandes/{id}/statut` | Session + CSRF | Modifier son statut (`200`) |
| `DELETE` | `/api/commandes/{id}` | Session + CSRF | Supprimer une commande (`200`) |

Les erreurs utiliseront des codes adaptés : `400` pour une requête invalide,
`401` sans session, `403` pour une action interdite, `404` pour une ressource
absente ou non possédée, et `500` pour une erreur serveur. Une commande
appartenant à un autre utilisateur ne sera jamais révélée.

## 6. Règles de validation et sécurité

- Valider les champs côté serveur ; ne pas considérer la validation JavaScript
  comme une protection.
- Normaliser et valider l'adresse e-mail ; imposer un mot de passe de 8 à 72
  octets ; stocker uniquement son empreinte.
- Utiliser `password_verify()` à la connexion.
- Utiliser PDO avec exceptions et requêtes préparées pour les accès SQL.
- Associer les commandes à l'identifiant utilisateur de la session, jamais à un
  identifiant de propriétaire fourni par le navigateur.
- Régénérer l'identifiant de session après connexion et détruire la session à
  la déconnexion.
- Utiliser un cookie de session `HttpOnly` et `SameSite`; activer `Secure`
  lorsque l'application sera servie en HTTPS.
- Vérifier un jeton CSRF sur les requêtes qui modifient des données.
- Ne pas versionner de secret : `.env.example` ne contiendra que des valeurs
  factices ; les paramètres réels resteront locaux.

## 7. Vérification du MVP

Le MVP sera considéré fonctionnel si l'on peut, depuis le navigateur et avec
XAMPP :

1. créer un compte, se connecter et se déconnecter ;
2. créer, lister, consulter, modifier et supprimer une commande ;
3. modifier son statut parmi les quatre valeurs autorisées ;
4. vérifier que deux comptes ne peuvent ni lire ni modifier les commandes l'un
   de l'autre ;
5. voir des statistiques cohérentes avec les commandes du compte connecté ;
6. utiliser les formulaires sur écran mobile et ordinateur.

Les tests de sécurité et d'accès entre comptes seront réalisés avant de
considérer l'API comme terminée.
