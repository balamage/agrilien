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

- Catalogue public avec recherche par nom de produit et accès par catégorie.
- Inscription par téléphone congolais (+243 suivi de 9 chiffres) des agriculteurs et acheteurs ; connexion par téléphone ou e-mail, avec photo de profil facultative.
- Publication de produits avec photo (JPG, PNG ou WebP, 5 Mo maximum) et ville renseignée automatiquement depuis le profil de l’agriculteur.
- Fiche détaillée du produit et calcul automatique du montant de commande.
- Commandes suivies : acceptation ou refus par l’agriculteur, puis confirmation de réception par l’acheteur.
- Publication d’annonces par les agriculteurs, avec validation avant mise en ligne.
- Logo Agrilien accompagné du slogan « Du champ au marché, ensemble. »
- Espaces agriculteur et acheteur avec menu latéral : chaque vue affiche uniquement son contenu et le menu indique clairement la vue active.
- Barre supérieure des espaces avec profil, date et heure de Kinshasa.
- Paramètres personnels pour modifier ses coordonnées, sa photo de profil et son mot de passe.
- Espace administrateur avec vues dédiées aux statistiques, validations, retrait des produits de l’accueil sans perte de l’historique des commandes, commandes, comptes, signalements, activité et sauvegarde SQL hors du dossier web. Seuls les agriculteurs peuvent modifier leurs annonces.
- Contact direct des agriculteurs par WhatsApp. Le paiement et la livraison sont convenus entre les parties ; l’intégration Mobile Money est prévue pour une version ultérieure.
