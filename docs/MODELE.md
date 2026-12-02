# Modèle de données

## Périmètre et état

Cette première étape décrit uniquement le catalogue : les deux sites, les œuvres, les éditions, les exemplaires et les contributeurs.
Les six entités Doctrine et la migration du catalogue sont implémentées et vérifiées sur MySQL 8.4.
Les adhérents, abonnements, prêts, réservations, pénalités et transferts seront ajoutés lors de leurs tâches respectives.
Le niveau 1 du challenge n'est donc pas encore atteint.

## Les trois niveaux d'un document

Une **œuvre** représente le contenu, une **édition** représente sa publication, et un **exemplaire** représente l'objet physique.

Exemple fictif : le roman « Le Voyage des dunes » est une œuvre ; ses publications de 2020 et de 2025 sont deux éditions ; les trois livres possédés par le réseau sont trois exemplaires.
Un prêt portera plus tard sur un exemplaire précis, jamais directement sur l'œuvre.

## Diagramme du catalogue

```mermaid
erDiagram
    LIBRARY ||--o{ COPY : houses
    WORK ||--o{ EDITION : has
    EDITION ||--o{ COPY : has
    EDITION ||--o{ CONTRIBUTION : credits
    CONTRIBUTOR ||--o{ CONTRIBUTION : receives

    LIBRARY {
        int id PK
        string code UK
        string name
    }
    WORK {
        int id PK
        string title
        string kind
    }
    EDITION {
        int id PK
        int work_id FK
        string isbn UK "nullable"
        string publisher "nullable"
        int year "nullable"
    }
    COPY {
        int id PK
        int edition_id FK
        int library_id FK
        string inventory_code UK
        string physical_condition
    }
    CONTRIBUTOR {
        int id PK
        string name
    }
    CONTRIBUTION {
        int id PK
        int edition_id FK
        int contributor_id FK
        string role
    }
```

Chaque édition dépend d'une seule œuvre ; chaque exemplaire dépend d'une seule édition et d'un seul site courant.
Une œuvre peut être cataloguée avant de recevoir une édition, et une édition avant de recevoir un exemplaire.
Une contribution relie exactement une personne, une édition et un rôle ; une édition peut avoir plusieurs contributeurs.

## Tables implémentées

Les noms de classes et de colonnes restent en anglais ; les libellés de l'interface seront en français.
Tous les identifiants sont des `INT` générés par MySQL ; les clés étrangères ont le même type.
Les chaînes utilisent `utf8mb4` pour conserver les titres et noms, notamment en français et en arabe.

| Classe / table | Champs hors identifiant | Contraintes |
| --- | --- | --- |
| `Library` / `library` | `code VARCHAR(20)`, `name VARCHAR(120)` | Champs obligatoires ; code unique dans le réseau. |
| `Work` / `work` | `title VARCHAR(255)`, `kind VARCHAR(10)` | Champs obligatoires ; titre non unique. |
| `Edition` / `edition` | `work_id INT`, `isbn VARCHAR(13) NULL`, `publisher VARCHAR(255) NULL`, `year SMALLINT NULL` | Œuvre obligatoire ; ISBN renseigné unique dans le catalogue. |
| `Copy` / `copy` | `edition_id INT`, `library_id INT`, `inventory_code VARCHAR(40)`, `physical_condition VARCHAR(10)` | Tous obligatoires ; code d'inventaire unique dans tout le réseau. |
| `Contributor` / `contributor` | `name VARCHAR(160)` | Nom obligatoire, non unique : des homonymes sont possibles. |
| `Contribution` / `contribution` | `edition_id INT`, `contributor_id INT`, `role VARCHAR(15)` | Tous obligatoires ; unicité du triplet édition, contributeur, rôle. |

Un champ texte obligatoire devra contenir au moins un caractère après suppression des espaces de début et de fin.
Un champ texte facultatif vide sera représenté par `NULL`.
Les validations sont testées dans les entités ; les contraintes d'unicité et les clés étrangères sont testées sur MySQL 8.4.
La longueur est mesurée en points de code Unicode, comme les colonnes MySQL, pour ne pas accepter un emoji composé qui dépasserait la capacité du champ.

