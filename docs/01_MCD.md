# Modèle Conceptuel de Données (MCD) — méthode Merise

## 1. Règles de gestion

Les règles de gestion décrivent le fonctionnement de la boutique. Elles justifient chaque entité, chaque association et chaque cardinalité du MCD.

### Utilisateurs et adresses
- **RG1**. Un utilisateur est soit un **administrateur**, soit un **client**.
- **RG2**. Un utilisateur s'identifie par une adresse e-mail **unique**.
- **RG3**. Une adresse est enregistrée **une seule fois** et peut être **partagée par plusieurs clients** (même foyer). Un client peut enregistrer **zéro ou plusieurs** adresses ; une adresse peut n'avoir **aucun** client, par exemple quand elle est retirée du carnet mais reste l'adresse de livraison d'une ancienne commande. Le **libellé** (« Domicile », « Travail »…) et l'**adresse par défaut** sont propres à chaque client.
- **RG4**. Un compte n'est jamais supprimé s'il a passé des commandes : il est **désactivé**.

### Catalogue
- **RG5**. Un produit appartient à **une et une seule** catégorie. Une catégorie peut contenir **zéro ou plusieurs** produits.
- **RG6**. Le prix et le stock d'un produit sont toujours **positifs ou nuls**.
- **RG7**. Un produit déjà commandé ne peut pas être supprimé : il est **retiré de la vente** (désactivé).

### Commandes
- **RG8**. Un client peut passer **zéro ou plusieurs** commandes. Une commande est passée par **un seul** client.
- **RG9**. Une commande contient **au moins un** produit. Un produit peut figurer dans **zéro ou plusieurs** commandes.
- **RG10**. Pour chaque produit commandé, on enregistre la **quantité** (strictement positive). Le **prix est un attribut du produit** : le prix payé est celui du produit **à la date de la commande**, retrouvé grâce à l'historique des prix (RG19). Une hausse de prix ultérieure ne modifie donc pas les commandes passées.
- **RG11**. Une commande est livrée à **une** adresse, qui doit figurer dans le carnet d'adresses du client.
- **RG12**. Une commande ne peut être passée que si le **stock est suffisant** pour chaque produit. Sinon, **toute** la commande est refusée.
- **RG13**. Le stock est **décrémenté** au passage de la commande et **ré-incrémenté** en cas d'annulation.
- **RG14**. Une commande suit le cycle : `en_attente → payee → expediee → livree`. Elle peut être `annulee` uniquement depuis `en_attente` ou `payee`. **Toute autre transition est interdite** (par exemple, on ne peut pas expédier une commande non payée).

### Paiement et livraison
- **RG15**. Une commande est réglée par **au plus un** paiement. Un paiement concerne **une seule** commande.
- **RG16**. Le numéro de carte complet et le cryptogramme ne sont **jamais** stockés. On conserve uniquement le jeton du prestataire et les 4 derniers chiffres.
- **RG17**. Le paiement d'une commande annulée est **remboursé**.
- **RG18**. Chaque commande donne lieu à **une** livraison, dont on suit le statut, le transporteur et le numéro de suivi.

### Traçabilité et cohérence
- **RG19**. Chaque modification du **stock** ou du **prix** d'un produit est enregistrée dans un **historique unique** : type de modification, ancienne valeur, nouvelle valeur, motif et date.
- **RG20**. L'expédition et la livraison mettent à jour **en même temps** le statut de la commande et celui de sa livraison : les deux restent toujours cohérents.
- **RG21**. Une commande qui reste **en attente de paiement plus de 48 h** est annulée automatiquement, et ses produits sont remis en stock.

### Avis clients
- **RG22**. Un client peut noter un produit (note de **1 à 5**, commentaire facultatif) **uniquement s'il l'a reçu** (commande livrée). Il donne **au plus un** avis par produit, qu'il peut modifier. Un produit peut recevoir **zéro ou plusieurs** avis.
- **RG23**. Après **5 connexions ratées d'affilée**, le compte est **bloqué 15 minutes**. Pendant ce temps, même le bon mot de passe est refusé. Une connexion réussie remet le compteur à zéro.

## 2. Diagramme

> Notation : les **identifiants** sont soulignés. Une cardinalité `(min,max)` se lit depuis l'entité qui la porte. Par exemple, « un UTILISATEUR passe (0,n) COMMANDE ».

