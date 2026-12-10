# Plan de tests – M4 à M22

Application Achat · Vente · Stock — CodeIgniter 4 + PostgreSQL

Ce document transforme la todo du cahier des charges en scénarios exécutables. Les scénarios sont à jouer dans l'ordre des modules : un module n'est validé que lorsque ses tests sont verts et que ses dépendances sont validées.

## 0. Préparation commune

### Environnement

Depuis `achat-app` :

```bash
php spark migrate
php spark db:seed DatabaseSeeder
php spark migrate:status
vendor/bin/phpunit -c phpunit.dist.xml
```

L'application de développement est accessible sur `http://localhost:8081/` si le port 8080 est occupé. Vérifier que `.env` contient le même port dans `app.baseURL`.

Compte initial : `admin@achat.local` / `Admin@Achat2026!`. Changer ce mot de passe dès la première connexion.

### Utilisateurs de recette

Créer ces comptes avec l'administrateur dans `/admin/utilisateurs` :

| Compte                    | Rôle             | Usage                                     |
| ------------------------- | ----------------- | ----------------------------------------- |
| `admin@test.local`      | ADMINISTRATEUR    | administration, audit, paramètres        |
| `achat@test.local`      | SERVICE_ACHAT     | référentiels et achats                  |
| `magasin@test.local`    | MAGASINIER        | stock, réceptions, dispatch              |
| `stock@test.local`      | RESPONSABLE_STOCK | stock et inventaires                      |
| `finance@test.local`    | FINANCE           | budget, approbations, factures, paiements |
| `dg@test.local`         | DG                | arbitrages et validations hautes          |
| `commercial@test.local` | COMMERCIAL        | ventes et consultation                    |
| `demandeur@test.local`  | DEMANDEUR         | demandes d'achat personnelles             |

Pour chaque test, noter : utilisateur, date, données saisies, résultat attendu, résultat obtenu et preuve (capture ou identifiant du document).

## M4 — Référentiels

### M4.1 Accès et droits

Avec `admin@test.local`, vérifier que le menu `Référentiels` et les pages suivantes sont accessibles :

```text
/referentiels/articles
/referentiels/unites
/referentiels/taux-tva
/referentiels/centres-cout
/referentiels/entrepots
/referentiels/fournisseurs
/referentiels/clients
```

Avec `achat@test.local`, vérifier la consultation, la création, la modification, l'activation/désactivation et l'import CSV.

Avec `commercial@test.local`, `magasin@test.local` et `stock@test.local`, vérifier la consultation. Accéder directement à `/referentiels/articles/nouveau` et tenter les POST de création, modification, désactivation et import : le résultat attendu est `403 Accès refusé`.

Avec `demandeur@test.local`, vérifier que l'accès est limité à la consultation autorisée et qu'aucune action d'administration n'est possible.

### M4.2 Unités

Dans `/referentiels/unites`, avec `achat@test.local` :

1. Créer `TEST`, `Unité de test`.
2. Rechercher `TEST`.
3. Modifier le libellé.
4. Désactiver puis réactiver.
5. Vérifier que l'enregistrement reste visible lorsqu'il est inactif.
6. Tenter une création sans code puis sans libellé : chaque saisie doit être refusée.
7. Tenter le code `test` après `TEST` : le doublon insensible à la casse doit être refusé.

### M4.3 Taux de TVA

Dans `/referentiels/taux-tva`, vérifier les taux `0`, `5`, `10` et `20` %. Le taux `20` % est le taux par défaut de démonstration.

Créer un taux avec une date de début et sans date de fin. Tester et refuser : taux négatif, taux supérieur à 100, date de fin antérieure à la date de début et absence de date de début.

### M4.4 Centres de coût et entrepôts

Créer puis modifier les données suivantes :

```text
Centre de coût : CC-TEST / Centre de coût de test
Entrepôt       : WH-TEST / Entrepôt de test
```

Tester recherche, pagination, désactivation/réactivation et doublon de code. Vérifier les trois entrepôts de démonstration après seeding : `DEP`, `SEC`, `QUA`.

### M4.5 Articles

Dans `/referentiels/articles`, créer :

```text
Code : ART-TEST
Libellé : Article de test M4
Unité : PCS
Type : HORS_MP
Stock minimum : 10
TVA : 20 %
Actif : Oui
```

Vérifier les champs obligatoires : code, libellé, unité, type et stock minimum. Refuser une quantité négative, un type autre que `MP` ou `HORS_MP`, un code existant ou un code existant avec une casse différente.

Désactiver `ART-TEST` et vérifier qu'il reste visible mais n'est plus renvoyé par la sélection des articles actifs (`ArticleModel::actifs()`). La vérification dans un nouveau document sera rejouée avec M6 et M14.

Après seeding, vérifier : 20 articles, 4 unités et les taux TVA attendus.

### M4.6 Fournisseurs et clients

Créer un fournisseur :

```text
Code : FOU-TEST
Nom : Fournisseur de test
Courriel : fournisseur@test.local
Téléphone : 0340000000
Adresse : Antananarivo
```

Créer un client :

```text
Code : CLI-TEST
Nom : Client de test
Courriel : client@test.local
Plafond de crédit : 5000000
```

Tester courriel invalide, plafond négatif, modification, recherche, désactivation et réactivation. Après seeding, vérifier 5 fournisseurs et 5 clients.

### M4.7 Import CSV

Importer dans `/referentiels/articles` un fichier séparé par `;` :