## Valeurs finies

Ces valeurs sont des enums PHP adossées à des chaînes, stockées en `VARCHAR` par Doctrine.

| Enum | Valeurs stockées | Sens |
| --- | --- | --- |
| `MediaKind` | `book`, `comic`, `dvd` | Livre, bande dessinée ou DVD. |
| `CopyCondition` | `good`, `damaged`, `lost` | État physique ou perte de l'exemplaire. |
| `ContributorRole` | `author`, `translator`, `illustrator`, `director` | Auteur, traducteur, illustrateur ou réalisateur. |

L'état physique d'un exemplaire ne représente pas sa disponibilité : un livre en bon état peut être prêté.
La disponibilité sera calculée avec les prêts et réservations lors de leur implémentation ; aucun booléen `available` n'est prévu dans ce socle.

## ISBN et métadonnées

- L'ISBN appartient à l'édition ; plusieurs exemplaires d'une édition partagent donc le même ISBN.
- L'ISBN reste facultatif, notamment pour les DVD et les documents non identifiés ; plusieurs éditions sans ISBN sont autorisées.
- Un ISBN renseigné sera stocké sous forme ISBN-13 valide, sans espaces ni tirets ; un ISBN-10 valide sera converti avant stockage.
- L'éditeur et l'année restent facultatifs pour permettre de cataloguer un document dont la fiche est incomplète.
- Une année renseignée devra être comprise entre 1 et 9999 ; aucune date complète n'est inventée.
- L'import Open Library et le traitement des conflits de métadonnées restent hors de cette tâche.

## Contributions

Les contributions sont rattachées à l'édition : une traduction ou une illustration peut changer d'une édition à l'autre.
Un même contributeur peut avoir plusieurs rôles pour la même édition, mais un rôle identique ne doit pas être ajouté deux fois.
Les auteurs d'une œuvre se retrouvent à travers les contributions de ses éditions ; aucune seconde relation auteur–œuvre n'est maintenue.

## Sites, intégrité et suppression

- Le modèle accepte plusieurs sites ; les futures données de démonstration en créeront deux, comme demandé dans l'énoncé.
- `Copy.library` désigne le site courant de l'exemplaire ; le parcours et l'historique d'un transfert seront conçus séparément.
- Toutes les relations du diagramme sont protégées par des clés étrangères MySQL.
- Les suppressions d'objets encore référencés seront refusées par la base, sans suppression en cascade des exemplaires.
- Aucune table générique de métadonnées, hiérarchie d'héritage ou classe de base métier n'est nécessaire.

## Vérification

Ces comportements sont couverts par `tests/Unit/CatalogueTest.php`, `tests/Unit/IsbnTest.php` et `tests/Integration/CatalogueStorageTest.php`.

| Règle | Cas accepté | Cas refusé |
| --- | --- | --- |
| Texte requis | Nom ou titre non vide, espaces extérieurs retirés. | Texte vide, composé d'espaces ou dépassant la longueur du champ. |
| Valeurs finies | Type, état ou rôle appartenant à son enum. | Valeur inconnue à l'entrée de l'application. |
| ISBN | ISBN-13 valide ou conversion d'un ISBN-10 valide ; absence autorisée. | Mauvaise longueur, caractères invalides ou clé de contrôle erronée. |
| Année | Année entre 1 et 9999, ou absence. | Année hors limites. |
| Unicité des codes | Codes de site et d'inventaire distincts. | Deux sites de même code ou deux exemplaires de même code d'inventaire. |
| Unicité ISBN | Plusieurs exemplaires d'une édition, ou plusieurs éditions sans ISBN. | Deux fiches d'édition distinctes avec le même ISBN renseigné. |
| Contributions | Plusieurs auteurs ou plusieurs rôles pour une personne. | Doublon exact du triplet édition, contributeur, rôle. |
| Intégrité des relations | Relations vers des objets persistés ; suppression d'un objet non référencé. | Référence inexistante ou suppression d'un objet encore référencé. |

Les imports, prêts, réservations et changements d'état physique restent hors de cette étape.
