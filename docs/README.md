# Documentation de conception

Répartition du travail entre Christian (front) et Ernest (back) : [REPARTITION.md](REPARTITION.md).

| Document | Contenu |
|---|---|
| [01_MCD.md](01_MCD.md) | Règles de gestion (RG1 à RG27), MCD Merise, cardinalités |
| [02_MLD.md](02_MLD.md) | Passage au modèle relationnel, 8 tables métier (+ 4 techniques), clés étrangères, normalisation |
| [03_dictionnaire_donnees.md](03_dictionnaire_donnees.md) | Colonnes, vues, procédures, triggers et droits |
| [04_UML.md](04_UML.md) | Cas d'utilisation, classes, états d'une commande |
| [05_diagrammes_sequence.md](05_diagrammes_sequence.md) | Les principaux échanges entre le site et la base |
| [06_code_back.md](06_code_back.md) | Explication de chaque fichier côté serveur (Ernest) |
| [07_code_front.md](07_code_front.md) | Explication de chaque fichier côté interface (Christian) |
| [08_guide_site.md](08_guide_site.md) | Visite du site en images |
| [09_tests.md](09_tests.md) | Cas de test, résultats et captures |
| [10_deploiement.md](10_deploiement.md) | Mise en ligne sur le serveur et vérifications |
| [11_fournisseurs.md](11_fournisseurs.md) | Rôle fournisseur : parcours, base, sécurité |
| [12_securite_procedures_et_sauvegarde.md](12_securite_procedures_et_sauvegarde.md) | Pièces justificatives, relance par curseur, journal d'audit, blocage des connexions, index, sauvegarde chiffrée sur GitHub |
| [Logique_conception_BDD.docx](Logique_conception_BDD.docx) | La logique de conception expliquée pas à pas |
| [Dictionnaire_fonctions.docx](Dictionnaire_fonctions.docx) | Fiche de chaque fonction, procédure et trigger |

## Soutenance

| Fichier | Contenu |
|---|---|
| [soutenance/Soutenance_Projet_BDD.pptx](soutenance/Soutenance_Projet_BDD.pptx) | Présentation pour le jury, avec notes de l'orateur sur chaque diapositive |
| [soutenance/Fiche_revision_oral.docx](soutenance/Fiche_revision_oral.docx) | Fiche de révision : démarche, choix de conception, sécurité, questions du jury |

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
