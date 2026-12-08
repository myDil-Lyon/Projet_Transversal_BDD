# Répartition du travail

| Binôme | Rôle | Périmètre |
|---|---|---|
| **Christian** | Front | Tout ce que l'utilisateur voit : gabarit des pages, vues, feuille de style, JavaScript ; supports de soutenance |
| **Ernest** | Back | Tout ce qui tourne côté serveur : conception de la base, base MySQL, application PHP (noyau MVC, modèles, contrôleurs), Docker, sauvegarde, tests |

## Détail par partie

| Partie | Contenu | Responsable | Pull request |
|---|---|---|---|
| Environnement | Docker Compose : MySQL 8.4, PHP 8.4/Apache, phpMyAdmin | Ernest | [#9](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/9) |
| Conception Merise | Règles de gestion RG1 à RG20, MCD, MLD, dictionnaire de données | Ernest | [#10](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/10) |
| Conception UML | Cas d'utilisation, classes, états, diagrammes de séquence | Ernest | [#11](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/11) |
| Base de données | Tables, fonctions, procédures, triggers, curseurs, vues, rôles, jeu de données | Ernest | [#12](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/12) |
| Sauvegarde | Script `scripts/backup.sh` (mysqldump, cron, rotation 7 jours) | Ernest | [#13](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/13) |
| Tests | Scénarios fonctionnels et tests de privilèges | Ernest | [#14](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/14) |
| PHP côté serveur | Noyau MVC (routeur, PDO, rendu), modèle et contrôleur du catalogue | Ernest | [#15](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/15) |
| Interface | Gabarit, pages accueil, catégorie et 404, CSS, JavaScript | Christian | [#16](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/16) |
| Documents techniques | Logique de conception de la base, dictionnaire des fonctions | Ernest | [#17](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/17) |
| Soutenance | Présentation et fiche de révision | Christian | [#18](https://github.com/myDil-Lyon/Projet_Transversal_BDD/pull/18) |

## Suite du projet

Les pages encore à réaliser (inscription et connexion, panier, commande, paiement, espace client, espace administrateur) se répartissent de la même façon :

- **Christian** : les pages et formulaires (vues HTML, CSS, JavaScript, ergonomie, affichage des messages d'erreur).
- **Ernest** : les routes, les contrôleurs et les modèles PHP qui appellent les procédures stockées, ainsi que toute évolution de la base.
