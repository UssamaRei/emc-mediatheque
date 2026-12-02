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

Les réponses aux questions métier de l'énoncé seront ajoutées avec la conception du modèle ; aucun choix métier n'est encore implémenté.
