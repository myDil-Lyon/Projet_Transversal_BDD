# Modèle Conceptuel de Données (MCD) — méthode Merise

## 1. Règles de gestion

Les règles de gestion décrivent le fonctionnement de la boutique. Elles justifient chaque entité, chaque association et chaque cardinalité du MCD.

### Utilisateurs et adresses
- **RG1**. Un utilisateur est soit un **administrateur**, soit un **client**.
- **RG2**. Un utilisateur s'identifie par une adresse e-mail **unique**.
- **RG3**. Un client peut enregistrer **plusieurs adresses**. Une adresse appartient à **un seul** utilisateur.
- **RG4**. Un compte n'est jamais supprimé s'il a passé des commandes : il est **désactivé**.

### Catalogue
- **RG5**. Un produit appartient à **une et une seule** catégorie. Une catégorie peut contenir **zéro ou plusieurs** produits.
- **RG6**. Le prix et le stock d'un produit sont toujours **positifs ou nuls**.
- **RG7**. Un produit déjà commandé ne peut pas être supprimé : il est **retiré de la vente** (désactivé).

### Commandes
- **RG8**. Un client peut passer **zéro ou plusieurs** commandes. Une commande est passée par **un seul** client.
- **RG9**. Une commande contient **au moins un** produit. Un produit peut figurer dans **zéro ou plusieurs** commandes.
- **RG10**. Pour chaque produit commandé, on enregistre la **quantité** (strictement positive) et le **prix unitaire au moment de l'achat**. Une hausse de prix ultérieure ne modifie pas les commandes passées.
- **RG11**. Une commande est livrée à **une** adresse, qui doit appartenir au client.
- **RG12**. Une commande ne peut être passée que si le **stock est suffisant** pour chaque produit. Sinon, **toute** la commande est refusée.
- **RG13**. Le stock est **décrémenté** au passage de la commande et **ré-incrémenté** en cas d'annulation.
- **RG14**. Une commande suit le cycle : `en_attente → payee → expediee → livree`. Elle peut être `annulee` uniquement depuis `en_attente` ou `payee`.

### Paiement et livraison
- **RG15**. Une commande est réglée par **au plus un** paiement. Un paiement concerne **une seule** commande.
- **RG16**. Le numéro de carte complet et le cryptogramme ne sont **jamais** stockés. On conserve uniquement le jeton du prestataire et les 4 derniers chiffres.
- **RG17**. Le paiement d'une commande annulée est **remboursé**.
- **RG18**. Chaque commande donne lieu à **une** livraison, dont on suit le statut, le transporteur et le numéro de suivi.

### Traçabilité
- **RG19**. Chaque mouvement de stock est historisé : ancien stock, nouveau stock, motif et date.
- **RG20**. Chaque changement de prix est historisé.

## 2. Diagramme

> Notation : les **identifiants** sont soulignés. Une cardinalité `(min,max)` se lit depuis l'entité qui la porte. Par exemple, « un UTILISATEUR passe (0,n) COMMANDE ».

