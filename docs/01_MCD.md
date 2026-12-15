# Modèle Conceptuel de Données (MCD), méthode Merise

## 1. Règles de gestion

Les règles de gestion décrivent le fonctionnement de la boutique. Elles justifient chaque entité, chaque association et chaque cardinalité du MCD.

### Utilisateurs
- **RG1**. Un utilisateur est soit un **administrateur**, soit un **client**, soit un **fournisseur**.
- **RG2**. Un utilisateur s'identifie par une adresse e-mail **unique**. Son mot de passe n'est enregistré que sous forme d'empreinte (hachage).

### Catalogue
- **RG3**. Un produit appartient à **une et une seule** catégorie. Une catégorie contient **zéro ou plusieurs** produits.
- **RG4**. Le prix et le stock d'un produit sont toujours **positifs ou nuls**.
- **RG5**. Un produit ne se supprime pas : il est **retiré de la vente**.

### Commandes
- **RG6**. Un client passe **zéro ou plusieurs** commandes. Une commande est passée par **un seul** client.
- **RG7**. Une commande contient **au moins un** produit. Un produit figure dans **zéro ou plusieurs** commandes.
- **RG8**. Pour chaque produit commandé, on enregistre la **quantité** (strictement positive) et le **prix payé**. Un changement de tarif ne modifie donc pas les commandes passées.
- **RG9**. Une commande ne passe que si le **stock est suffisant** pour chaque produit. Sinon, **toute** la commande est refusée.
- **RG10**. Le stock est **diminué** quand la commande est passée et **rétabli** si elle est annulée.
- **RG11**. Une commande suit le cycle `en_attente → payee → expediee → livree`. Elle peut être `annulee` seulement depuis `en_attente` ou `payee`.

### Paiement et livraison
- **RG12**. Une commande est réglée par **au plus un** paiement. Un paiement concerne **une seule** commande.
- **RG13**. Le numéro de carte complet et le cryptogramme ne sont **jamais** stockés : seulement le jeton du prestataire et les 4 derniers chiffres.
- **RG14**. Le paiement d'une commande annulée est **remboursé**.
- **RG15**. Chaque commande donne lieu à **une** livraison. L'adresse est saisie à la commande et conservée avec la livraison.
- **RG16**. L'expédition et la livraison mettent à jour **en même temps** la commande et sa livraison.

