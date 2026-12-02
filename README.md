# EMC - Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Symfony 7.4, PHP 8.2+, MySQL 8.4, Doctrine ORM et migrations.
Dépôt public : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).

## Démarrer

Avec Docker Desktop (conteneurs Linux) et PowerShell 7 :

```powershell
pwsh -File ./start.ps1
```

Le script génère des secrets locaux, construit PHP/Apache et MySQL, applique les migrations, charge la démo et crée les comptes manquants.
Adresse par défaut : http://127.0.0.1:8080. Comptes : `admin`, `librarian`, `member`.
Le mot de passe généré est affiché par le script et conservé dans `.env.docker.local`, ignoré par Git.
Les données et comptes existants sont préservés au redémarrage. Voir [INSTALL.md](INSTALL.md) pour les prérequis et le dépannage.

## Fonctionnalités

- Catalogue public : recherche par titre, pagination, éditions, disponibilité par site et couvertures importées.
- Catalogue interne : création, modification et suppression contrôlée des œuvres, éditions, exemplaires, contributions, contributeurs, sites, formules et adhérents.
- Prêts : adhésion active, quota par formule, échéance plafonnée à la fin d'adhésion, retours et historique ; verrous et contraintes contre les doubles attributions.
- Réservations : file FIFO par édition, une demande ouverte par membre, préférence pour une copie au site de retrait, réception intersites, annulation et expiration.
- Retrait pendant trois jours calendaires, jour de disponibilité compris ; le délai commence à réception pour un transfert.
- Prolongation : une fois, avant retard, sans réservation ouverte ; nouvelle échéance limitée à l'adhésion.
- Pénalités de démonstration : 1 MAD par jour de retard, plafond de 50 MAD ; perte à 200 MAD et dégradation à 50 MAD en supplément. Les montants sont calculés en centimes, sans paiement réel.
- Comptes : adhérent limité à ses propres prêts/réservations, bibliothécaire pour la gestion courante, administrateur pour suppressions et configuration des sites/formules.
- Statistiques : rotation sur tout l'historique, documents les plus empruntés et documents jamais empruntés.
- Open Library : import d'un ISBN ou d'un lot de 20, auteurs, éditeur, année et couverture ; aucune fiche locale existante n'est écrasée.

Les formulaires de mutation utilisent POST et CSRF ; les erreurs métier attendues sont affichées sans masquer les autres erreurs techniques.
Le personnel traite les retours, incidents et réceptions ; le membre réserve, consulte son historique et demande une prolongation depuis son espace.

## Démonstration

300 œuvres (200 livres, 60 BD, 40 DVD), 310 éditions, 620 exemplaires sur deux sites, 60 contributeurs, 444 crédits, trois formules et 30 adhérents fictifs.
Les 20 prêts comprennent dix retours, six prêts non échus et quatre retards, relativement au jour de référence.
Les noms et publications sont synthétiques ; aucun ISBN n'est inventé. Les réservations se créent depuis l'interface.

```powershell
php bin/console app:demo --date=2026-12-02
```

La commande locale exige une base applicative vide : elle ne purge ni ne remplace des données. Sans date, elle utilise le jour courant du Maroc.
Le démarrage Docker utilise `app:bootstrap`, qui conserve un catalogue déjà présent.

## Développement local

Utiliser PHP 8.2 avec pdo_mysql, Composer 2 et PowerShell 7. Sur la machine du candidat :

```powershell
$env:Path = "C:\xampp\php;$env:Path"
```

Les fichiers `.env.local` et `.env.test.local` doivent fournir APP_SECRET et DATABASE_URL ; `.env.example` décrit les variables sans secret.
Pour le MySQL local uniquement : `docker compose --env-file .env.local up -d --wait database`.
Le service local écoute sur 3308 et initialise emc_mediatheque et emc_mediatheque_test.
Le suffixe `_test` est ajouté automatiquement : conserver emc_mediatheque dans les URL des deux fichiers locaux.

```powershell
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
php -S 127.0.0.1:8000 -t public
```

Pour créer les comptes locaux, définir DEMO_PASSWORD dans le processus puis lancer `php bin/console app:accounts`. Un mot de passe d'au moins douze caractères est requis.

## Vérification

Dernière suite complète : **257 tests, 610 assertions**. Les tests couvrent les invariants, MySQL, deux connexions concurrentes, les formulaires, permissions et imports avec API simulée.
L'API Books Open Library a également été appelée en lecture seule ; ses données restent à vérifier par le personnel.
La livraison Docker est vérifiée dans des conteneurs isolés avec un volume de base neuf, sans vendor local.

```powershell
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/console lint:twig templates
php bin/console doctrine:schema:validate
php bin/phpunit
```

## Périmètre et limites

Les livrables des cinq niveaux sont implémentés ; l'évaluation finale appartient au jury. Le suivi détaillé figure dans [docs/CHALLENGE.md](docs/CHALLENGE.md).
L'expiration des réservations est traitée aux opérations et via « Actualiser la file », sans tâche planifiée.
Pas de paiement, notification email, journal général des transferts hors réservation ou inscription publique.
Les métadonnées Open Library sont des suggestions à relire ; les imports ne fusionnent pas des œuvres sur leur seul titre.
Le démarrage de démonstration reste lié à 127.0.0.1 ; une mise en production publique exige une configuration d'exploitation adaptée.

## Documents

- [Modèle et diagrammes](docs/MODELE.md), [journal de décisions](docs/DECISIONS.md), [installation](INSTALL.md).
- [Bilan des vérifications](docs/VERIFICATION.md).
- [Note conceptuelle d'une page](output/pdf/note-conceptuelle.pdf).
- [Source LaTeX de la note](docs/note-conceptuelle.tex) : régénération avec XeLaTeX et Python/pypdf via `python tools/build_note.py`. Le script compile deux fois, vérifie la page unique et garde les fichiers auxiliaires dans var/latex.
- [Rendu et brouillon d'email](docs/SUBMISSION.md).
- Traces IA facultatives : output/ai/traces-ia.zip, conservées localement et exclues du dépôt public.
