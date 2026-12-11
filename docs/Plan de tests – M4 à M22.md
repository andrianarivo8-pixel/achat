# Plan de tests M4 à M22

Plan court de recette. Pour chaque test : noter l'utilisateur, le résultat et une capture ou un identifiant.

## Préparation

Dans `achat-app` :

```bash
php spark migrate
php spark db:seed DatabaseSeeder
php spark migrate:status
vendor/bin/phpunit -c phpunit.dist.xml
```

URL : `http://localhost:8081/`. Compte initial : `admin@achat.local` / `Admin@Achat2026!`.

Créer dans `/admin/utilisateurs` :

| Compte | Rôle | Test |
|---|---|---|
| admin@test.local | ADMINISTRATEUR | administration |
| achat@test.local | SERVICE_ACHAT | référentiels, achats |
| magasin@test.local | MAGASINIER | stock, réception |
| stock@test.local | RESPONSABLE_STOCK | stock, inventaire |
| finance@test.local | FINANCE | budget, factures |
| dg@test.local | DG | arbitrages |
| commercial@test.local | COMMERCIAL | ventes |
| demandeur@test.local | DEMANDEUR | DA personnelles |

## M4 — Référentiels

### Accès

Avec Admin et Achat, ouvrir :

```text
/referentiels/articles
/referentiels/unites
/referentiels/taux-tva
/referentiels/centres-cout
/referentiels/entrepots
/referentiels/fournisseurs
/referentiels/clients
```

Avec Commercial, Magasinier et Responsable Stock : consultation autorisée, actions d'administration refusées (`403`).

### Données

Créer puis modifier, rechercher, désactiver et réactiver :

```text
Unité      : TEST / Unité de test
Centre     : CC-TEST / Centre de coût test
Entrepôt   : WH-TEST / Entrepôt test
Article    : ART-TEST / Article test / PCS / HORS_MP / stock 10 / TVA 20 %
Fournisseur: FOU-TEST / Fournisseur test / fournisseur@test.local
Client     : CLI-TEST / Client test / plafond 5000000
```

Une donnée utilisée ne doit pas être supprimable.

### Validations

- champs obligatoires manquants : refusés ;
- code dupliqué, même avec une autre casse : refusé ;
- TVA hors `0..100` ou dates incohérentes : refusée ;
- article négatif ou type invalide : refusé ;
- email invalide ou plafond négatif : refusé ;
- article désactivé : visible, mais absent des sélections actives.

### Import CSV

Dans Articles :

```csv
code;libelle;type;stock_minimum
CSV-001;Article valide;MP;5
CSV-002;Article valide 2;HORS_MP;10
CSV-001;Doublon;MP;2
```

Attendu : 2 importées et 1 erreur avec numéro de ligne. Refaire avec Fournisseurs et un email invalide.

### Contrôles

```bash
vendor/bin/phpunit -c phpunit.dist.xml tests/unit/ReferentielsConfigurationTest.php
php spark migrate:status
php spark db:table --show
```

Vérifier l'audit dans `/admin/audit` après création et modification.

## M5 — Stock

### Accès

Ouvrir avec Admin, Achat, Magasinier ou Responsable Stock :

```text
/stock
/stock/mouvements
```

La création est réservée aux rôles possédant `stock.sortie`.

### Entrée et CMUP

Avec Magasinier, article `ART-001`, entrepôt `DEP` :

1. Entrer `10` à `1000 Ar`.
2. Entrer `5` à `2000 Ar`.
3. Attendu : physique `15`, CMUP `1333,3333 Ar`.

### Sortie

Sortir `4` unités : physique `11`, disponible `11`.

Tenter `12` unités : `StockInsuffisant`, solde inchangé, aucun mouvement partiel.

### Réservation et quarantaine

Réserver `3` unités : physique `11`, réservé `3`, disponible `8`.

Mettre `5` unités en quarantaine : physique et disponible inchangés. Libérer `2` : physique `+2`, quarantaine `-2`.

### Immutabilité

Tenter `UPDATE` ou `DELETE` sur `mouvements_stock`. Attendu : refus PostgreSQL. Corriger uniquement par contre-passation.

### Concurrence

