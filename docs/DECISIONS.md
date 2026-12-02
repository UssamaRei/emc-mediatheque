# Décisions

## 2026-12-02 — Socle du projet

- Sujet 4 : le réseau de médiathèques offre un périmètre clair pour avancer par règles métier testées.
- Symfony 7.4 et PHP 8.2 minimum : respecter la stack imposée sans dépendre d'une version plus récente de PHP.
- Installation Symfony minimale : ajouter chaque dépendance uniquement quand une tâche en a besoin.
- Dépôt Git dédié : conserver un historique du challenge indépendant des autres projets du dossier parent.
- PHP 8.2 via son chemin explicite : exécuter le socle sans modifier le PHP 8.0 sélectionné dans le PATH de la machine.
- Secret dans `.env.dev.local` : conserver les valeurs locales hors du dépôt.
- Aucune interface personnalisée : aucun client externe n'est nécessaire à ce stade.
- Une tâche à la fois : arrêter après le socle vérifié, conformément au workflow demandé.

## 2026-12-02 — Conception du catalogue

- Œuvre, édition et exemplaire séparés : deux éditions d'un même roman partagent une œuvre, tandis que chaque objet physique garde sa propre identité.
- ISBN sur l'édition, facultatif et unique lorsqu'il est renseigné : identifier une publication sans exclure les DVD ni les fiches incomplètes.
- ISBN-13 comme forme de stockage : normaliser les ISBN-10 valides avant stockage pour éviter deux fiches du même ISBN sous des formats différents.
- Contributions par édition avec un rôle : représenter plusieurs auteurs et les traducteurs, illustrateurs ou réalisateurs propres à chaque publication.
- Unicité édition–contributeur–rôle : permettre plusieurs rôles à une personne sans crédit en double.
- Noms de contributeurs non uniques : ne pas confondre deux personnes homonymes.
- Un seul site courant par exemplaire : représenter sa localisation sans concevoir prématurément le parcours de transfert.
- État physique séparé de la disponibilité : éviter qu'un booléen contredise plus tard les prêts et réservations.
- Enums PHP stockées comme chaînes : limiter les valeurs sans créer une table de référence par liste fixe.
- Clés étrangères sans suppression en cascade : empêcher la suppression involontaire d'exemplaires dépendants.
- Année et éditeur facultatifs : accepter les métadonnées manquantes sans inventer des valeurs.
- Modèle décrit dans `docs/MODELE.md` avant le code : stabiliser les relations avant les entités, tests et migrations.

### Questions de l'énoncé

| Question | Réponse à ce stade |
| --- | --- |
| Deux éditions d'un même roman sont-elles la même œuvre ? | Oui : une œuvre, deux éditions, puis les exemplaires de chaque édition. |
| Comment représenter les auteurs multiples, traducteurs et illustrateurs ? | Une contribution par personne, édition et rôle ; plusieurs contributions par édition sont autorisées. |
| Réservation d'un document présent seulement sur l'autre site ? | Oui, avec choix du site de retrait ; le personnel confirme le transfert à réception avant le retrait. |
| Durée de mise de côté après retour ? | Trois jours calendaires, jour de disponibilité sur le site de retrait inclus ; en transfert, ce délai commence à réception. |
| Données Open Library incomplètes ou divergentes ? | Préserver les fiches locales, exiger un titre pour créer, laisser les champs absents vides et signaler une vérification humaine. |

Cette étape est documentaire : les règles du catalogue ne sont pas encore implémentées ni testées.

## 2026-12-02 — Publication GitHub

- Dépôt public `UssamaRei/emc-mediatheque` : respecter le rendu demandé sur le compte choisi par le candidat.
- Deux commits locaux initiaux poussés tels quels : conserver l'historique réel sans réécriture ni ajout de commits artificiels.
- Chaque tâche vérifiée sera commitée puis poussée avant la pause : garder le dépôt public à jour pendant le développement.

## 2026-12-02 — Implémentation du catalogue