```csv
code;libelle;type;stock_minimum
CSV-001;Article CSV valide;MP;5
CSV-002;Deuxième article CSV;HORS_MP;10
CSV-001;Doublon CSV;MP;2
```

Résultat attendu : 2 lignes importées et 1 erreur indiquant la ligne du doublon.

Importer dans `/referentiels/fournisseurs` :

```csv
code;nom;courriel;telephone;adresse
CSV-FOU-001;Fournisseur CSV;fournisseur@csv.local;0342222222;Antananarivo
CSV-FOU-002;Email invalide;abc;0343333333;Antsirabe
```

Résultat attendu : 1 ligne importée et 1 erreur indiquant l'email invalide.

### M4.8 Référentiel utilisé et audit

Créer une donnée qui référence `PCS` ou `ART-TEST` depuis une table métier, puis tenter sa suppression. La suppression doit être refusée ; la désactivation doit rester possible.

Modifier un article, un fournisseur et un entrepôt, puis consulter `/admin/audit`. Vérifier la présence de l'action, de l'entité, de l'identifiant, de l'utilisateur et des valeurs avant/après.

### M4.9 Vérifications automatisées M4

```bash
vendor/bin/phpunit -c phpunit.dist.xml tests/unit/ReferentielsConfigurationTest.php
php spark migrate:status
php spark db:table --show
```

Le test de base PostgreSQL doit ensuite couvrir concrètement les doublons, les contraintes, les suppressions référencées et les seeders.

## M5 — Stock

Avec `magasin@test.local` et `stock@test.local` : créer une entrée puis une sortie, vérifier le solde, le disponible et le CMUP. Tester sortie supérieure au stock, deux sorties simultanées, quarantaine et contre-passation. Un rôle sans permission doit obtenir `403`. Comparer le solde avec la somme des mouvements et exécuter `php spark stock:check`.

## M6 — Demande d'achat

Avec `demandeur@test.local` : créer une DA complète, vérifier le statut `BROUILLON`, soumettre, puis tenter une modification. Une DA incomplète doit être refusée. Avec `magasin@test.local`, tester dispatch total, dispatch partiel et transmission à l'achat. Vérifier visibilité limitée aux DA du demandeur.

## M7 — Offres fournisseurs

Avec `achat@test.local` : saisir trois offres liées à une DA, joindre une pro-forma et vérifier l'unicité fournisseur/DA. Tester le blocage avec moins de trois offres, la dérogation motivée, le comparateur et le refus d'un changement d'offre sans motif.

## M8 — Approbations

Tester les montants sous `500000`, entre `500000` et `2000000`, puis à partir de `2000000` Ar. Vérifier les niveaux SA, Finance et DG, la séparation des tâches, la délégation, le rejet sans motif et le retour pour correction.

## M9 — Bon de commande

Avec `achat@test.local` : générer un BC uniquement depuis une DA approuvée, vérifier la copie des prix, le taux TVA figé, l'envoi, le passage de la DA à `COMMANDE`, les tolérances de modification et les statuts de réception.

## M10 — Réception et qualité

Avec `magasin@test.local` : réceptionner totalement, partiellement, avec sur-livraison, rejet qualité et mise en quarantaine. Vérifier le stock accepté, le stock en quarantaine et les motifs obligatoires.

## M11 — Facture et rapprochement

Avec `finance@test.local` : saisir une facture conforme puis tester les écarts de quantité, prix et TVA. Vérifier le blocage et le rapprochement commande-réception-facture.

## M12 — Paiement

Avec `finance@test.local` : payer une facture conforme, tester le montant supérieur au dû, le paiement partiel, le compte financier obligatoire et l'interdiction de paiement par le saisisseur si la règle s'applique.

## M13 — Retour fournisseur

Tester retour accepté, retour en quarantaine, avoir associé à la facture et mise à jour du stock et des soldes fournisseurs.

## M14 à M16 — Ventes

Avec `commercial@test.local` : créer devis puis commande client, vérifier plafond de crédit, disponibilité et réservation. Livrer partiellement, facturer uniquement les quantités livrées, encaisser, puis tester retour client et avoir.

## M17 à M18 — Stock avancé et inventaire

Avec `stock@test.local` : transfert inter-entrepôts, rebut avec approbation, ajustement avec séparation des tâches, inventaire, écart positif/négatif et validation par le responsable.

## M19 à M20 — Notifications, tableaux de bord et exports

Vérifier les notifications au prochain acteur, les compteurs par rôle, les filtres par période/statut et les exports PDF/CSV. Vérifier qu'un utilisateur ne voit que les données de son périmètre.

## M21 — Tests transverses

Exécuter les parcours complets DA → offre → approbation → BC → réception → facture → paiement. Ajouter tests de concurrence sur numérotation, stock et réservation. Vérifier audit, historique des statuts, permissions et absence de doublons.

## M22 — Recette et déploiement

Rejouer les scénarios critiques sur une base vide, exécuter migrations `up` et `down`, restaurer une sauvegarde, vérifier la configuration `.env`, désactiver le mode debug, lancer toute la suite PHPUnit et archiver le procès-verbal de recette.

## Critères de validation

Un module est validé si :

- les scénarios nominaux et négatifs sont réussis ;
- les droits sont testés avec au moins un rôle autorisé et un rôle refusé ;
- les transitions interdites sont refusées ;
- l'audit et l'historique sont vérifiables ;
- les tests automatisés sont verts ;
- la migration `up` et `down` fonctionne ;
- les preuves de recette sont archivées.