Sur un stock de `10`, lancer deux sorties simultanées de `7`. Attendu : une seule réussit, stock jamais négatif.

### Consultation et commande

Dans `/stock`, filtrer par article et entrepôt. Dans `/stock/mouvements`, filtrer par type et vérifier origine, utilisateur et date.

```bash
php spark stock:check
vendor/bin/phpunit -c phpunit.dist.xml tests/feature/StockTest.php
```

Attendu : cohérence solde = somme des mouvements.

## M6 — Demandes d'achat

Pages : `/achats/demandes`, `/achats/demandes/nouveau`, `/achats/demandes/stock`.

Avec Demandeur : créer une DA brouillon avec centre, justification et ligne ; modifier puis soumettre. Attendu : numéro `DA-année-xxxx`, statut `SOUMIS`. Tester sans centre, justification ou ligne : refus. Modifier après soumission : refus. Annuler avec motif : `ANNULEE`. Vérifier que le demandeur ne voit que ses DA.

Avec Magasinier : ouvrir `/achats/demandes/stock`, vérifier le disponible, dispatcher tout le stock (`SERVIE`), dispatcher partiellement (reliquat conservé), tester le stock insuffisant et transmettre au Service Achat.

Avec un rôle sans permission : accès et actions refusés (`403`). Vérifier historique et audit après soumission, dispatch et annulation.

## M7 — Offres fournisseurs

Depuis la fiche DA, cliquer **Offres fournisseurs**. Avec Achat : saisir une offre avec fournisseur, lignes, prix, délai et pro-forma. Un même fournisseur ne peut être saisi deux fois pour la même DA.

Saisir trois offres puis vérifier le comparateur : total HT, écart, délai, offre la moins chère proposée. Choisir une autre offre sans motif : refus. Avec moins de trois offres : choix bloqué jusqu'à dérogation motivée approuvée par Finance ou DG.

Vérifier disponibilité, offres retenue/écartée et drapeau arbitrage DG. Cas de référence : 100 × 10 000 Ar contre 100 × 9 500 Ar avec délai plus long.

## M8 — Approbation

Depuis le comparateur, avec **Service Achat**, cliquer **Lancer l’approbation**. Tester `< 500 000`, `500 000–1 999 999` et `≥ 2 000 000` Ar : les étapes SA, Finance puis DG apparaissent selon le montant.

Avec **Finance**, choisir la priorité disponibilité ou paiement. Avec **DG**, traiter l’arbitrage. Vérifier : créateur interdit, délégation acceptée, rejet/retour avec motif obligatoire, historique et notifications.

## M9 — Bon de commande

Compte **DEMANDEUR** : ouvrir une DA non approuvée. Résultat attendu : le bouton **Créer le BC** n’apparaît pas et toute tentative est refusée.

Compte **SERVICE_ACHAT** : ouvrir une DA approuvée avec une offre retenue, cliquer **Créer le BC**, choisir une direction ou un entrepôt, puis enregistrer. Résultat attendu : BC `BROUILLON`, numéro `BC-année-xxxx`, fournisseur et prix copiés de l’offre retenue.

Sur le BC brouillon, cliquer **Envoyer**. Résultat attendu : BC `ENVOYE` et DA `COMMANDE`. Cliquer **Exporter / imprimer PDF** : la fenêtre d’impression du navigateur s’ouvre avec les lignes et reliquats.

Annuler un BC brouillon ou envoyé avec **SERVICE_ACHAT** et un motif. Résultat attendu : BC `ANNULE`. Après une réception acceptée, l’annulation est refusée. Cliquer **Recalculer le statut** : aucune réception → `ENVOYE`, réception partielle → `PARTIELLEMENT_RECU`, quantité entièrement acceptée → `RECU`.

Compte **FINANCE** ou **DG** : menu **Achats → Bons de commande**. Résultat attendu : consultation autorisée, création et envoi non disponibles.

## M10 — Réception

Compte **MAGASINIER** : menu **Achats → Réceptions fournisseur**. Sur un BC `ENVOYE`, cliquer **Nouvelle réception**, saisir le BL puis les quantités reçues, acceptées et refusées.