```mermaid
flowchart LR
    UTILISATEUR["<b>UTILISATEUR</b><br>―――――――――<br><u>id_utilisateur</u><br>nom<br>prenom<br>email<br>mot_de_passe_hash<br>telephone<br>role<br>actif<br>date_creation<br>tentatives_echec<br>verrouille_jusqua"]
    ADRESSE["<b>ADRESSE</b><br>―――――――――<br><u>id_adresse</u><br>rue<br>code_postal<br>ville<br>pays"]
    COMMANDE["<b>COMMANDE</b><br>―――――――――<br><u>id_commande</u><br>date_commande<br>statut<br>montant_total"]
    PRODUIT["<b>PRODUIT</b><br>―――――――――<br><u>id_produit</u><br>nom<br>description<br>prix<br>stock<br>image_url<br>actif<br>date_ajout"]
    CATEGORIE["<b>CATEGORIE</b><br>―――――――――<br><u>id_categorie</u><br>nom<br>description"]
    PAIEMENT["<b>PAIEMENT</b><br>―――――――――<br><u>id_paiement</u><br>montant<br>methode<br>statut<br>jeton_paiement<br>carte_4_derniers<br>titulaire<br>date_paiement"]
    LIVRAISON["<b>LIVRAISON</b><br>―――――――――<br><u>id_livraison</u><br>transporteur<br>numero_suivi<br>statut<br>date_expedition<br>date_livraison"]
    HISTORIQUE["<b>HISTORIQUE_PRODUIT</b><br>―――――――――<br><u>id_historique</u><br>type_modification<br>ancienne_valeur<br>nouvelle_valeur<br>motif<br>date_modification"]

    POSSEDER(["<b>POSSÉDER</b><br>―――――<br>libelle<br>par_defaut<br>date_ajout"])
    PASSER(["PASSER"])
    LIVRER(["ÊTRE LIVRÉE À"])
    CONTENIR(["<b>CONTENIR</b><br>―――――<br>quantite"])
    APPARTENIR(["APPARTENIR"])
    REGLER(["RÉGLER"])
    SUIVRE(["SUIVRE"])
    HISTORISER(["HISTORISER"])
    NOTER(["<b>NOTER</b><br>―――――<br>note<br>commentaire<br>date_avis"])

    UTILISATEUR ---|"0,n"| POSSEDER ---|"0,n"| ADRESSE
    UTILISATEUR ---|"0,n"| PASSER ---|"1,1"| COMMANDE
    COMMANDE ---|"1,1"| LIVRER ---|"0,n"| ADRESSE
    COMMANDE ---|"1,n"| CONTENIR ---|"0,n"| PRODUIT
    PRODUIT ---|"1,1"| APPARTENIR ---|"0,n"| CATEGORIE
    COMMANDE ---|"0,1"| REGLER ---|"1,1"| PAIEMENT
    COMMANDE ---|"1,1"| SUIVRE ---|"1,1"| LIVRAISON
    PRODUIT ---|"0,n"| HISTORISER ---|"1,1"| HISTORIQUE
    UTILISATEUR ---|"0,n"| NOTER ---|"0,n"| PRODUIT

    classDef entite fill:#eef4fb,stroke:#1f4e79,stroke-width:2px,color:#111;
    classDef assoc fill:#fff7e6,stroke:#b45309,stroke-width:1.5px,color:#111;
    class UTILISATEUR,ADRESSE,COMMANDE,PRODUIT,CATEGORIE,PAIEMENT,LIVRAISON,HISTORIQUE entite;
    class POSSEDER,PASSER,LIVRER,CONTENIR,APPARTENIR,REGLER,SUIVRE,HISTORISER,NOTER assoc;
```

## 3. Justification des cardinalités

| Association | Cardinalités | Justification |
|---|---|---|
| POSSÉDER | Utilisateur **(0,n)** — Adresse **(0,n)** | Un administrateur ou un nouveau client n'a pas d'adresse. Une adresse peut être partagée par plusieurs clients du même foyer, ou n'en avoir plus aucun quand elle a été retirée de leur carnet mais reste liée à une commande (RG3). Association **porteuse de données** : `libelle`, `par_defaut` et `date_ajout` dépendent du couple (client, adresse) : la même adresse est « Domicile » pour l'un et « Parents » pour l'autre. |
| PASSER | Utilisateur **(0,n)** — Commande **(1,1)** | Un nouveau client n'a encore rien commandé. Une commande a toujours exactement un auteur (RG8). |
| ÊTRE LIVRÉE À | Commande **(1,1)** — Adresse **(0,n)** | Une adresse peut servir pour plusieurs commandes, ou pour aucune (RG11). |
| CONTENIR | Commande **(1,n)** — Produit **(0,n)** | Une commande vide n'a pas de sens. Un produit peut n'avoir jamais été vendu (RG9). Association **porteuse de données** : la `quantite` dépend à la fois de la commande et du produit. Le **prix**, lui, ne dépend que du produit : c'est un attribut de PRODUIT, et le prix payé se retrouve dans l'historique à la date de la commande (RG10). |
| APPARTENIR | Produit **(1,1)** — Catégorie **(0,n)** | Une catégorie peut être créée avant d'avoir des produits (RG5). |
| RÉGLER | Commande **(0,1)** — Paiement **(1,1)** | Une commande `en_attente` n'est pas encore payée. Un paiement porte sur une seule commande (RG15). |
| SUIVRE | Commande **(1,1)** — Livraison **(1,1)** | La livraison est créée en même temps que la commande (RG18). On garde deux entités séparées parce qu'elles n'ont pas le même cycle de vie, ni les mêmes acteurs : logisticien d'un côté, client de l'autre. Leurs statuts sont mis à jour ensemble (RG20). |
| HISTORISER | Produit **(0,n)** — Historique **(1,1)** | Chaque ligne d'historique concerne un seul produit. Une **seule** entité pour le stock et le prix : les deux historiques avaient exactement la même structure (ancienne valeur, nouvelle valeur, date) ; l'attribut `type_modification` les distingue (RG19). |
| NOTER | Utilisateur **(0,n)** — Produit **(0,n)** | Un client peut n'avoir noté aucun produit, ou plusieurs. Un produit peut n'avoir aucun avis, ou plusieurs (RG22). Association **porteuse de données** : `note`, `commentaire` et `date_avis` dépendent du couple (client, produit). Le couple sert d'identifiant : un seul avis par client et par produit. La condition « produit reçu » ne s'exprime pas par une cardinalité : elle est contrôlée par un trigger. |
