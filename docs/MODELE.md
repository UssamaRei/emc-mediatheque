# Modèle de données

## Périmètre et état

Le modèle couvre le catalogue, les adhérents, formules, prêts/retours, réservations et comptes.
Les onze entités Doctrine et les sept migrations sont implémentées et vérifiées sur MySQL 8.4.
Les réservations incluent le transfert vers le site de retrait ; pénalités et prolongations sont détaillées en fin de document.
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
La disponibilité tient compte des prêts et des exemplaires retenus pour une réservation ; aucun booléen `available` redondant n'est stocké.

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

## Adhérents et formules

```mermaid
erDiagram
    SUBSCRIPTION_PLAN ||--o{ LIBRARY_MEMBER : covers

    SUBSCRIPTION_PLAN {
        int id PK
        string code UK
        string name
        int max_loans
        int loan_days
    }
    LIBRARY_MEMBER {
        int id PK
        string number UK
        string name
        int plan_id FK
        date starts_on
        date expires_on
    }
```

Un adhérent appartient au réseau et dispose d'une formule courante ; il n'est pas limité à un site.
Une formule peut être partagée par plusieurs adhérents ou ne pas encore être utilisée.

| Classe / table | Champs hors identifiant | Contraintes |
| --- | --- | --- |
| `SubscriptionPlan` / `subscription_plan` | `code VARCHAR(20)`, `name VARCHAR(120)`, `max_loans SMALLINT`, `loan_days SMALLINT` | Champs obligatoires ; code unique ; limites entières de 1 à 32767. |
| `Member` / `library_member` | `number VARCHAR(40)`, `name VARCHAR(160)`, `plan_id INT`, `starts_on DATE`, `expires_on DATE` | Champs obligatoires ; numéro unique ; formule existante ; fin égale ou postérieure au début. |

Les textes suivent les mêmes règles Unicode que le catalogue ; les noms restent non uniques pour accepter les homonymes.
Les formules sont des enregistrements configurables et non une enum : chacune définit son nombre maximal de prêts simultanés et sa durée en jours.
Le plafond technique de 32767 correspond au stockage `SMALLINT` signé ; ce n'est pas une recommandation de quota métier.

### Validité de l'adhésion

- Les dates sont stockées via `DateTimeImmutable` et `DATE`, avec des années entre 1000 et 9999.
- La période inclut le premier et le dernier jour ; une adhésion d'une seule journée est valide.
- Les dates représentent des jours calendaires : l'heure est retirée sans convertir implicitement le fuseau.
- `Member::isActiveOn` reçoit le jour à vérifier ; les futurs appelants fourniront le jour local du Maroc.
- Un jour avant le début ou après la fin renvoie `false` ; les tests sont indépendants de l'horloge de la machine.
- Les objets date fournis par l'appelant ne sont pas modifiés.

Les paramètres de prêt sont appliqués par le cas d'usage `BorrowCopy` et l'entité `Loan` décrits ci-dessous.
La formule et les dates courantes sont modifiables dans le back-office ; un historique structuré des renouvellements d'adhésion n'est pas implémenté.

### Intégrité et tests

`tests/Unit/MembershipTest.php` couvre les textes, quotas, durées et périodes en succès et en échec.
`tests/Integration/MembershipStorageTest.php` vérifie la persistance MySQL, la relation obligatoire et l'unicité des codes/numéros.

| Règle | Cas accepté | Cas refusé |
| --- | --- | --- |
| Quotas et durée | Valeurs positives, dont les bornes 1 et 32767. | Zéro, valeurs négatives ou supérieures à 32767. |
| Période | Début avant la fin ou même jour, dates compatibles MySQL. | Fin avant le début ou années hors de la plage retenue. |
| Validité au jour donné | Premier jour, jours intermédiaires et dernier jour. | Jour avant la période ou après son expiration. |
| Identifiants | Codes de formules et numéros d'adhérents distincts ; homonymes autorisés. | Code ou numéro déjà utilisé. |
| Formule obligatoire | Référence vers une formule persistée. | Formule inexistante ou référence nulle en base. |
| Suppression | Formule inutilisée ; adhérent sans prêts, sans supprimer sa formule. | Suppression d'une formule encore utilisée par un adhérent. |

## Prêts et retours

```mermaid
erDiagram
    LIBRARY_MEMBER ||--o{ LOAN : borrows
    COPY ||--o{ LOAN : history
    COPY |o--o| LOAN : active
    LOAN {
        int id PK
        int member_id FK
        int copy_id FK
        int active_copy_id FK,UK "nullable"
        date started_on
        date due_on
        date returned_on "nullable"
    }
```

La table `loan` conserve le membre et l'exemplaire historiques via des clés étrangères obligatoires.
`active_copy_id` référence le même exemplaire pendant le prêt ; le retour le passe à `NULL` sans modifier `copy_id`.
Son index unique empêche deux prêts actifs du même exemplaire, tout en permettant plusieurs prêts retournés.
L'état du prêt est déduit de `returned_on` ; aucune colonne de statut supplémentaire n'est stockée.

### Règles et transaction

- L'adhésion doit être active au jour d'emprunt et l'exemplaire en bon état.
- Le nombre de prêts non retournés doit rester inférieur au quota de la formule ; un prêt en retard compte encore.
- Un exemplaire déjà prêté ne peut pas être emprunté une seconde fois.
- L'échéance est le jour d'emprunt plus la durée de la formule, plafonnée à la fin d'adhésion incluse ; elle est stockée sur le prêt.
- Le retour est autorisé une seule fois, au plus tôt le jour d'emprunt ; il reste possible après expiration de l'adhésion ou de l'échéance.
- Le retour préserve les dates et relations historiques et libère la place dans le quota.
- Les dates sont des jours calendaires locaux ; les appelants fournissent le jour du Maroc, sans dépendance implicite à l'horloge.
- Un membre ou exemplaire référencé par l'historique ne peut pas être supprimé.