Cas nominal : BC 100, reçu 60 dont 5 refusés avec motif. Résultat attendu : réception brouillon puis validée, stock augmenté de 55 seulement, refus 5 tracés, reliquat BC 45 et statut `PARTIELLEMENT_RECU`.

Saisir une quantité acceptée supérieure au reliquat ou à la tolérance de sur-livraison. Résultat attendu : validation refusée, aucun mouvement créé. Saisir accepté + refusé différent du reçu. Résultat attendu : enregistrement refusé.

Cliquer deux fois sur **Valider la réception**. Résultat attendu : un seul mouvement d’entrée et un seul cumul accepté. Après validation, modifier est impossible ; utiliser **Contre-passer** avec un motif. Résultat attendu : mouvement inverse et correction tracée.

Compte **DEMANDEUR** ou **FINANCE** : tenter d’ouvrir la saisie. Résultat attendu : accès refusé. Compte **MAGASINIER** : imprimer le bon de réception depuis la fiche.

## M11 — Facture fournisseur

Compte **SERVICE_ACHAT** : menu **Achats → Factures fournisseurs**, choisir un BC avec quantité acceptée, puis saisir la facture. Pour 55 × 10 000 Ar à 20 % : résultat attendu HT `550 000 Ar`, TVA `110 000 Ar`, TTC `660 000 Ar`.

Facturer 60 alors que 55 sont acceptées. Résultat attendu : facture `BLOQUEE`, écart affiché et aucune validation possible sans Finance. Saisir un prix hors tolérance : même résultat. Saisir le même numéro pour le même fournisseur : doublon refusé.

Compte **FINANCE** : ouvrir une facture bloquée, saisir un motif et cliquer **Débloquer**. Résultat attendu : facture `VALIDEE`. Sans motif : refus. Compte **SERVICE_ACHAT** ou **MAGASINIER** : déblocage refusé.

Avec Finance, cliquer **Mettre à payer**. Résultat attendu : statut `A_PAYER`. Une facture sans quantité acceptée ne peut pas être saisie.

## M12 — Paiement

Compte **FINANCE** : menu **Achats → Paiements fournisseurs**. Sélectionner une facture `A_PAYER` et saisir un montant.

Paiement partiel : résultat attendu facture `PARTIELLEMENT_PAYEE`, solde diminué. Paiement couvrant deux factures du même fournisseur : résultat attendu deux affectations enregistrées et statuts recalculés séparément.

Montant affecté supérieur au paiement ou au solde d’une facture : résultat attendu refus. Le reliquat non affecté est conservé comme montant disponible du paiement ; aucun dépassement de facture n’est autorisé.

Compte **SERVICE_ACHAT** ou **DEMANDEUR** : menu Paiements inaccessible. L’utilisateur qui a saisi la facture ne peut pas la payer. Depuis l’historique Finance, cliquer **Contre-passer** avec un motif : résultat attendu paiement inverse, facture recalculée et trace conservée.

## M13 — Retour fournisseur

Compte **MAGASINIER** ou **SERVICE_ACHAT** : menu **Achats → Retours fournisseurs**. Choisir une réception `VALIDEE`, sélectionner une ligne et saisir une quantité retournée.

Retour de 5 sur 55 acceptées : enregistrer puis valider. Résultat attendu : stock diminué de 5, cumul accepté BC diminué de 5 et une sortie liée au retour créée.

Retour supérieur à la quantité acceptée non encore retournée : résultat attendu refus, aucun mouvement de stock. Valider deux fois le même retour : un seul mouvement est créé.

Choisir une facture et valider le retour. Résultat attendu : un avoir fournisseur est créé et le montant est traçable sur la facture. La quarantaine et la libération qualité séparée restent à tester après l’extension qualité M10.6.

## M14 à M16 — Ventes

Compte **COMMERCIAL** : menu **Ventes → Nouveau devis**, choisir un client, une validité et une ligne. Résultat attendu : devis `BROUILLON` avec HT, TVA et TTC calculés.

Cliquer **Envoyer**, puis **Accepter**. Résultat attendu : `ENVOYE`, puis `ACCEPTE`. Un devis expiré passe `EXPIRE` et ne peut pas devenir une commande.