```mermaid
flowchart LR
    UTILISATEUR["<b>UTILISATEUR</b><br>―――――――――<br><u>id_utilisateur</u><br>nom<br>prenom<br>email<br>mot_de_passe_hash<br>telephone<br>role<br>actif<br>date_creation"]
    ADRESSE["<b>ADRESSE</b><br>―――――――――<br><u>id_adresse</u><br>libelle<br>rue<br>code_postal<br>ville<br>pays<br>par_defaut"]
    COMMANDE["<b>COMMANDE</b><br>―――――――――<br><u>id_commande</u><br>date_commande<br>statut<br>montant_total"]
    PRODUIT["<b>PRODUIT</b><br>―――――――――<br><u>id_produit</u><br>nom<br>description<br>prix<br>stock<br>image_url<br>actif<br>date_ajout"]
    CATEGORIE["<b>CATEGORIE</b><br>―――――――――<br><u>id_categorie</u><br>nom<br>description"]
    PAIEMENT["<b>PAIEMENT</b><br>―――――――――<br><u>id_paiement</u><br>montant<br>methode<br>statut<br>jeton_paiement<br>carte_4_derniers<br>titulaire<br>date_paiement"]
    LIVRAISON["<b>LIVRAISON</b><br>―――――――――<br><u>id_livraison</u><br>transporteur<br>numero_suivi<br>statut<br>date_expedition<br>date_livraison"]
    HISTORIQUE["<b>HISTORIQUE_STOCK</b><br>―――――――――<br><u>id_historique</u><br>ancien_stock<br>nouveau_stock<br>motif<br>date_mouvement"]
    JOURNAL["<b>JOURNAL_PRIX</b><br>―――――――――<br><u>id_journal</u><br>ancien_prix<br>nouveau_prix<br>date_modification"]

    POSSEDER(["POSSÉDER"])
    PASSER(["PASSER"])
    LIVRER(["ÊTRE LIVRÉE À"])
    CONTENIR(["<b>CONTENIR</b><br>―――――<br>quantite<br>prix_unitaire"])
    APPARTENIR(["APPARTENIR"])
    REGLER(["RÉGLER"])
    SUIVRE(["SUIVRE"])
    TRACER_STOCK(["TRACER STOCK"])
    TRACER_PRIX(["TRACER PRIX"])

    UTILISATEUR ---|"0,n"| POSSEDER ---|"1,1"| ADRESSE
    UTILISATEUR ---|"0,n"| PASSER ---|"1,1"| COMMANDE
    COMMANDE ---|"1,1"| LIVRER ---|"0,n"| ADRESSE
    COMMANDE ---|"1,n"| CONTENIR ---|"0,n"| PRODUIT
    PRODUIT ---|"1,1"| APPARTENIR ---|"0,n"| CATEGORIE
    COMMANDE ---|"0,1"| REGLER ---|"1,1"| PAIEMENT
    COMMANDE ---|"1,1"| SUIVRE ---|"1,1"| LIVRAISON
    PRODUIT ---|"0,n"| TRACER_STOCK ---|"1,1"| HISTORIQUE
    PRODUIT ---|"0,n"| TRACER_PRIX ---|"1,1"| JOURNAL

    classDef entite fill:#eef4fb,stroke:#1f4e79,stroke-width:2px,color:#111;
    classDef assoc fill:#fff7e6,stroke:#b45309,stroke-width:1.5px,color:#111;
    class UTILISATEUR,ADRESSE,COMMANDE,PRODUIT,CATEGORIE,PAIEMENT,LIVRAISON,HISTORIQUE,JOURNAL entite;
    class POSSEDER,PASSER,LIVRER,CONTENIR,APPARTENIR,REGLER,SUIVRE,TRACER_STOCK,TRACER_PRIX assoc;
```

## 3. Justification des cardinalités

| Association | Cardinalités | Justification |
|---|---|---|
| POSSÉDER | Utilisateur **(0,n)** — Adresse **(1,1)** | Un administrateur n'a pas forcément d'adresse. Une adresse n'existe que rattachée à son propriétaire (RG3). |
| PASSER | Utilisateur **(0,n)** — Commande **(1,1)** | Un nouveau client n'a encore rien commandé. Une commande a toujours exactement un auteur (RG8). |
| ÊTRE LIVRÉE À | Commande **(1,1)** — Adresse **(0,n)** | Une adresse peut servir pour plusieurs commandes, ou pour aucune (RG11). |
| CONTENIR | Commande **(1,n)** — Produit **(0,n)** | Une commande vide n'a pas de sens. Un produit peut n'avoir jamais été vendu (RG9). Association **porteuse de données** : `quantite` et `prix_unitaire` dépendent à la fois de la commande et du produit (RG10). |
| APPARTENIR | Produit **(1,1)** — Catégorie **(0,n)** | Une catégorie peut être créée avant d'avoir des produits (RG5). |
| RÉGLER | Commande **(0,1)** — Paiement **(1,1)** | Une commande `en_attente` n'est pas encore payée. Un paiement porte sur une seule commande (RG15). |
| SUIVRE | Commande **(1,1)** — Livraison **(1,1)** | La livraison est créée en même temps que la commande (RG18). On garde deux entités séparées parce qu'elles n'ont pas le même cycle de vie, ni les mêmes acteurs : logisticien d'un côté, client de l'autre. |
| TRACER STOCK / PRIX | Produit **(0,n)** — Historique **(1,1)** | Chaque ligne d'historique concerne un seul produit (RG19, RG20). |
