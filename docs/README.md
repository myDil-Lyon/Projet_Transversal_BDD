# Documentation de conception

Répartition du travail entre Christian (front) et Ernest (back) : [REPARTITION.md](REPARTITION.md).

| Document | Contenu |
|---|---|
| [01_MCD.md](01_MCD.md) | Règles de gestion (RG1 à RG22), MCD Merise, justification des cardinalités |
| [02_MLD.md](02_MLD.md) | Passage MCD → MLD, schéma relationnel, clés étrangères et ON DELETE, normalisation |
| [03_dictionnaire_donnees.md](03_dictionnaire_donnees.md) | Toutes les colonnes, vues, fonctions, procédures, triggers et rôles |
| [04_UML.md](04_UML.md) | Diagramme de cas d'utilisation complet (33 cas), diagramme de classes, diagramme d'états d'une commande |
| [05_diagrammes_sequence.md](05_diagrammes_sequence.md) | Inscription et connexion, commande, paiement, annulation, ajout de produit, export et sauvegarde, expédition et livraison |
| [Logique_conception_BDD.docx](Logique_conception_BDD.docx) | La logique de conception expliquée pas à pas, avec MCD, MLD, UML et diagrammes de séquence |
| [Dictionnaire_fonctions.docx](Dictionnaire_fonctions.docx) | Fiche de chaque fonction, procédure, procédure à curseur et trigger : paramètres, retour, erreurs, droits, règles |

## Soutenance

| Fichier | Contenu |
|---|---|
| [soutenance/Soutenance_Projet_BDD.pptx](soutenance/Soutenance_Projet_BDD.pptx) | Présentation de 15 diapositives pour le jury, avec notes de l'orateur sur chaque diapositive |
| [soutenance/Fiche_revision_oral.docx](soutenance/Fiche_revision_oral.docx) | Fiche de révision de 2 pages : démarche, choix de conception, sécurité, questions du jury |

## Voir les diagrammes

Les diagrammes sont écrits en **Mermaid**, directement dans les fichiers Markdown :

- **GitHub** les affiche automatiquement.
- **VS Code** : installer l'extension *Markdown Preview Mermaid Support*, puis ouvrir l'aperçu avec `Ctrl+Shift+V`.
- **En ligne** : copier un bloc dans https://mermaid.live, puis l'exporter en PNG ou SVG.

## Générer les images PNG (pour le rapport Word ou PDF)

```bash
npm install -g @mermaid-js/mermaid-cli
cd docs && mkdir -p img
for f in 01_MCD 02_MLD 04_UML 05_diagrammes_sequence; do
  mmdc -i $f.md -o img/$f.md -e png -s 2 -b white
done
```

Les images sont créées dans `docs/img/` : `01_MCD-1.png`, `04_UML-1.png`, etc.
