# Dictionnaire des statuts et transitions

Source : cahier des charges, section 6 « Cycles de vie (états autorisés) ».
Référence code : `achat-app/app/Config/Workflows.php`.

> **Règle générale** — toute transition non listée est refusée par le Service, même si l'appel vient d'un utilisateur autorisé.

## Conventions

- Statuts en `MAJUSCULES` avec `_` comme séparateur (`EN_CONSULTATION`, `PARTIELLEMENT_RECU`).
- Un statut est propre à un type de document : le même code peut avoir un sens différent d'un document à l'autre.
- Le statut initial est celui de la création du document.
- Les rôles autorisés à effectuer une transition sont gérés par les circuits d'approbation (`circuits_approbation`) et les seuils, pas par ce dictionnaire.

## Correspondance document ↔ table

| Type de document   | Table                | Colonne  |
| ------------------ | -------------------- | -------- |
| `demande_achat`      | `demandes_achat`      | `statut` |
| `offre_fournisseur`  | `offres_fournisseur`  | `statut` |
| `bon_commande`       | `bons_commande`       | `statut` |
| `reception`          | `receptions`          | `statut` |
| `facture_fournisseur`| `factures_fournisseur`| `statut` |
| `devis`              | `devis`               | `statut` |
| `commande_client`    | `commandes_client`    | `statut` |
| `session_inventaire` | `sessions_inventaire` | `statut` |

## Demande d'achat (DA)

Cycle : `BROUILLON → SOUMIS → (EN_CONSULTATION) → APPROUVE ou REJETEE → COMMANDE` ; `ANNULEE` possible avant `COMMANDE`.

| Code                | Libellé           | Rôle dans le cycle        |
| ------------------- | ----------------- | ------------------------- |
| `BROUILLON`          | Brouillon         | Initial                   |
| `SOUMIS`             | Soumis            | En attente de traitement  |
| `EN_CONSULTATION`    | En consultation   | Étape optionnelle         |
| `APPROUVE`           | Approuvé          | Peut devenir `COMMANDE`    |
| `REJETEE`            | Rejetée           | Terminal                  |
| `COMMANDE`           | Commandée         | Terminal                  |
| `ANNULEE`            | Annulée           | Terminal                  |
| `SERVIE`             | Servie en interne | Terminal après dispatch complet |

| De                  | Vers                                   | Condition                                  |
| ------------------- | -------------------------------------- | ------------------------------------------ |
| `BROUILLON`          | `SOUMIS`, `ANNULEE`                     | –                                          |
| `SOUMIS`             | `EN_CONSULTATION`, `APPROUVE`, `REJETEE`, `BROUILLON`, `ANNULEE` | `BROUILLON` = retour pour correction (motif obligatoire, RG-A8) |
| `EN_CONSULTATION`    | `APPROUVE`, `REJETEE`, `BROUILLON`, `ANNULEE` | `BROUILLON` = retour pour correction (motif obligatoire, RG-A8) |
| `APPROUVE`           | `COMMANDE`, `ANNULEE`                   | –                                          |
| `REJETEE`            | –                                      | Terminal                                   |
| `COMMANDE`           | –                                      | Terminal                                   |
| `ANNULEE`            | –                                      | Terminal                                   |
| `SERVIE`             | –                                      | Terminal                                   |

## Offre fournisseur

Cycle : `SAISIE → RETENUE ou ECARTEE`.

| Code      | Libellé | Rôle dans le cycle |
| --------- | ------- | ------------------ |
| `SAISIE`  | Saisie  | Initial            |
| `RETENUE` | Retenue | Terminal           |
| `ECARTEE` | Écartée | Terminal           |

| De       | Vers                 |
| -------- | -------------------- |
| `SAISIE` | `RETENUE`, `ECARTEE` |
| `RETENUE`| –                    |
| `ECARTEE`| –                    |

## Bon de commande (BC)

Cycle : `BROUILLON → ENVOYE → PARTIELLEMENT_RECU → RECU → CLOTURE` ; `ANNULE` si aucune réception.

| Code                 | Libellé             | Rôle dans le cycle |
| -------------------- | ------------------- | ------------------ |
| `BROUILLON`           | Brouillon           | Initial            |
| `ENVOYE`              | Envoyé              | En attente de réception |
| `PARTIELLEMENT_RECU`  | Partiellement reçu  | Réceptions partielles successives |
| `RECU`                | Reçu                | Toutes les lignes reçues |
| `CLOTURE`             | Clôturé             | Terminal (clôture manuelle motivée possible, RG-R4) |
| `ANNULE`              | Annulé              | Terminal (aucune réception) |

| De                  | Vers                                              |
| ------------------- | ------------------------------------------------- |
| `BROUILLON`          | `ENVOYE`, `ANNULE`                                 |
| `ENVOYE`             | `PARTIELLEMENT_RECU`, `RECU`, `CLOTURE`, `ANNULE`  |
| `PARTIELLEMENT_RECU` | `PARTIELLEMENT_RECU`, `RECU`, `CLOTURE`            |
| `RECU`               | `CLOTURE`                                          |
| `CLOTURE`            | –                                                  |
| `ANNULE`             | –                                                  |

## Réception

Cycle : `BROUILLON → VALIDEE` (irréversible ; correction par mouvement inverse).

| Code       | Libellé | Rôle dans le cycle |
| ---------- | ------- | ------------------ |
| `BROUILLON`| Brouillon | Initial          |
| `VALIDEE`  | Validée   | Terminal         |

