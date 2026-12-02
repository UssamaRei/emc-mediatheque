# EMC — Réseau de médiathèques

Sujet 4 du PFE Challenge EMC : gérer le catalogue, les adhérents, les prêts et les réservations de deux médiathèques.

Dépôt public : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).

## État actuel

Le catalogue, les adhésions et les prêts disposent de neuf entités Doctrine, de trois migrations MySQL et de 178 tests automatisés.
Les œuvres, éditions, exemplaires et contributions peuvent être persistés avec validation des champs, ISBN, unicité et intégrité référentielle.
Les emprunts contrôlent la validité de l'adhésion, le quota, l'état physique et la disponibilité de l'exemplaire ; les retours libèrent l'exemplaire et conservent l'historique.
Les échéances suivent la durée de la formule, plafonnée à l'expiration de l'adhésion ; les transactions protègent les emprunts concurrents.
**Aucun niveau complet n'est encore atteint** : les données de démonstration et écrans restent à réaliser.

## Prérequis

- PHP 8.2+ avec `pdo_mysql` et les extensions demandées par Composer.
- Composer 2.
- Docker avec Compose pour le service MySQL 8.4 fourni.
- PowerShell 7 pour les commandes de configuration ci-dessous.

## Installation

Depuis la racine du dépôt, vérifier `php -v` : la version doit être au moins 8.2.
Sur la machine du candidat, sélectionner PHP 8.2 dans le terminal courant uniquement :

```powershell
$env:Path = "C:\xampp\php;$env:Path"
```

Sur une nouvelle copie, générer la configuration locale. Le script refuse de remplacer un fichier local existant.
`.env.example` décrit les variables ; les secrets générés restent dans des fichiers ignorés par Git.

```powershell
if ((Test-Path .env.local) -or (Test-Path .env.test.local)) { throw 'Configuration locale déjà présente.' }
$appSecret = php -r 'echo bin2hex(random_bytes(32));'
$dbPassword = php -r 'echo bin2hex(random_bytes(16));'
$settings = @(
    "APP_SECRET=$appSecret"
    'DB_PORT=3308'
    "DB_PASSWORD=$dbPassword"
    "DATABASE_URL=mysql://emc:${dbPassword}@127.0.0.1:3308/emc_mediatheque?serverVersion=8.4.0&charset=utf8mb4"
)
Set-Content .env.local -Value $settings -Encoding utf8NoBOM
Copy-Item .env.local .env.test.local
composer install
docker compose --env-file .env.local up -d --wait database
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

MySQL écoute uniquement sur `127.0.0.1:3308`. Si ce port est occupé, modifier `DB_PORT` et le port de `DATABASE_URL` dans les deux fichiers locaux avant le démarrage.
Le service initialise `emc_mediatheque` et `emc_mediatheque_test` au premier démarrage sur un volume vide.
L'environnement `test` ajoute automatiquement `_test` au nom de base : conserver `emc_mediatheque` dans les deux URL.

Pour démarrer le serveur PHP de développement :

```powershell
php -S 127.0.0.1:8000 -t public
```

Il n'y a pas encore de page applicative ; le catalogue, les adhésions et les prêts sont vérifiés par les tests et les commandes Doctrine.
Arrêter PHP avec Ctrl+C ; arrêter MySQL sans supprimer les données avec `docker compose --env-file .env.local stop database`.

## Vérification

```powershell
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/console lint:yaml config
php bin/console doctrine:schema:validate
php bin/phpunit
```

Résultat vérifié : **178 tests, 336 assertions**, sur PHP 8.2 et MySQL 8.4, dont deux connexions concurrentes pour les emprunts.
Le rollback puis la réapplication de chaque migration ont également été vérifiés sur la base de test.
La suite `unit` peut être exécutée séparément avec `php bin/phpunit --testsuite unit`.
Les tests d'intégration refusent toute base autre que `emc_mediatheque_test` ; ils annulent leurs transactions ou suppriment leurs seules données de test après les scénarios nécessitant des commits réels.

## Travail restant

- Niveau 1 : données de démonstration et back-office des objets principaux.
- Niveau 2 : file de réservations, prolongations, pénalités de retard, gestion des pertes et dégradations, avec tests.
- Niveau 3 : comptes et rôles, catalogue public, espace adhérent et statistiques.
- Niveau 4 : import ISBN avec Open Library.
- Niveau 5 : lancement Docker de l'application complète, guide INSTALL.md et vérification sur machine propre.
- Rendu : note conceptuelle PDF d'une page et traces IA facultatives ; maintenir les pushes sur `main` jusqu'à l'échéance.

Le modèle du catalogue et des adhésions, avec les diagrammes, est dans [docs/MODELE.md](docs/MODELE.md).
Les décisions sont consignées dans [docs/DECISIONS.md](docs/DECISIONS.md). Les règles de développement figurent dans `AGENTS.md`.
Le suivi des exigences de l'archive est dans [docs/CHALLENGE.md](docs/CHALLENGE.md).