### Fournisseurs
- **RG17**. Un fournisseur est un utilisateur qui gère **une seule** boutique. Un utilisateur gère **au plus une** boutique. Le nom d'une boutique est **unique**.
- **RG18**. Un fournisseur peut s'inscrire en ligne, avec une justification : sa demande est `en_attente` jusqu'à ce que l'administrateur l'**approuve** ou la **refuse**.
- **RG19**. Un compte créé par l'administrateur est approuvé d'office. Le fournisseur choisit son mot de passe grâce à une invitation valable **7 jours** et utilisable **une fois**. Seule l'empreinte du jeton est enregistrée.
- **RG20**. Un produit est proposé par **au plus un** fournisseur (sinon, c'est un produit de Comptoir). Un fournisseur propose **zéro ou plusieurs** produits.
- **RG21**. Seul un fournisseur **approuvé** ajoute des produits, et il ne voit et ne modifie que les siens.
- **RG22**. Le produit d'un fournisseur n'est en vente qu'après **validation** par l'administrateur. Changer sa fiche ou son prix le renvoie en validation ; changer son stock, non.
- **RG23**. Le refus d'un produit doit être **motivé**.
- **RG24**. Un fournisseur ne peut être **approuvé** que si son dossier est complet : un **Kbis** et une **pièce d'identité** (PDF, PNG ou JPEG, 2 Mo au plus), un seul exemplaire de chaque type.
- **RG25**. Un fournisseur dont le dossier est incomplet est **relancé par e-mail**, au plus une fois par délai fixé.
- **RG26**. Les actions sensibles (prix, décisions, statuts, comptes, consultation d'une pièce) sont inscrites au **journal d'audit**, que personne ne peut modifier depuis l'application.
- **RG27**. Après **5 échecs** de connexion sur un même e-mail, la connexion est bloquée **15 minutes**.

## 2. Diagramme

> Les **identifiants** sont soulignés. Une cardinalité `(min,max)` se lit depuis l'entité qui la porte : « un UTILISATEUR passe (0,n) COMMANDE ». La mention `(R)` signale un **identifiant relatif** : un FOURNISSEUR n'a pas d'identifiant propre, il est identifié par son UTILISATEUR.

```mermaid
flowchart LR
    UTILISATEUR["<b>UTILISATEUR</b><br>―――――――――<br><u>id_utilisateur</u><br>nom<br>prenom<br>email<br>mot_de_passe_hash<br>role<br>actif<br>date_creation"]
    COMMANDE["<b>COMMANDE</b><br>―――――――――<br><u>id_commande</u><br>date_commande<br>statut<br>montant_total"]
    PRODUIT["<b>PRODUIT</b><br>―――――――――<br><u>id_produit</u><br>nom<br>description<br>prix<br>stock<br>image_url<br>actif<br>validation<br>motif_refus"]
    FOURNISSEUR["<b>FOURNISSEUR</b><br>―――――――――<br>nom_boutique<br>justification<br>statut<br>date_demande<br>jeton_invitation<br>invitation_expire"]
    CATEGORIE["<b>CATEGORIE</b><br>―――――――――<br><u>id_categorie</u><br>nom<br>description"]
    PAIEMENT["<b>PAIEMENT</b><br>―――――――――<br><u>id_paiement</u><br>montant<br>methode<br>statut<br>jeton_paiement<br>carte_4_derniers<br>titulaire<br>date_paiement"]
    LIVRAISON["<b>LIVRAISON</b><br>―――――――――<br><u>id_livraison</u><br>rue<br>code_postal<br>ville<br>transporteur<br>numero_suivi<br>statut<br>date_expedition<br>date_livraison"]

    PASSER(["PASSER"])
    CONTENIR(["<b>CONTENIR</b><br>―――――<br>quantite<br>prix_unitaire"])
    APPARTENIR(["APPARTENIR"])
    REGLER(["RÉGLER"])
    SUIVRE(["SUIVRE"])
    ETRE(["ÊTRE"])
    PROPOSER(["PROPOSER"])

    UTILISATEUR ---|"0,n"| PASSER ---|"1,1"| COMMANDE
    COMMANDE ---|"1,n"| CONTENIR ---|"0,n"| PRODUIT
    PRODUIT ---|"1,1"| APPARTENIR ---|"0,n"| CATEGORIE
    COMMANDE ---|"0,1"| REGLER ---|"1,1"| PAIEMENT
    COMMANDE ---|"1,1"| SUIVRE ---|"1,1"| LIVRAISON
    UTILISATEUR ---|"0,1"| ETRE ---|"1,1 (R)"| FOURNISSEUR
    FOURNISSEUR ---|"0,n"| PROPOSER ---|"0,1"| PRODUIT

    classDef entite fill:#eef4fb,stroke:#1f4e79,stroke-width:2px,color:#111;
    classDef assoc fill:#fff7e6,stroke:#b45309,stroke-width:1.5px,color:#111;
    class UTILISATEUR,COMMANDE,PRODUIT,CATEGORIE,PAIEMENT,LIVRAISON,FOURNISSEUR entite;
    class PASSER,CONTENIR,APPARTENIR,REGLER,SUIVRE,ETRE,PROPOSER assoc;
```

## 3. Justification des cardinalités

| Association | Cardinalités | Justification |
|---|---|---|
| PASSER | Utilisateur **(0,n)**, Commande **(1,1)** | Un nouveau client n'a encore rien commandé. Une commande a toujours un seul auteur (RG6). |
| CONTENIR | Commande **(1,n)**, Produit **(0,n)** | Une commande vide n'a pas de sens ; un produit peut n'avoir jamais été vendu (RG7). L'association **porte des données** : `quantite` et `prix_unitaire` dépendent du couple (commande, produit) (RG8). |
| APPARTENIR | Produit **(1,1)**, Catégorie **(0,n)** | Une catégorie peut exister sans produit (RG3). |
| RÉGLER | Commande **(0,1)**, Paiement **(1,1)** | Une commande `en_attente` n'est pas encore payée (RG12). |
| SUIVRE | Commande **(1,1)**, Livraison **(1,1)** | La livraison est créée en même temps que la commande (RG15). Les deux entités restent séparées : la commande est un acte commercial, la livraison un suivi logistique avec ses propres dates. |
| ÊTRE | Utilisateur **(0,1)**, Fournisseur **(1,1)** | La plupart des utilisateurs ne sont pas fournisseurs ; une boutique a toujours un seul responsable (RG17). |
| PROPOSER | Fournisseur **(0,n)**, Produit **(0,1)** | Une boutique peut n'avoir encore aucun produit ; un produit de Comptoir n'a pas de fournisseur (RG20). |

## 4. Pourquoi le prix apparaît deux fois

`PRODUIT.prix` est le tarif **d'aujourd'hui**. `CONTENIR.prix_unitaire` est le prix **convenu au moment de l'achat**. Ce sont deux informations différentes : ce n'est pas une redondance. Sans la seconde, augmenter un tarif changerait le montant des anciennes commandes.
