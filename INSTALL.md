# Installation et démonstration

## Démarrage Docker en une commande

Prérequis : Docker Desktop démarré avec les conteneurs Linux, Docker Compose et PowerShell 7.
Depuis la racine d'une copie du dépôt :

```powershell
pwsh -File ./start.ps1
```

Le script crée un fichier local ignoré `.env.docker.local` avec des secrets aléatoires, construit PHP 8.2/Apache et MySQL 8.4, applique les migrations, charge les données de démonstration seulement si le catalogue est vide, puis crée les comptes manquants.
Le premier build télécharge les images et dépendances ; laisser la commande terminer. Les lancements suivants réutilisent les couches et volumes existants.

L'adresse par défaut est http://127.0.0.1:8080. Le script affiche le mot de passe de démonstration généré localement ; il reste également dans `.env.docker.local`, champ `DEMO_PASSWORD`.

| Identifiant | Rôle | Parcours |
| --- | --- | --- |
| `admin` | Administrateur | Catalogue interne, configuration des sites/formules, suppressions, circulation, statistiques et imports. |
| `librarian` | Bibliothécaire | Catalogue interne, circulation et imports ; suppressions et configuration des sites/formules refusées. |
| `member` | Adhérent DEMO-021 | Ses prêts, réservations et historique, réservation et prolongation de ses propres prêts. |

Les trois comptes de démonstration partagent le secret local généré. Les comptes existants et leurs mots de passe ne sont pas remplacés lors d'un redémarrage.
Le catalogue public est accessible sans connexion. Aucun paiement ni email réel n'est envoyé.

## Commandes de maintenance

```powershell
docker compose --env-file .env.docker.local -f compose.delivery.yaml ps
docker compose --env-file .env.docker.local -f compose.delivery.yaml logs web
docker compose --env-file .env.docker.local -f compose.delivery.yaml stop
docker compose --env-file .env.docker.local -f compose.delivery.yaml up -d --wait
```

Le démarrage conserve la base existante et réapplique uniquement les migrations manquantes. Le chargement de démonstration refuse de purger une base occupée.

## Dépannage

- Port occupé : modifier `APP_PORT` dans `.env.docker.local`, puis relancer `start.ps1`.
- Docker inaccessible : démarrer Docker Desktop et attendre que le moteur Linux soit prêt.
- Build lent ou accès réseau indisponible : vérifier la connexion aux registres Docker, à Packagist et à GitHub, puis relancer ; les données existantes restent dans les volumes.
- Base non saine : consulter les logs du service `database` ; ne pas modifier `DB_PASSWORD` après création du volume sans modifier aussi le compte MySQL.
- Compte membre manquant : le compte de démonstration attend l'adhérent DEMO-021 ; conserver le jeu de démonstration ou créer un compte lié à un adhérent valide.
- API Open Library indisponible : les imports affichent un refus ; aucune valeur locale n'est écrasée. Réessayer ultérieurement.

## Développement et tests

Le fichier `compose.yaml` sert uniquement à MySQL local sur 3308 ; `compose.delivery.yaml` sert à la livraison complète et n'expose pas MySQL sur l'hôte.
Pour l'installation PHP locale et les tests, suivre le README. Sélectionner PHP 8.2+, appliquer les migrations sur la base de développement et sur la base `_test`, puis lancer :

```powershell
php bin/phpunit
php bin/console lint:container
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
```

La démonstration Docker génère ses périodes relativement au jour courant du Maroc. L'option locale `app:demo --date=2026-12-02` permet de reproduire la référence du challenge sur une base vide.
