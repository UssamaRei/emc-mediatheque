# EMC — Réseau de médiathèques

Sujet 4 du PFE Challenge EMC : gérer le catalogue, les adhérents, les prêts et les réservations de deux médiathèques.

Dépôt public : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).

## État actuel

Le socle Symfony 7.4 est installé et le modèle du catalogue est décrit dans [docs/MODELE.md](docs/MODELE.md). Aucun niveau métier n'est encore atteint.
La base MySQL, les entités, les migrations, les tests métier et les écrans seront ajoutés par petites étapes.

## Prérequis

- PHP 8.2+ avec les extensions demandées par Composer.
- Composer 2.
- MySQL 8 pour les prochaines étapes ; aucune connexion n'est nécessaire pour ce socle.

## Installation

```powershell
composer install
Copy-Item .env.example .env.dev.local
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copier la valeur générée dans `APP_SECRET` de `.env.dev.local`.
Ce fichier local est ignoré par Git.

```powershell
php bin/console about
php -S 127.0.0.1:8000 -t public
```

Le serveur de développement écoute sur http://127.0.0.1:8000 ; il n'y a pas encore de page applicative.
Arrêter le serveur avec Ctrl+C.

Sur cette machine, la commande `php` pointe vers PHP 8.0 : utiliser `C:\xampp\php\php.exe` (PHP 8.2) et lancer Composer avec :

```powershell
& C:\xampp\php\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
& C:\xampp\php\php.exe bin/console about
& C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

## Vérification du socle

```powershell
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/console lint:yaml config
```

Aucune règle métier n'est encore écrite : les tests succès/échec seront ajoutés avec chaque règle.

## Travail restant

- Niveau 1 : modèle documenté, MySQL, migrations, données de démonstration et gestion des objets principaux.
- Niveau 2 : prêts selon abonnement, file de réservations, prolongations, retards, pertes et dégradations, avec tests.
- Niveau 3 : comptes et rôles, catalogue public, espace adhérent et statistiques.
- Niveau 4 : import ISBN avec Open Library.
- Niveau 5 : lancement Docker et guide INSTALL.md.
- Rendu : dépôt GitHub public, note conceptuelle PDF d'une page et traces IA facultatives.

Le modèle du catalogue et son diagramme sont dans [docs/MODELE.md](docs/MODELE.md).
Les décisions sont consignées dans [docs/DECISIONS.md](docs/DECISIONS.md). Les règles de développement figurent dans `AGENTS.md`.
