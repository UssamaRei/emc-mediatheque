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
| Réservation d'un document présent seulement sur l'autre site ? | À trancher dans la tâche réservations et transferts. |
| Durée de mise de côté après retour ? | À trancher dans la tâche réservations. |
| Données Open Library incomplètes ou divergentes ? | À trancher dans la tâche import ISBN ; l'absence d'ISBN, d'éditeur ou d'année est déjà prévue dans le catalogue. |

Cette étape est documentaire : les règles du catalogue ne sont pas encore implémentées ni testées.

## 2026-12-02 — Publication GitHub

- Dépôt public `UssamaRei/emc-mediatheque` : respecter le rendu demandé sur le compte choisi par le candidat.
- Deux commits locaux initiaux poussés tels quels : conserver l'historique réel sans réécriture ni ajout de commits artificiels.
- Chaque tâche vérifiée sera commitée puis poussée avant la pause : garder le dépôt public à jour pendant le développement.