| De          | Vers       |
| ----------- | ---------- |
| `BROUILLON` | `VALIDEE`  |
| `VALIDEE`   | –          |

## Facture fournisseur

Cycle : `SAISIE → BLOQUEE ou VALIDEE → A_PAYER → PARTIELLEMENT_PAYEE → SOLDEE`.

| Code                  | Libellé             | Rôle dans le cycle |
| --------------------- | ------------------- | ------------------ |
| `SAISIE`              | Saisie              | Initial            |
| `BLOQUEE`             | Bloquée             | Litige / écart hors tolérance, déblocage Finance (RG-F3) |
| `VALIDEE`             | Validée             | Rapprochement à 3 pièces conforme |
| `A_PAYER`             | À payer             | Aucun paiement affecté |
| `PARTIELLEMENT_PAYEE` | Partiellement payée | Paiements partiels successifs |
| `SOLDEE`              | Soldée              | Terminal           |

| De                   | Vers                                    |
| -------------------- | --------------------------------------- |
| `SAISIE`             | `BLOQUEE`, `VALIDEE`                     |
| `BLOQUEE`            | `VALIDEE`                                |
| `VALIDEE`            | `A_PAYER`                                |
| `A_PAYER`            | `PARTIELLEMENT_PAYEE`, `SOLDEE`          |
| `PARTIELLEMENT_PAYEE`| `PARTIELLEMENT_PAYEE`, `SOLDEE`          |
| `SOLDEE`             | –                                        |

## Devis

Cycle : `BROUILLON → ENVOYE → ACCEPTE / REFUSE / EXPIRE`.

| Code       | Libellé | Rôle dans le cycle |
| ---------- | ------- | ------------------ |
| `BROUILLON`| Brouillon | Initial          |
| `ENVOYE`   | Envoyé    | En attente de réponse client |
| `ACCEPTE`  | Accepté   | Terminal           |
| `REFUSE`   | Refusé    | Terminal           |
| `EXPIRE`   | Expiré    | Terminal           |

| De          | Vers                              |
| ----------- | --------------------------------- |
| `BROUILLON` | `ENVOYE`                          |
| `ENVOYE`    | `ACCEPTE`, `REFUSE`, `EXPIRE`     |
| `ACCEPTE`   | –                                 |
| `REFUSE`    | –                                 |
| `EXPIRE`    | –                                 |

## Commande client

Cycle : `CONFIRMEE → RESERVEE → PARTIELLEMENT_LIVREE → LIVREE → FACTUREE → SOLDEE` ; `ANNULEE`.

| Code                   | Libellé             | Rôle dans le cycle |
| ---------------------- | ------------------- | ------------------ |
| `CONFIRMEE`            | Confirmée           | Initial            |
| `RESERVEE`             | Réservée            | Stock réservé (RG-V2) |
| `PARTIELLEMENT_LIVREE` | Partiellement livrée| Livraisons partielles successives |
| `LIVREE`               | Livrée              | Tout le commandé est livré |
| `FACTUREE`             | Facturée            | Facture client émise |
| `SOLDEE`               | Soldée              | Terminal           |
| `ANNULEE`              | Annulée             | Terminal (avant livraison) |

| De                    | Vers                                                  |
| --------------------- | ----------------------------------------------------- |
| `CONFIRMEE`           | `RESERVEE`, `ANNULEE`                                  |
| `RESERVEE`            | `PARTIELLEMENT_LIVREE`, `LIVREE`, `ANNULEE`            |
| `PARTIELLEMENT_LIVREE`| `PARTIELLEMENT_LIVREE`, `LIVREE`, `ANNULEE`            |
| `LIVREE`              | `FACTUREE`                                             |
| `FACTUREE`            | `SOLDEE`                                               |
| `SOLDEE`              | –                                                      |
| `ANNULEE`             | –                                                      |

## Inventaire

Cycle : `OUVERT → EN_COMPTAGE → RAPPROCHE → APPROUVE → CLOTURE`.

| Code          | Libellé      | Rôle dans le cycle |
| ------------- | ------------ | ------------------ |
| `OUVERT`       | Ouvert       | Initial            |
| `EN_COMPTAGE`  | En comptage  | Comptage à l'aveugle ; recomptage possible (RG-S6) |
| `RAPPROCHE`    | Rapproché    | Écarts calculés    |
| `APPROUVE`     | Approuvé     | Écarts validés     |
| `CLOTURE`      | Clôturé      | Terminal ; mouvement correctif généré |

| De           | Vers                          |
| ------------ | ----------------------------- |
| `OUVERT`      | `EN_COMPTAGE`                  |
| `EN_COMPTAGE` | `RAPPROCHE`, `EN_COMPTAGE`     |
| `RAPPROCHE`   | `APPROUVE`, `EN_COMPTAGE`      |
| `APPROUVE`    | `CLOTURE`                      |
| `CLOTURE`     | –                              |

## Hors périmètre de la section 6

Les statuts suivants existent déjà dans le schéma mais ne sont pas décrits par la section 6 du cahier des charges ; ils seront définis dans leurs modules respectifs :

- `engagements_budgetaires.statut` : `RESERVE`, `CONSOMME`, `LIBERE` (contrainte `CHECK` existante).
- `transferts_stock.statut`, `rebuts_stock.statut`, `ajustements_stock.statut`, `retours_fournisseur.statut`, `retours_client.statut` : `BROUILLON` par défaut.
- `ecarts_inventaire.statut` : `A_TRAITER` par défaut.
- `derogations.statut` : `DEMANDEE` par défaut.
- `approbations.decision` : décision d'une étape d'approbation.