Remise supérieure au seuil : résultat attendu envoi bloqué jusqu’à l’approbation commerciale. Plafond client dépassé : résultat attendu blocage crédit ; seul **FINANCE** peut débloquer avec motif.

Après acceptation, cliquer **Créer la commande**. Résultat attendu : commande client créée avec les lignes, prix et TVA copiés. Imprimer le devis depuis sa fiche.

Pour M15, avec **COMMERCIAL**, menu **Ventes → Préparation / livraisons**. Sur une commande `CONFIRMEE`, choisir un entrepôt et cliquer **Réserver**. Résultat attendu : statut `RESERVEE`, stock réservé augmenté et disponible diminué.

Deux commandes concurrentes ne peuvent pas réserver plus que `physique − réservé`. Créer une livraison, saisir une quantité partielle puis valider. Résultat attendu : sortie stock, réservation réduite et commande `PARTIELLEMENT_LIVREE`; la dernière livraison donne `LIVREE`.

Valider deux fois la même livraison : un seul mouvement de sortie. Annuler une commande réservée : réservation libérée et statut `ANNULEE`.

Pour M16, avec **COMMERCIAL**, menu **Ventes → Facturation / encaissements**. Créer une facture depuis une commande livrée. Résultat attendu : seules les quantités livrées sont facturées ; une seconde facture ne reprend que le reliquat livré.

Avec **FINANCE**, affecter un encaissement partiel. Résultat attendu : facture `PARTIELLEMENT_PAYEE`, puis `SOLDEE` après le solde. Affectation supérieure au solde : refus.

Créer un retour client inférieur ou égal au livré. Résultat attendu : entrée de stock et avoir client. Retour supérieur au livré : refus. Annuler une facture : avoir créé et facture `ANNULEE`, sans suppression.

Avec Commercial : devis, commande, plafond, réservation, livraison partielle, facture sur livré, encaissement, retour et avoir.

## M17 — Transferts, rebuts, ajustements

Compte **MAGASINIER** ou **RESPONSABLE_STOCK**, menu **Stock → Opérations (transferts, rebuts)**.

- Créer un transfert entre deux entrepôts, puis cliquer **Expédier** : statut `EN_TRANSIT`, sortie au dépôt source.
- Sans réceptionner : le transfert reste `EN_TRANSIT`. Cliquer **Réceptionner** : statut `RECU`, entrée au dépôt destination. Après 24 h, le badge d’alerte apparaît.
- Avec **RESPONSABLE_STOCK**, créer un rebut avec motif : `BROUILLON`, aucun mouvement avant approbation. Sans motif : refus.
- Faire approuver par un autre **RESPONSABLE_STOCK** : statut `APPROUVE`, sortie de stock et mouvement tracé. Le créateur ne peut pas s’auto-approuver.
- Créer un ajustement avec écart et motif : attente d’approbation. Sans motif ou écart nul : refus. Sans approbation : aucun mouvement.
- Approuver l’ajustement avec un autre responsable : statut `APPROUVE`, entrée si écart positif, sortie si écart négatif.
- Tester **Quarantaine** : mise en quarantaine, libération et rejet créent les mouvements correspondants.

Résultat attendu : droits respectés, statuts cohérents, stock et historique mis à jour une seule fois.

## M18 — Inventaire

Avec **MAGASINIER**, menu **Stock → Inventaires** : ouvrir une session pour un entrepôt, cliquer **Compter**, saisir une quantité. Résultat : le théorique n’est pas visible.

- Cliquer **Calculer les écarts** : écart = compté − théorique, valeur calculée avec le CMUP.
- Avec un autre **RESPONSABLE_STOCK**, cliquer **Approuver / clôturer** : un seul mouvement correctif est créé par écart, puis la session devient `CLOTUREE`.
- Si le compteur tente d’approuver : refus. Après clôture, toute nouvelle saisie ou approbation : refus.

Résultat attendu : stock, écarts, mouvements et historique restent cohérents.

## M19 — Notifications et tableau de bord

Après connexion, vérifier le badge **Notifications** et le **Tableau de bord**.

