# Vérifications de livraison

Vérifications effectuées le 2 décembre 2026, avec PHP 8.2, Symfony 7.4 et MySQL 8.4.

| Contrôle | Résultat |
| --- | --- |
| Suite complète PHPUnit | 257 tests, 610 assertions, succès. |
| Contrôle des méthodes | Méthodes applicatives, migrations et tests sous quinze lignes ; actions de contrôleur courtes. |
| Composer | Manifest valide, exigences de plateforme satisfaites, aucun avis de vulnérabilité connu lors du contrôle. |
| Configuration et vues | Conteneur de services, YAML et treize fichiers Twig valides. |
| Modèle | Schéma MySQL synchronisé ; migrations et retours arrière contrôlés pendant les incréments. |
| Permissions | Connexion réelle, refus du mauvais mot de passe, isolement membre/personnel, refus des opérations administrateur au bibliothécaire, contrôle de propriété des prêts et réservations. |
| Concurrence | Deux connexions indépendantes : blocage d'une demande concurrente puis refus métier après commit de la première. |
| API simulée | ISBN unitaire/lot, champs absents, conservation des fiches, indisponibilité et JSON invalide. |
| API réelle | Import Open Library réussi depuis l'interface en mode production. |
| Redémarrage | Catalogue préservé, avec 301 œuvres après ajout d'un import réel au jeu initial de 300. |
| Installation propre | Archive Git de la révision 97da9a7 extraite sans vendor ni configurations locales ; start.ps1 exécuté avec nouveaux secrets et nouveau projet/volumes Docker, deux services sains. |
| Note PDF | Source LaTeX versionnée, compilation XeLaTeX, une page vérifiée et rendu PNG inspecté visuellement. |
| Traces IA | Archive locale avec messages visibles, règles, décisions, Git et tests ; secrets locaux et blocs d'instructions internes absents lors du contrôle. |

Les essais ont été faits sur le poste existant, dans des conteneurs isolés ; aucun second ordinateur physique n'a été utilisé.
Les conteneurs d'essai supplémentaires ont été arrêtés sans effacer leurs volumes. La démonstration principale reste disponible sur le port indiqué dans .env.docker.local.
Les logs détaillés restent dans var, ignoré par Git ; les configurations privées et le mot de passe affiché par le script ne sont pas publiés.

L'email de rendu est préparé dans SUBMISSION.md et n'a pas été envoyé automatiquement.
