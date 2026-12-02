# EMC — Réseau de médiathèques

Sujet 4 du PFE Challenge EMC : gérer le catalogue, les adhérents, les prêts et les réservations de deux médiathèques.

Dépôt public : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).

## État actuel

Le catalogue, les adhésions et les prêts disposent de neuf entités Doctrine, de trois migrations MySQL et de 203 tests automatisés.
Les œuvres, éditions, exemplaires et contributions peuvent être persistés avec validation des champs, ISBN, unicité et intégrité référentielle.
Les emprunts contrôlent la validité de l'adhésion, le quota, l'état physique et la disponibilité de l'exemplaire ; les retours libèrent l'exemplaire et conservent l'historique.
Les échéances suivent la durée de la formule, plafonnée à l'expiration de l'adhésion ; les transactions protègent les emprunts concurrents.
Un jeu de démonstration reproductible fournit 300 œuvres et 620 exemplaires, avec adhérents et prêts en cours/passés.
**Niveau 1 implémenté et vérifié localement** : modèle, migrations, données de démonstration et back-office des objets principaux. Les niveaux suivants restent partiels.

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

## Données de démonstration

Après les migrations, charger une base applicative vide :

```powershell
php bin/console app:demo
```

La date de référence est le jour courant au Maroc. Pour reproduire exactement les scénarios du challenge :

```powershell
php bin/console app:demo --date=2026-12-02
```

La commande vérifie que les neuf tables applicatives sont vides, puis charge le jeu dans une seule transaction.
Une base occupée est refusée, y compris lors d'un second lancement : aucun enregistrement existant n'est purgé ni remplacé.
La date doit être un jour valide au format `YYYY-MM-DD`, dans les années 1001 à 9998, afin de garder les périodes relatives compatibles avec MySQL.

| Données | Nombre / scénarios |
| --- | --- |
| Sites | 2 médiathèques, Nord et Sud. |
| Catalogue | 300 œuvres : 200 livres, 60 BD, 40 DVD ; 310 éditions et 620 exemplaires répartis sur les deux sites. |
| Contributions | 60 contributeurs fictifs et 444 crédits : auteurs, traducteurs, illustrateurs et réalisateurs. |
| Formules | Standard : 3 prêts / 21 jours ; Passion lecture : 5 / 28 ; Étudiant : 2 / 14. |
| Adhérents | 30 fictifs : 24 actifs, 4 expirés et 2 dont l'adhésion débute plus tard. |
| Prêts | 20 : 10 retournés, 6 en cours avant échéance, 4 en retard, au jour de référence. |

Les noms et publications sont synthétiques et signalés « Démo » ; aucun ISBN n'est inventé pour les publications fictives.
Certains exemplaires sont perdus ou endommagés ; les prêts de démonstration utilisent uniquement des exemplaires en bon état.
Les données locales de développement ont été chargées avec la référence du 2 décembre 2026 ; elles restent distinctes de la base de test.

## Serveur de développement

Pour démarrer le serveur PHP de développement :

```powershell
php -S 127.0.0.1:8000 -t public
```

Ouvrir http://127.0.0.1:8000 pour accéder au back-office. Les comptes et rôles restent à réaliser au niveau 3 ; le serveur de développement est lié à 127.0.0.1.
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

Résultat vérifié : **203 tests, 462 assertions**, sur PHP 8.2 et MySQL 8.4, dont deux connexions concurrentes pour les emprunts et les parcours navigateur.
Le rollback puis la réapplication de chaque migration ont également été vérifiés sur la base de test.
La suite `unit` peut être exécutée séparément avec `php bin/phpunit --testsuite unit`.
Les tests d'intégration refusent toute base autre que `emc_mediatheque_test` ; ils annulent leurs transactions ou suppriment leurs seules données de test après les scénarios nécessitant des commits réels.

## Travail restant

- Niveau 1 : livrables en place ; maintenir les vérifications lors des évolutions.
- Niveau 2 : file de réservations, prolongations, pénalités de retard, gestion des pertes et dégradations, avec tests.
- Niveau 3 : comptes et rôles, catalogue public, espace adhérent et statistiques.
- Niveau 4 : import ISBN avec Open Library.
- Niveau 5 : lancement Docker de l'application complète, guide INSTALL.md et vérification sur machine propre.
- Rendu : note conceptuelle PDF d'une page et traces IA facultatives ; maintenir les pushes sur `main` jusqu'à l'échéance.

Le modèle du catalogue et des adhésions, avec les diagrammes, est dans [docs/MODELE.md](docs/MODELE.md).
Les décisions sont consignées dans [docs/DECISIONS.md](docs/DECISIONS.md). Les règles de développement figurent dans `AGENTS.md`.
Le suivi des exigences de l'archive est dans [docs/CHALLENGE.md](docs/CHALLENGE.md).

## Back-office

Les listes paginées proposent création, modification et suppression pour les sites, œuvres, éditions, exemplaires, contributeurs, contributions, formules et adhérents.
Les prêts proposent un choix de membre/exemplaire et un bouton de retour ; la date est le jour courant du Maroc et l'historique est conservé.
Toutes les mutations utilisent POST et CSRF. Les règles métier, doublons et références bloquant une suppression donnent un message de refus ; revenir au formulaire avec le navigateur pour corriger les champs.
Les prêts ne disposent pas de modification ni de suppression générique : les opérations passent par les services transactionnels.
Les tests navigateur couvrent les huit parcours CRUD, les pages et formulaires, les refus de validation/CSRF, les références et le parcours emprunt/retour.
