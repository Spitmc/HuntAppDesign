# Chasses au trésor : back

API et site des concepteurs pour l'application de chasses au trésor de l'IUT de Reims (SAÉ 5.Real.01). Le dépôt [sae5-01-front](https://iut-info.univ-reims.fr/gitlab/re0055/sae5-01-front) contient l'application React des participants, qui utilise cette API. Pour lancer tout le projet, installez le back, puis suivez le README du front.

## Groupe

| Nom | Login |
| --- | --- |
| Valentin Gerbaux | gerb0023 |
| Antoine Guyot | guyo0082 |
| Sacha Marko | mark0010 |
| Noa Re | re0055 |
| Ilan Rigolio | rigo0023 |
| Lucas Vigne | vign0057 |

## Technologies

Symfony 8.1, API Platform 5, EasyAdmin 5, Doctrine et PostgreSQL 16. L'API utilise des jetons JWT (LexikJWTAuthenticationBundle).

PHP tourne en local. Docker Compose lance PostgreSQL, Adminer et Mailpit. En production, tout tourne dans Docker : voir [Déploiement en production](#déploiement-en-production).

## Prérequis

- PHP 8.4 ou plus récent, avec les extensions `curl`, `dom`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pdo_sqlite`, `sodium`, `xml` et `zip` (`pdo_sqlite` sert aux tests)
- [Composer](https://getcomposer.org/)
- [Symfony CLI](https://symfony.com/download)
- Docker et Docker Compose
- Les ports 5432, 7080 et 8000 libres

## Installation

```bash
git clone https://iut-info.univ-reims.fr/gitlab/re0055/sae5-01-back.git
cd sae5-01-back
composer install
docker compose up -d
composer db
composer start
```

`composer install` génère aussi les clés JWT dans `config/jwt/` et les classes de test Codeception. Attendez que le service `database` soit à l'état `healthy` (`docker compose ps`) avant de lancer `composer db`.

`composer db` **supprime la base existante**, la recrée, exécute les migrations et charge les fixtures.

`composer start` affiche l'adresse du serveur, sur le port 8000. Elle est en HTTPS si le certificat local de Symfony est installé (`symfony server:ca:install`), sinon en HTTP. Le front a besoin de cette adresse.

| Service | Adresse |
| --- | --- |
| Site des concepteurs | `/`, sur l'adresse affichée par `composer start` |
| Administration EasyAdmin | `/admin` |
| Adminer (connexion automatique) | http://localhost:7080 |

Pour arrêter les conteneurs sans perdre les données : `docker compose down`.

## Variables d'environnement

Les valeurs de `.env` suffisent en développement. Pour en changer une sur votre machine, créez un fichier `.env.local`, ignoré par Git.

| Variable | Utilisation |
| --- | --- |
| `APP_ENV` | Environnement Symfony (`dev` par défaut) |
| `APP_SECRET` | Secret de Symfony, à remplacer hors développement |
| `DATABASE_URL` | Connexion à PostgreSQL |
| `CORS_ALLOW_ORIGIN` | Origines autorisées à appeler l'API (`localhost` et `127.0.0.1` par défaut) |
| `JWT_SECRET_KEY`, `JWT_PUBLIC_KEY` | Chemins des clés JWT |
| `JWT_PASSPHRASE` | Mot de passe de la clé privée, à remplacer hors développement |
| `MAILER_DSN` | Envoi des courriels (désactivé par défaut) |
| `MESSENGER_TRANSPORT_DSN` | File de messages de Symfony |

Les tests utilisent SQLite, configuré dans `.env.test`. Ils n'ont pas besoin de Docker.

Si vous changez `JWT_PASSPHRASE`, regénérez les clés :

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

## Comptes et données de démonstration

Le mot de passe est `password` pour tous les comptes. La connexion se fait avec l'adresse e-mail ou le pseudo.

| Rôle | Adresse | Accès |
| --- | --- | --- |
| Administrateur | `admin@example.com` | Site des concepteurs et gestion des utilisateurs |
| Concepteur | `designer@example.com` | Site des concepteurs, membre d'une équipe |
| Participant | `player@example.com` | Application React, membre d'un clan |

Les fixtures créent aussi 73 autres utilisateurs, 10 équipes, 30 chasses, 100 énigmes, 15 lieux, 50 parties, 5 clans, des amitiés et des messages. Hormis les comptes ci-dessus, les données sont aléatoires et changent à chaque `composer db`.

## Fonctionnalités

Site des concepteurs :

- création, modification, publication, archivage et suppression de chasses
- création d'énigmes (texte libre, QCM, proximité GPS) et de lieux
- consultation des équipes et gestion du profil
- gestion des utilisateurs par les administrateurs, avec EasyAdmin

API des participants :

- inscription, connexion et profil
- liste des chasses, démarrage (seul ou en équipe) et abandon d'une partie
- arrivée sur un lieu et réponse à l'énigme en cours
- historique et statistiques
- classements des joueurs et des clans, généraux et par chasse
- clans et messagerie de clan
- demandes d'ami et messages privés

## Tester les fonctionnalités

Chasses, côté concepteur :

1. Ouvrir `/login` et se connecter avec `designer@example.com`.
2. Ouvrir `/hunt`, créer une chasse, puis la publier.

Administration : se connecter avec `admin@example.com`, ouvrir `/admin`, puis « Users ».

API, avec l'adresse affichée par `composer start` (ajouter `-k` en HTTPS) :

```bash
curl -X POST http://127.0.0.1:8000/api/login_check -H 'Content-Type: application/json' -d '{"userEmail":"player@example.com","password":"password"}'
```

```bash
curl http://127.0.0.1:8000/api/me -H 'Authorization: Bearer <token>'
```

Sans jeton, `/api/me` répond 401.

Classements, avec le même jeton :

| Route | Contenu |
| --- | --- |
| `/api/rankings/players` | Classement général des joueurs |
| `/api/rankings/clans` | Classement général des clans |
| `/api/hunts/{id}/score` | Classements d'une chasse publiée |

Seule la meilleure partie terminée d'un joueur compte sur chaque chasse. Le score d'un clan sur une chasse est la moyenne des meilleurs scores de ses membres en équipe, à partir de 2 joueurs. Son score général est la somme de ces moyennes.

Pour jouer une partie, suivre le README du front. Les réponses des énigmes de texte sont dans la colonne `expected_answer` de la table `riddle`, visible dans Adminer.

## Tests et qualité

```bash
composer test
```

Cette commande lance PHP CS Fixer, PHPStan, Twig CS Fixer, la vérification des fichiers YAML et les tests Codeception. `composer fix` corrige le style automatiquement. La CI GitLab exécute `composer test`.

## Déploiement en production

Sur le serveur, Docker Compose lance cinq services : PostgreSQL, PHP, nginx, le front et, à la demande, le chargement des fixtures. nginx écoute seulement sur `127.0.0.1:8080`. Apache, déjà installé sur le serveur, gère le nom de domaine et le HTTPS, et lui transmet les requêtes.

| Adresse | Contenu |
| --- | --- |
| `/` | Site des concepteurs (Symfony) |
| `/admin` | Administration EasyAdmin |
| `/api` | API |
| `/app/` | Application React des participants |

### Prérequis

- Docker et Docker Compose
- Apache avec un certificat HTTPS pour le domaine, et les modules `proxy`, `proxy_http` et `headers`
- Un accès à Internet pendant la construction des images (Composer, npm et les bibliothèques JavaScript du site des concepteurs)

### Installation

Les deux dépôts doivent être clonés dans le même dossier :

```bash
git clone https://iut-info.univ-reims.fr/gitlab/re0055/sae5-01-back.git
git clone https://iut-info.univ-reims.fr/gitlab/re0055/sae5-01-front.git
cd sae5-01-back
cp .env.prod.example .env.prod.local
```

Dans `.env.prod.local`, renseignez `SITE_URL` (l'adresse publique, par exemple `https://sae.example.com`) et les trois secrets. Générez chaque secret avec `openssl rand -hex 32`. Ce fichier est ignoré par Git et n'est pas copié dans les images.

Construisez et lancez la pile :

```bash
docker compose -f compose.yaml -f compose.prod.yaml --env-file .env.prod.local up -d --build --wait
```

Au démarrage, PHP attend la base puis exécute les migrations. Pendant ces quelques secondes, le site répond « 502 Bad Gateway ».

Générez ensuite les clés JWT, une seule fois. Elles sont conservées dans le volume `jwt_keys` :

```bash
docker compose -f compose.yaml -f compose.prod.yaml --env-file .env.prod.local exec -u root php sh -c 'bin/console lexik:jwt:generate-keypair --skip-if-exists && chown -R www-data: config/jwt'
```

Chargez enfin les données de démonstration. Comme `composer db`, cette commande **vide la base** avant de la remplir :

```bash
docker compose -f compose.yaml -f compose.prod.yaml --env-file .env.prod.local run --rm fixtures
```

Les comptes sont ceux de [Comptes et données de démonstration](#comptes-et-données-de-démonstration).

### Apache

Activez les modules (Debian et Ubuntu) :

```bash
sudo a2enmod proxy proxy_http headers
```

Dans le `VirtualHost` HTTPS du domaine, ajoutez :

```apache
ProxyPreserveHost On
RequestHeader set X-Forwarded-Proto "https"
ProxyPass / http://127.0.0.1:8080/
ProxyPassReverse / http://127.0.0.1:8080/
```

Puis rechargez Apache avec `sudo systemctl reload apache2`. `ProxyPreserveHost` transmet le nom de domaine à Symfony, et `X-Forwarded-Proto` lui indique que la connexion est en HTTPS. Sans ces deux lignes, Symfony produirait des adresses en `http://127.0.0.1:8080` au lieu de l'adresse publique.

### Mise à jour

```bash
git -C ../sae5-01-front pull
git pull
docker compose -f compose.yaml -f compose.prod.yaml --env-file .env.prod.local up -d --build --wait
```

La base et les clés JWT sont conservées dans des volumes. N'utilisez pas `down -v`, qui les supprime.

### Variantes

- Autre port local : `HTTP_PORT` dans `.env.prod.local`, et le même port dans la configuration d'Apache.
- Front cloné ailleurs : `FRONT_PATH=<chemin du dépôt front>` dans `.env.prod.local`.
- Journaux : `docker compose -f compose.yaml -f compose.prod.yaml --env-file .env.prod.local logs php`.

## En cas de problème

- Port 5432 déjà utilisé : arrêter l'autre serveur PostgreSQL, ou changer le port dans `compose.override.yaml` et `DATABASE_URL`.
- `JWTEncodeFailureException` : regénérer les clés avec la commande ci-dessus.
- « Undefined method » dans les tests après un changement de branche : lancer `vendor/bin/codecept build`.