`BorrowCopy` ouvre une transaction et verrouille le membre puis l'exemplaire ; les prêts actifs sont lus avec verrou pour éviter un instantané périmé dans une transaction existante.
`ReturnCopy` verrouille et recharge le prêt avant de le clôturer ; les objets déjà chargés ne masquent donc pas un retour concurrent.
Les erreurs métier sont des `InvalidLoan` ; les erreurs techniques de verrouillage restent des exceptions Doctrine, sans interception globale.

`tests/Unit/LoanTest.php` couvre les dates, l'adhésion, les états physiques, l'échéance et les retours en succès et en échec.
`tests/Integration/LoansTest.php` couvre la persistance, les quotas, l'occupation, l'index unique, les références historiques et deux connexions MySQL indépendantes.
Dans les tests de concurrence, la seconde connexion atteint un délai de verrouillage court, puis une nouvelle tentative après le commit vérifie le refus métier ; les données de ces scénarios sont nettoyées par identifiant.

Les prolongations, pénalités, imports et incidents sont décrits dans les compléments de livraison en fin de document.

## Jeu de démonstration

`app:demo` charge une base applicative vide en une transaction : deux sites, trois formules, 30 adhérents fictifs, 300 œuvres, 310 éditions, 620 exemplaires, 60 contributeurs, 444 contributions et 20 prêts.
Les dix œuvres à plusieurs éditions illustrent la distinction œuvre/édition/exemplaire ; les deux sites partagent le catalogue et les adhérents.
La date de référence pilote les périodes d'adhésion et les scénarios de prêt : dix retours, six prêts non échus et quatre retards.
`tests/Integration/DemoTest.php` vérifie les volumes, relations, états et quotas ainsi que le refus d'une base occupée et d'une date invalide.
Les commandes et la composition du jeu sont détaillées dans le README ; aucune modification de schéma n'est nécessaire pour ce chargement.

## Back-office

Les huit types de référence disposent de formulaires CRUD. Les modifications passent par un candidat validé puis revise ; les clés étrangères protègent les objets référencés. Les prêts se créent et se clôturent uniquement via les cas d'usage transactionnels. Aucun changement de schéma supplémentaire n'est nécessaire.

## Réservations

```mermaid
erDiagram
    LIBRARY_MEMBER ||--o{ RESERVATION : requests
    EDITION ||--o{ RESERVATION : history
    LIBRARY ||--o{ RESERVATION : pickup
    COPY |o--o| RESERVATION : held
    RESERVATION {
        int id PK
        int member_id FK
        int edition_id FK
        int active_edition_id FK "nullable"
        int pickup_id FK
        int copy_id FK "nullable, historique"
        int held_copy_id FK,UK "nullable"
        date created_on
        string state
        date hold_until "nullable"
    }
```

Le couple membre/édition active est unique. La référence active devient nulle à la fermeture, tandis que membre, édition, site de retrait et copie attribuée restent dans l'historique.
`ReservationState` contient waiting, transit, ready, collected, cancelled et expired ; les actions métiers contrôlent leurs transitions.
La création exige une adhésion active. L'allocation choisit une copie en bon état, sans prêt ouvert ni autre retenue active, pour la première demande encore éligible.
Une demande ready peut être retirée jusqu'à hold_until inclus ; ensuite l'actualisation expire la demande et réattribue la copie.
Une demande transit attend la réception du personnel ; la réception déplace la copie vers pickup et fixe hold_until au jour de réception plus deux jours.
L'emprunt d'une copie retenue exige le bénéficiaire, la copie exacte, un état ready et une date dans le délai ; les règles de prêt et de quota continuent de s'appliquer.
Les services transactionnels verrouillent l'édition avant allocation et recharge des demandes. Les lectures de disponibilité sont verrouillées pour ne pas dépendre d'un instantané périmé.
Les tests unitaires couvrent les transitions refusées et autorisées ; les tests MySQL couvrent le retour FIFO, les délais, les doublons, l'annulation, l'inéligibilité et les deux sites. Le parcours navigateur couvre création, réception et annulation.
Le transfert est représenté par la demande et le site courant de la copie ; il n'existe pas encore de journal général des mouvements hors réservation.

## Compléments de livraison

Loan stocke renewals (une prolongation maximale) et replacement_cents. La pénalité de retard est calculée en centimes jusqu'au retour, à 100 centimes par jour après échéance, plafonnée à 5000 ; perte et dégradation ajoutent respectivement 20000 et 5000 centimes. Le cas d'usage verrouille l'édition et refuse une prolongation en présence de toute réservation ouverte.
Account relie éventuellement un adhérent à un identifiant unique, un mot de passe haché et un rôle enum. Le rôle adhérent impose un lien métier ; bibliothécaire et administrateur ne l'exigent pas. Les permissions de routes et les contrôles de propriété protègent les opérations membres.
Edition porte une cover_url facultative, limitée aux couvertures HTTPS Open Library. L'import crée les relations auteur/contribution sans remplacer un ISBN déjà présent.

```mermaid
erDiagram
    LIBRARY_MEMBER |o--o| ACCOUNT : login
    ACCOUNT {
        int id PK
        string login UK
        string password "haché"
        string role
        int member_id FK,UK "nullable"
    }
```

Les éditions disposent d'une cover_url facultative. Les prêts stockent renewals et replacement_cents ; la pénalité de retard dépend de l'échéance et du jour de retour, sans table de paiement.
Les modifications de copies déjà prêtées ou retenues sont refusées dans le CRUD : leur état se traite par les opérations de circulation, sous transaction.
