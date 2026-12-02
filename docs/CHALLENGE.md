# Suivi de l'énoncé EMC

Source relue le 2 décembre 2026 : `README.md`, `md/00-demarche.md` et `md/sujet-4-mediatheque.md` dans l'archive `enonce-pfe-challenge.zip` fournie par le candidat.
Cette liste suit les livrables ; elle ne constitue pas une auto-attribution de points.

## Cadre et méthode

- [x] Sujet unique : gestion d'un réseau de médiathèques.
- [x] Symfony 7.4 et PHP 8.2+.
- [x] MySQL 8, Doctrine ORM et migrations pour le catalogue, les adhérents, les formules et les prêts.
- [x] Dépôt public sur le compte choisi : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).
- [x] Historique conservé sur `main`, du squelette aux tâches suivantes, sans squash ni réécriture.
- [x] README : état réel, démarrage, fonctionnalités restantes.
- [x] `.env.example` sans identifiants secrets ; valeurs locales ignorées par Git.
- [x] Tests automatisés du catalogue, des adhésions et des prêts en succès et en échec, dont intégration MySQL et concurrence.
- [x] Jeu de démonstration : 300 œuvres, 310 éditions, 620 exemplaires, 30 adhérents, prêts en cours et passés ; commande atomique testée et chargée en développement.
- [ ] `docs/MODELE.md` : compléter le modèle avec les pénalités et prolongations.
- [ ] `docs/DECISIONS.md` : répondre à la question Open Library encore ouverte, puis suivre les décisions suivantes.

## Niveaux cumulatifs

| Niveau | Déjà vérifié | Reste à faire avant de le considérer atteint |
| --- | --- | --- |
| 1 — Modéliser | Modèle, migrations, données de démonstration et back-office CRUD des objets principaux ; parcours emprunt/retour testé. | Livrables en place et vérifiés localement. |
| 2 — Règles | Validation du catalogue ; adhésion active, limites et durées de prêt, retours, disponibilité, emprunts concurrents ; file FIFO, allocation au retour, expiration, annulation et retrait intersites. | Prolongations conditionnelles, pénalités, gestion des pertes et dégradations, tests de chaque règle. |
| 3 — Produit | Back-office local et parcours emprunt/retour. | Comptes adhérent/bibliothécaire/administrateur, catalogue avec recherche, espace adhérent, statistiques demandées. |
| 4 — Open Library | ISBN-10/13 validés et normalisés localement. | Import ISBN avec titre, auteurs, éditeur et couverture, à l'unité et par lot ; gestion des données incomplètes ou divergentes. |
| 5 — Livrer | Service MySQL local via Compose. | Application complète démarrable par une commande, migrations et démo, INSTALL.md, vérification sur machine propre. |

**Niveau 1 implémenté et vérifié localement.** Les niveaux suivants restent incomplets ; le service MySQL seul ne constitue pas le niveau 5.

## Rendu avant le 2 décembre 2026 à 22h00, heure du Maroc

- [ ] Dernier travail vérifié poussé sur `main` avant l'échéance.
- [ ] Note conceptuelle PDF d'une page : sujet, compréhension/découpage, architecture, ordre de développement, usage de l'IA, suite avec une semaine de plus.
- [ ] Email à `pfe@educationmedia.ma` avec lien du dépôt, sujet et PDF ; envoi à effectuer explicitement par le candidat ou sur sa demande.
- [ ] Bonus facultatif : ZIP des traces IA, avec LISEZMOI.md, outils utilisés et trois enseignements ; retirer secrets et données personnelles avant partage.

Le bilan sera actualisé après chaque tâche vérifiée et poussée.