- Entités Doctrine avec relations unidirectionnelles : représenter les liens nécessaires sans collections inverses ni synchronisation supplémentaire.
- Validation dans les constructeurs avec `InvalidCatalogue` : empêcher la création d'un objet métier invalide, même sans formulaire.
- `Isbn` est une valeur readonly : centraliser le format, la clé de contrôle et la conversion ISBN-10 vers ISBN-13 sans classe utilitaire.
- [Algorithmes ISBN](https://www.isbn-international.org/sites/default/files/ISBN%20Manual%202012%20-corr.pdf) : vérifier le format et la clé de contrôle, sans prétendre vérifier l'attribution officielle à un éditeur.
- Espaces Unicode retirés aux extrémités et longueurs en points de code : accepter les noms français/arabes tout en respectant les limites MySQL, y compris pour les emojis composés.
- Colonne `physical_condition` : éviter le mot réservé SQL `condition` et distinguer l'état physique de la disponibilité future.
- Unicité garantie par MySQL : rester correct sous accès concurrents, même sans vérification préalable dans un formulaire.
- Base `_test` distincte et transactions annulées après chaque test : tester les contraintes réelles sans modifier la base de développement.
- Migration non transactionnelle : MySQL valide implicitement les instructions DDL ; ne pas simuler une atomicité inexistante.
- Service Compose limité à MySQL 8.4 : rendre la base reproductible sans revendiquer un environnement applicatif complet de niveau 5.
- Tests PHPUnit 11 : conserver la compatibilité PHP 8.2 sans installer les dépendances de tests navigateur inutiles à cette tâche.
- Suivi `docs/CHALLENGE.md` relu à chaque étape : vérifier les livrables de l'archive, dont l'historique et les pushes sur `main`.

## 2026-12-02 — Adhérents et formules d'abonnement

- `SubscriptionPlan` en base plutôt qu'en enum : permettre de définir des formules avec leurs propres quota et durée.
- Quota et durée entre 1 et 32767 : exiger des paramètres positifs compatibles avec les colonnes `SMALLINT` signées.
- Numéro d'adhérent unique dans le réseau, nom non unique : distinguer les membres sans exclure les homonymes.
- Table `library_member` : conserver un nom SQL explicite pour l'entité `Member` sans dépendre de la citation du mot `member`.
- Une formule obligatoire par adhérent : préparer le choix des règles de prêt sans ajouter d'historique d'abonnement prématuré.
- Adhésion commune aux deux sites : ne pas rattacher un adhérent à une seule médiathèque.
- Début et fin inclusifs en jours calendaires : rendre la validité prévisible pendant toute la dernière journée.
- Dates immuables et jour de contrôle explicite : éviter une dépendance à l'horloge ou une modification des objets de l'appelant.
- Années limitées à 1000–9999 : respecter la [plage documentée des dates MySQL](https://dev.mysql.com/doc/refman/8.4/en/datetime.html).
- `InvalidMembership` pour les invariants des deux entités : signaler les erreurs métier sans exception générique ni interception globale.
- Clé étrangère sans cascade de suppression : protéger une formule utilisée et conserver les formules quand un adhérent est supprimé.
- Paramètres de prêt stockés seulement à ce stade : l'emprunt, sa durée et le contrôle des prêts simultanés seront traités dans la tâche prêts.

## 2026-12-02 — Prêts et retours

- `Loan` conserve l'échéance calculée : préserver l'historique sans recalculer sa durée à chaque lecture de la formule.
- Échéance plafonnée à la fin d'adhésion : ne pas accorder un prêt dont l'échéance dépasserait la validité connue du membre.
- Quota basé sur tous les prêts non retournés : un retard ne libère pas une place d'emprunt.
- Prêt réservé aux exemplaires en bon état : refuser un document perdu ou endommagé avant son attribution.
- Retour possible après expiration, mais jamais deux fois ni avant l'emprunt : clôturer les prêts tardifs tout en gardant une chronologie cohérente.
- Référence active nullable et unique, distincte de la référence historique : garantir une seule attribution active en base sans supprimer les prêts retournés.
- Verrous membre puis exemplaire et lectures actives verrouillées : sérialiser les demandes sans dépendre d'un instantané de transaction périmé.
- Recharge verrouillée lors du retour : vérifier l'état persistant même si Doctrine possède déjà l'objet en mémoire.
- Un service readonly par cas d'usage : isoler les transactions dans `BorrowCopy` et `ReturnCopy` sans classe Manager ni interface personnalisée.
- Tests concurrents avec deux connexions et commits réels : vérifier le blocage puis le refus après commit, avec nettoyage ciblé des seules données de test.
- Réservations et pénalités différées : compléter leurs règles dans les prochaines tâches sans les déclarer atteintes dans le bilan.

## 2026-12-02 — Données de démonstration

- Commande `app:demo` et cas d'usage `LoadDemo` : fournir l'équivalent des fixtures demandé par l'énoncé sans installer une dépendance de génération supplémentaire.
- Chargement réservé à une base applicative vide, sans purge : préserver les enregistrements existants et refuser les doublons à la relance.
- Transaction unique pour le jeu complet : ne pas laisser de catalogue partiel en cas d'échec du chargement.
- Date de référence paramétrable, jour courant du Maroc par défaut : rendre les scénarios reproductibles tout en gardant des prêts actuels lors d'une installation ultérieure.
- Référence limitée aux années 1001–9998 : garder les périodes à un an de part et d'autre dans les limites de dates MySQL.
- 300 œuvres, 310 éditions et 620 exemplaires sur deux sites : couvrir l'échelle demandée et illustrer plusieurs éditions d'une même œuvre.
- Personnes et publications synthétiques, ISBN absents : fournir des données partageables sans données personnelles ni fausse attribution d'un ISBN réel.
- Membres actifs, expirés et futurs ; prêts retournés, actuels et en retard : préparer les parcours du back-office avec des situations vérifiables.
- Création par les entités et contrôle des quotas dans les tests du jeu : garder des scénarios métier cohérents sans désactiver les contraintes de la base.

## 2026-12-02 — Back-office

- Twig et CSS local : fournir les écrans sans chaîne de compilation front supplémentaire.
- Registre fermé et champs issus des constructeurs : partager les formulaires sans accepter une classe arbitraire depuis une requête.
- Candidat validé puis méthode revise : vérifier les invariants avant modification, en conservant l'identifiant de l'objet persistant.
- Un service par opération : RecordScreen, SaveRecord et DeleteRecord gardent les actions de contrôleur courtes.
- Prêts hors du CRUD : préserver les transactions de BorrowCopy/ReturnCopy et l'historique.
- POST et CSRF pour chaque mutation : protéger les formulaires contre les requêtes intersites.
- Erreurs métier et contraintes connues en 422 : expliquer les refus sans masquer les autres exceptions techniques.
- Pagination à trente lignes : rendre le catalogue de démonstration navigable.
- Comptes et rôles au niveau 3 : vérifier ce back-office sur le serveur local avant l'authentification.

## 2026-12-02 — Réservations et retrait intersites

- File par édition : conserver le choix de traduction ou de format fait par le lecteur.
- Ordre par identifiant de création : départager les demandes du même jour sans permettre une priorité par date fournie.
- Une demande ouverte par membre et édition : empêcher les doublons sans supprimer les demandes terminées.
- Attribution par ordre FIFO, avec préférence locale à chaque tour : respecter la priorité en limitant les transferts inutiles.
- Retrait pendant trois jours calendaires, premier jour inclus : rendre le dernier jour de retrait explicite.
- État transit avant réception : ne pas annoncer une disponibilité sur un site où la copie n'est pas encore arrivée.
- Réception confirmée par le personnel : déplacer le site courant de l'exemplaire et commencer le délai de retrait.
- Référence de copie retenue nullable et unique : empêcher une double attribution tout en conservant la copie historique.
- Référence d'édition active nullable avec unicité membre/édition : permettre une nouvelle demande après annulation, expiration ou retrait.
- Annulation des demandes devenues inéligibles : ne pas bloquer la file sur une adhésion expirée.
- Verrou d'édition avant les copies et les prêts : sérialiser allocation, retour et emprunt sur la même édition.
- Libération puis flush avant réattribution : éviter une collision transitoire de la contrainte unique sur la copie retenue.
- Actualisation à chaque opération ou sur bouton : traiter les délais sans introduire de tâche planifiée non demandée.

## 2026-12-02 — Prolongations et incidents

- Une prolongation avant retard, sans demande ouverte sur l'édition : respecter les lecteurs en attente et limiter les renouvellements en chaîne.
- Nouvelle échéance plafonnée à l'expiration d'adhésion : ne pas dépasser la validité connue du membre.
- Retard à 1 MAD par jour après échéance, plafonné à 50 MAD : choisir une règle explicite et testable, sans calcul en flottants.
- Arrêt des pénalités au retour : conserver le montant de retard historique au lieu de continuer à facturer un prêt clôturé.
- Perte à 200 MAD et dégradation à 50 MAD, en plus du retard : poser des montants de démonstration documentés, sans paiement réel.
- Incident clôturant le prêt et marquant l'exemplaire : libérer le quota sans remettre un document perdu ou abîmé en circulation.

## 2026-12-02 — Comptes et produit

- Comptes distincts des adhérents : conserver les données métier sans imposer un accès web à chaque membre.
- Rôles adhérent, bibliothécaire et administrateur : limiter l'espace membre à ses propres objets, les opérations courantes au personnel et les suppressions/configurations à l'administrateur.
- Mot de passe haché et CSRF de connexion : ne jamais stocker un mot de passe en clair dans la base ou le dépôt.
- Comptes de démonstration créés via DEMO_PASSWORD local : préserver les identifiants existants sans publier un secret fixe.
- Catalogue public paginé et recherche par titre paramétrée : permettre la consultation sans exposer les données des emprunteurs.
- Rotation calculée sur tout l'historique : afficher une définition stable et explicite plutôt qu'un indicateur sans période.

## 2026-12-02 — Import et livraison

- Endpoint Books Open Library avec bibkeys groupés : importer jusqu'à vingt ISBN dans une requête, selon https://openlibrary.org/dev/docs/api/books.
- Fiches existantes conservées : ne pas écraser une correction locale avec des métadonnées externes divergentes.
- Titre indispensable, autres métadonnées facultatives : signaler une fiche inutilisable sans inventer de valeur ; les auteurs, éditeurs et années absents restent absents.
- Couvertures limitées à HTTPS sur covers.openlibrary.org : ne pas accepter un lien arbitraire issu de la réponse externe.
- Import sans fusion sur titre seul : laisser la réconciliation d'éditions au personnel pour éviter les faux rapprochements.
- Application PHP/Apache et MySQL livrés avec volumes persistants : rendre le démarrage reproductible sans dépendances PHP locales.
- Secrets générés au premier lancement et conservés hors Git : permettre la démonstration sans mot de passe public fixe.
- Note conceptuelle limitée à une page et contrôlée visuellement : respecter le livrable de synthèse.
- Traces IA expurgées et gardées locales : préparer le bonus sans publier la conversation dans le dépôt public.

## 2026-12-02 — Revue finale

- Renouvellement comparé en jours calendaires, indépendamment du décalage horaire : éviter une prolongation fictive du même jour.
- Copies prêtées ou retenues exclues des modifications génériques : empêcher de contourner les incidents et allocations par le catalogue.
- Cache de production vidé au démarrage du conteneur : éviter de conserver un conteneur de services périmé après une mise à jour de l'image.
- Contributeurs affichés sur la fiche publique : rendre visibles les auteurs et rôles importés.
- Tests de lien compte/adhérent et d'identité des réservations : vérifier aussi les invariants et les tentatives d'impersonation, au-delà des pages de connexion.

## 2026-12-02 — Note en LaTeX

- Source LaTeX versionnée et compilation XeLaTeX : rendre la note éditable et reproductible dans le format demandé par le candidat.
- Deux passes et contrôle d'une page : stabiliser les métadonnées de liens et respecter la contrainte de synthèse.
- Police Arial disponible localement, repli Latin Modern Sans : préserver la présentation tout en permettant la compilation sur un autre poste.
- Nom du candidat ajouté à sa demande dans la note et le brouillon d'email ; nom retiré des traces de conversation exportées pour limiter les données personnelles du bonus.
- Échéance et mises à jour tardives distinguées explicitement : ne pas présenter les derniers documents comme poussés avant la clôture.
