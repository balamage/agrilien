# Agrilien — Le marché agricole du Nord-Kivu

Plateforme PHP/MySQL de mise en relation entre agriculteurs et acheteurs.

## Démarrage rapide (Docker)

Lancez `docker compose up -d` à la racine du dépôt, puis ouvrez `http://localhost:8000`.
La base est créée au premier démarrage. Les sauvegardes SQL sont écrites dans `storage/backups/`.

## Structure

| Dossier | Contenu |
|---------|---------|
| `public/` | Pages, styles, scripts et photos : le seul dossier accessible depuis le web |
| `src/` | Logique : session, base de données, photos, sauvegarde, formats |
| `templates/` | En-tête, pied de page et carte produit partagés |
| `database/schema.sql` | Création et mise à jour de la base |
| `storage/backups/` | Sauvegardes SQL, jamais versionnées |
| `tests/smoke.sh` | Test complet du parcours, dans un environnement Docker séparé |

## Installation locale (XAMPP)

1. Copiez le projet dans `htdocs/agrilien`, puis démarrez Apache et MySQL depuis le panneau XAMPP.
2. Ouvrez `http://localhost/phpmyadmin`, puis importez `database/schema.sql`.
   En ligne de commande, utilisez `mysql --default-character-set=utf8mb4 -u root < database/schema.sql`.
3. Par défaut, la connexion utilise `root` sans mot de passe. Pour la changer, voir « Configuration ».
4. Ouvrez `http://localhost/agrilien/public/`.

En production, faites pointer le domaine directement sur `public/`. Les fichiers `.htaccess` bloquent le reste du projet sur Apache ; un autre serveur n’en tient pas compte.

Le script SQL crée la base `agrilien`, les tables, quelques produits de démonstration et le compte administrateur.
Le même script met également à jour les colonnes et tables nécessaires s’il est importé dans une base Agrilien existante.

## Configuration

L’application lit ces variables d’environnement ; sans elles, elle utilise les valeurs par défaut.

| Variable | Valeur par défaut |
|----------|-------------------|
| `AGRILIEN_DB_HOST` | `127.0.0.1` |
| `AGRILIEN_DB_NAME` | `agrilien` |
| `AGRILIEN_DB_USER` | `root` |
| `AGRILIEN_DB_PASSWORD` | vide |
| `AGRILIEN_BACKUP_DIR` | `storage/backups` |

- Avec Docker, copiez `.env.example` vers `.env` et définissez `AGRILIEN_DB_PASSWORD` avant le premier démarrage. Les autres valeurs sont fixées par `compose.yaml`.
- Avec Apache, définissez-les dans la configuration du serveur, par exemple `SetEnv AGRILIEN_DB_PASSWORD "..."`. L’application ne lit pas de fichier `.env` elle-même : n’en placez jamais dans `public/`.
- `database/schema.sql` crée et utilise la base `agrilien` ; adaptez ses lignes `CREATE DATABASE` et `USE` si vous changez le nom.

## Connexion administrateur

- E-mail : `admin@agrilien.cd`
- Identifiant : `admin`
- Mot de passe : `1234`

Le mot de passe est stocké sous forme de hash. Changez-le pour un mot de passe fort avant toute mise en ligne.

## Fonctionnalités

**Visiteurs**
- Marché public : recherche par nom, catégorie, ville ou territoire et fourchette de prix, tri par prix.
- Fiche de chaque produit avec photo, prix, stock, lieu et avis. Il faut un compte pour commander ou voir les coordonnées de l’agriculteur.
- Inscription par téléphone congolais (+243 suivi de 9 chiffres), connexion par téléphone ou e-mail.

**Agriculteurs**
- Annonces avec photo, prix en francs ou en dollars, unité, stock et lieu exact. Elles sont en ligne dès la validation du formulaire.
- Une annonce peut être modifiée, marquée indisponible ou vendue, ou supprimée. Le nombre de vues et de demandes est affiché.
- Demandes reçues à accepter ou à refuser ; le stock est mis à jour à l’acceptation.

**Acheteurs**
- Commandes suivies : en attente, confirmée, livrée. Un avis est possible après la livraison.
- Contact par messagerie interne, WhatsApp ou téléphone, et historique des commandes.

**Administrateurs**
- Statistiques et produits les plus demandés, comptes (vérifier, désactiver, supprimer), catégories, annonces, signalements, commandes et sauvegarde SQL.

Le paiement (espèces ou mobile money) et la livraison sont convenus entre l’acheteur et l’agriculteur : Agrilien n’encaisse rien. Les notifications s’affichent dans l’application ; aucun SMS n’est envoyé.

## Données de démonstration

Pour le développement seulement, `database/demo.sql` ajoute des annonces, des commandes et des messages. Les comptes `coop-kivu` (agriculteur) et `restaurant-lac` (acheteur) utilisent le mot de passe `demo1234`. N’importez jamais ce fichier en production.
