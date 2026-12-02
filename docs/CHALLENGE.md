# Suivi de l'énoncé EMC

Source relue le 2 décembre 2026 : `README.md`, `md/00-demarche.md` et `md/sujet-4-mediatheque.md` dans l'archive `enonce-pfe-challenge.zip` fournie par le candidat.
Cette liste suit les livrables ; elle ne constitue pas une auto-attribution de points.

## Cadre et méthode

- [x] Sujet unique : gestion d'un réseau de médiathèques.
- [x] Symfony 7.4 et PHP 8.2+.
- [x] MySQL 8, Doctrine ORM et migrations pour le catalogue, les adhérents et les formules.
- [x] Dépôt public sur le compte choisi : [UssamaRei/emc-mediatheque](https://github.com/UssamaRei/emc-mediatheque).
- [x] Historique conservé sur `main`, du squelette aux tâches suivantes, sans squash ni réécriture.
- [x] README : état réel, démarrage, fonctionnalités restantes.
- [x] `.env.example` sans identifiants secrets ; valeurs locales ignorées par Git.
- [x] Tests automatisés du catalogue et des adhésions en succès et en échec, dont intégration MySQL.
- [ ] `docs/MODELE.md` : compléter le modèle avec les prêts, réservations, pénalités et transferts.
- [ ] `docs/DECISIONS.md` : répondre aux trois questions encore ouvertes, puis suivre les décisions suivantes.

## Niveaux cumulatifs

| Niveau | Déjà vérifié | Reste à faire avant de le considérer atteint |
| --- | --- | --- |
| 1 — Modéliser | Entités et diagrammes du catalogue et des adhésions, migrations MySQL, intégrité et tests. | Prêts ; quelques centaines de documents de démonstration, adhérents et prêts en cours et passés ; back-office des objets principaux. |
| 2 — Règles | Validation et contraintes du catalogue ; validité des adhésions et paramètres des formules. | Application des limites et durées lors d'un prêt, file de réservation, prolongations conditionnelles, pénalités, perte et dégradation, tests de chaque règle. |
| 3 — Produit | Aucun écran applicatif. | Comptes adhérent/bibliothécaire/administrateur, catalogue avec recherche, espace adhérent, statistiques demandées. |
| 4 — Open Library | ISBN-10/13 validés et normalisés localement. | Import ISBN avec titre, auteurs, éditeur et couverture, à l'unité et par lot ; gestion des données incomplètes ou divergentes. |
| 5 — Livrer | Service MySQL local via Compose. | Application complète démarrable par une commande, migrations et démo, INSTALL.md, vérification sur machine propre. |

**Aucun niveau complet n'est encore atteint.** Le service MySQL seul ne constitue pas le niveau 5.

## Rendu avant le 2 décembre 2026 à 22h00, heure du Maroc

- [ ] Dernier travail vérifié poussé sur `main` avant l'échéance.
- [ ] Note conceptuelle PDF d'une page : sujet, compréhension/découpage, architecture, ordre de développement, usage de l'IA, suite avec une semaine de plus.
- [ ] Email à `pfe@educationmedia.ma` avec lien du dépôt, sujet et PDF ; envoi à effectuer explicitement par le candidat ou sur sa demande.
- [ ] Bonus facultatif : ZIP des traces IA, avec LISEZMOI.md, outils utilisés et trois enseignements ; retirer secrets et données personnelles avant partage.

Le bilan sera actualisé après chaque tâche vérifiée et poussée.
