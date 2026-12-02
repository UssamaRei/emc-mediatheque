# Suivi de l'énoncé EMC

Source : README, démarche et sujet 4 de l'archive fournie, relus pendant le développement. Ce bilan décrit les livrables vérifiés ; les points restent attribués par le jury.

## Cadre et méthode

- [x] Sujet unique : réseau de médiathèques.
- [x] Symfony 7.4, PHP 8.2+, MySQL 8, Doctrine ORM et migrations.
- [x] Dépôt public sur le compte choisi : https://github.com/UssamaRei/emc-mediatheque.
- [x] Historique réel conservé sur main, du squelette aux incréments, sans squash ni réécriture.
- [x] README : état réel, démarrage, fonctionnalités et limites.
- [x] MODELE.md : relations, diagrammes et invariants.
- [x] DECISIONS.md : journal daté et réponses aux cinq questions de conception.
- [x] Tests métier succès/échec, intégration MySQL, accès concurrents et parcours navigateur.
- [x] .env.example sans secret ; configurations et mots de passe locaux exclus de Git.

## Niveaux cumulatifs

| Niveau | Livrables implémentés et vérifiés |
| --- | --- |
| 1 — Modéliser | Catalogue, adhérents, formules, prêts, réservations et comptes ; migrations, diagrammes, 300 œuvres et 620 exemplaires de démonstration, prêts en cours et passés ; back-office des objets principaux. |
| 2 — Règles | Quotas/durées, adhésion, retours, disponibilité, file FIFO, trois jours de retrait, transferts vers le site de retrait, annulation/expiration, prolongation conditionnelle, frais de retard, perte/dégradation et tests. |
| 3 — Produit | Comptes adhérent/bibliothécaire/administrateur, permissions et propriété, catalogue public avec recherche, espace adhérent et historique, rotation, documents les plus empruntés et jamais empruntés. |
| 4 — Open Library | Import ISBN unitaire ou lot de vingt, titre/auteurs/éditeur/année/couverture, conservation des corrections locales, gestion des valeurs absentes, tests simulés et appel réel vérifié. |
| 5 — Livrer | PHP/Apache/MySQL via Docker, secrets générés au premier lancement, migrations et démo automatiques, INSTALL.md, démarrage dans des conteneurs et volumes neufs, redémarrage sans perte. |

## Rendu

- [x] Dépôt public poussé par incréments et historique conservé.
- [x] Note conceptuelle d'une page : output/pdf/note-conceptuelle.pdf, compilée avec XeLaTeX depuis docs/note-conceptuelle.tex, rendue et vérifiée visuellement.
- [x] Bonus préparé : output/ai/traces-ia.zip avec messages visibles expurgés, règles, décisions, historique Git et tests ; archive gardée locale.
- [x] Brouillon d'email dans SUBMISSION.md avec sujet et pièces jointes.
- [ ] Email à pfe@educationmedia.ma : envoi explicite par le candidat, non effectué automatiquement.

L'échéance indiquée par l'archive est le 2 décembre 2026 à 22h00, heure du Maroc. Les dates et commits réels restent consultables dans Git ; aucune réécriture n'est pratiquée.
Les derniers correctifs et documents ont été commités après cette échéance ; ils ne doivent pas être présentés comme livrés avant la date limite. L'énoncé retient le dernier commit poussé avant l'échéance.

## Limites assumées

- Pas de paiement ni de notification email réels.
- Actualisation des délais de réservation aux opérations et sur bouton ; pas de tâche planifiée.
- Transferts suivis dans les réservations, sans journal général de tous les mouvements de catalogue.
- Import sans fusion automatique sur titre seul ; métadonnées externes à relire.
- Vérification de livraison dans des conteneurs isolés avec volumes neufs, sur le poste existant ; pas de test sur un second ordinateur physique.
- Mise en production publique et exploitation (TLS, sauvegardes, supervision, politique de mots de passe) hors du périmètre de la démonstration locale.
