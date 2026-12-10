# Achat

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- PostgreSQL

## Installation

Depuis la racine du dépôt, placez-vous dans le dossier de l'application et installez les dépendances :

```bash
cd achat-app
composer install
```

Créez le fichier de configuration local `.env` à partir du modèle :

```bash
cp env .env
```

Cette commande est à exécuter une seule fois. Si le fichier `.env` existe déjà, conservez-le.

## Configuration de la base de données

Créez une base de données PostgreSQL, puis ouvrez `achat-app/.env`. Décommentez la section PostgreSQL et renseignez les paramètres correspondant à votre installation :

```dotenv
database.default.hostname = localhost
database.default.database = nom_de_votre_base
database.default.username = votre_utilisateur
database.default.password = votre_mot_de_passe
database.default.DBDriver = Postgre
database.default.port = 5432
```

Remplacez les valeurs d’exemple par vos paramètres PostgreSQL.

## Lancement

Depuis le dossier `achat-app`, démarrez le serveur de développement :

```bash
php spark serve
```

Ouvrez ensuite [http://localhost:8080](http://localhost:8080) dans votre navigateur.

Creer la base achat_test, puis pour migrer la base:

```
cd achat-app/

php spark db:table --show
php spark migrate
php spark db:seed DatabaseSeeder
php spark migrate:status
```