- Soumettre une DA avec **DEMANDEUR** : le rôle qui doit traiter l’étape reçoit une notification.
- Avec **SERVICE_ACHAT**, traiter une approbation : le demandeur reçoit une notification de décision.
- Avec **MAGASINIER**, expédier un transfert : le **RESPONSABLE_STOCK** reçoit l’alerte de transit.
- Ouvrir ou rapprocher un inventaire : le **RESPONSABLE_STOCK** reçoit une notification d’action.
- Cliquer **Marquer lue** : le badge diminue, la notification reste dans l’historique.
- Mettre un article sous son minimum : le tableau de bord affiche l’entrepôt, le stock et le minimum.
- Recharger ou répéter une transition : aucune notification identique non lue en double.

Résultat attendu : notification destinée au bon rôle, dédoublonnée et tableau de bord cohérent.

## M20 — États et exports

Après connexion, ouvrir **États / exports** dans le menu.

- Choisir **Stock valorisé** : la valeur affichée = quantité physique × CMUP.
- Choisir **DA**, **BC**, **Factures fournisseurs**, **Ventes clients** ou **Mouvements** : la liste correspond aux données présentes.
- Cliquer **Exporter CSV** : le fichier s’ouvre avec un séparateur `;` et les mêmes lignes que l’écran.
- Cliquer **Imprimer / PDF** puis choisir « Enregistrer au format PDF » : l’état visible est exporté.
- Avec plusieurs rôles : seules les données autorisées par les écrans déjà accessibles sont exportées.

Résultat attendu : aucune ligne inventée, colonnes cohérentes et total du stock valorisé égal au total des soldes.

## M21 — Transverse

Les tests M21 se font sur une base de test dédiée, avec les comptes `DEMANDEUR`, `SERVICE_ACHAT`, `MAGASINIER`, `RESPONSABLE_STOCK`, `FINANCE`, `DG` et `COMMERCIAL`.

- Accès : tester chaque rôle sur les menus et actions sensibles. Un rôle sans permission reçoit `403`; le bouton absent ne remplace pas le contrôle serveur.
- Sécurité : tester CSRF, valeurs XSS dans les libellés, paramètres invalides et accès à l’identifiant d’un autre document. Résultat : refus ou échappement, aucune donnée étrangère.
- Intégrité : tenter de modifier ou supprimer un audit, un historique ou un mouvement. Résultat : refus PostgreSQL; utiliser une contre-passation.
- Cohérence : vérifier `solde stock = somme des mouvements`, `facture = somme des lignes`, `solde facture = total − affectations`.
- Concurrence : deux validations d’une réception, deux sorties du même stock, deux réservations du dernier stock et deux numérotations simultanées. Résultat : une seule opération valide quand la ressource est unique, stock jamais négatif, numéros distincts.
- Flux A à M : rejouer les scénarios achat, stock, ventes, retours, transfert et inventaire; contrôler document source, historique, audit et mouvements.
- Charge : charger 10 000 articles et 50 000 mouvements; vérifier les index avec `EXPLAIN` et un temps cible inférieur à 2 secondes.

Résultat attendu : aucun doublon métier, aucune fuite de données, aucun stock négatif et aucune incohérence comptable.

## M22 — Recette

Avec un responsable de chaque rôle, signer la recette des flux A à M et noter les anomalies bloquantes ou majeures.

- Sur une base de recette vide : exécuter les migrations, les seeders de base puis vérifier connexion, rôles, TVA, séquences et paramètres.
- Tester `migrate:status`, la configuration `.env`, `CI_ENVIRONMENT=production`, `app.baseURL`, HTTPS et le répertoire public.
- Faire une sauvegarde PostgreSQL, restaurer sur une base distincte et vérifier les tables, rôles et données.
- Exécuter `vendor/bin/phpunit -c phpunit.dist.xml`; l’absence de pilote de couverture est un avertissement, pas un échec fonctionnel.
- Vérifier rotation des logs, accès à `writable/`, surveillance des erreurs et procédure de retour arrière.

Résultat attendu : aucune anomalie bloquante, sauvegarde restaurée avec succès, recette signée et version prête à être figée.

## Validation

Un module est validé si les cas nominaux et négatifs passent, les droits et l'audit sont vérifiés, les migrations fonctionnent et les tests automatisés sont verts.
