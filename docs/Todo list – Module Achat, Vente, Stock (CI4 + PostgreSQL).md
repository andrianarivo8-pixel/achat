# Todo list – Module Achat · Vente · Stock

CodeIgniter 4 + PostgreSQL · de l'initialisation aux tests de flux · 10 décembre 2026

**Comment lire cette liste.** Chaque module est petit et livrable seul. Les modules sont ordonnés par dépendance : ne pas commencer un module tant que ceux dont il dépend ne sont pas terminés. Dans chaque module : ☐ = tâche à cocher. Convention de tâche type : **BD** (migration), **MOD** (model/entity), **SVC** (service métier), **CTL** (controller + route + filter), **VUE** (écran), **TST** (tests).

**Définition de « terminé » (DoD) pour chaque module :** (DoD = Definition of Done - à faire après chaque module)

- ☐ Migration exécutable en up et en down sans erreur
- ☐ Règles de gestion (RG) du cahier des charges implémentées dans le Service, pas dans le Controller
- ☐ Transition d'état refusée si non autorisée (test négatif écrit)
- ☐ Droits vérifiés par rôle (test avec un rôle non autorisé)
- ☐ Historique de statut et audit alimentés
- ☐ Tests automatisés verts
- ☐ Code relu, commit propre, branche fusionnée

## Vue d'ensemble et ordre des modules

| # | Module | Dépend de |
| --- | --- | --- |
| M0 | Préparation et conventions | – |
| M1 | Initialisation technique CI4 + PostgreSQL | M0 |
| M2 | Authentification, rôles, permissions | M1 |
| M3 | Transverse : audit, historique, numérotation, paramètres, pièces jointes | M2 |
| M4 | Référentiels | M3 |
| M5 | Stock : mouvements et soldes | M4 |
| M6 | Achats 1 : demande d'achat (DA) | M4, M5 |
| M7 | Achats 2 : consultation et offres fournisseurs | M6 |
| M8 | Achats 3 : approbation (circuit et seuils) | M7 |
| M9 | Achats 4 : bon de commande (BC) | M8 |
| M10 | Achats 5 : réception et contrôle qualité | M9, M5 |
| M11 | Achats 6 : facture fournisseur et rapprochement à 3 pièces | M10 |
| M12 | Achats 7 : paiement fournisseur | M11 |
| M13 | Achats 8 : retour fournisseur et avoir | M10, M11 |
| M14 | Ventes 1 : devis et commande client | M4, M5 |
| M15 | Ventes 2 : réservation et livraison | M14 |
| M16 | Ventes 3 : facture, encaissement, retour client, avoir | M15 |
| M17 | Stock 2 : transferts, rebuts, ajustements | M5 |
| M18 | Inventaire | M17 |
| M19 | Notifications et tableaux de bord | M6 à M18 |
| M20 | États et exports | M19 |
| M21 | Tests transverses, concurrence et flux de bout en bout | tous |
| M22 | Recette, déploiement, documentation | M21 |

## M0 – Préparation et conventions

- [x] M0.1 Relire le cahier des charges et lister les points à valider (seuils, tolérances, CMUP/FIFO, quarantaine, lots)

- [x] M0.2 Décisions V1 validées le 10/12/2026 : seuils HT en Ar (Service Achat < 500 000 ; Achat + Finance de 500 000 à < 2 000 000 ; Achat + Finance + DG dès 2 000 000), quantité facturée tolérée de 0 à 2 % au-dessus de l'accepté, prix facture/BC paramétrable dans la plage ±2 à ±5 %, sur-livraison 0 % par défaut, délai paramétrable entre 7 et 15 jours. Les valeurs opérationnelles exactes de prix et délai restent à configurer.
    - [x] M0.2a Facturation vente sur quantités livrées (partiel autorisé, reliquat sur le commandé non livré).
    - [x] M0.2b CMUP par article et entrepôt en V1 ; FIFO reporté en extension.
    - [x] M0.2c Quarantaine activée en V1 ; quantités indisponibles jusqu'à libération ou rejet avec motif.
    - [x] M0.2d Lots et péremption reportés en V2 ; 1 société en V1 ; multi-entrepôts activé.
    - [x] M0.2e Devise unique Ariary ; TVA paramétrable à 20 % par défaut (0 %, 5 %, 10 % également possibles), taux figé sur chaque document à sa création.

- [x] M0.3 Créer le dépôt Git ; définir les branches (`main`, `develop`, `feature/Mx-nom`) et la convention de commits

- [x] M0.4 Définir les conventions de nommage : tables en snake_case au pluriel français, statuts en MAJUSCULES, colonnes `cree_le`, `modifie_le`, `cree_par`

- [x] M0.5 Définir le dictionnaire des statuts et des transitions autorisées (copie de la section 6 du cahier des charges, en tableau exploitable par le code)

☐ M0.6 Dessiner le MCD/MLD global (diagramme entités-relations) et le faire valider

## M1 – Initialisation technique

- [x] M1.1 Installer PHP 8.2+, Composer, PostgreSQL 15+, extensions `pdo_pgsql`, `intl`, `mbstring`

- [x] M1.2 Créer le projet CodeIgniter 4 via Composer

- [x] M1.3 Configurer `.env` (environnement, base de données, `baseURL`, clé de chiffrement) et ajouter `.env` au `.gitignore`

- [x] M1.4 Créer la base PostgreSQL, un utilisateur applicatif aux droits limités et un utilisateur de migration

- [x] M1.5 Tester la connexion (`php spark db:table` ou migration vide)

- [x] M1.6 Organiser les dossiers : `app/Services`, `app/Entities`, `app/Models`, `app/Filters`, `app/Libraries`, `app/Views/<domaine>`

- [x] M1.7 Créer un layout de base (en-tête, menu par rôle, zone de messages, pied de page) avec Bootstrap

- [x] M1.8 Configurer la locale française, le fuseau horaire (Indian/Antananarivo), les formats de date et de montant (Ar sans décimale à l'affichage)

- [x] M1.9 Créer une classe de base `BaseService` qui gère transaction, exceptions métier et retour uniforme

- [x] M1.10 Créer les exceptions métier (`TransitionInterdite`, `StockInsuffisant`, `DroitRefuse`, `DoublonDetecte`)

- [x] M1.11 Mettre en place la gestion d'erreurs : page d'erreur propre, logs applicatifs

- [x] M1.12 Installer PHPUnit, configurer une base de test PostgreSQL séparée et une commande de remise à zéro

## M2 – Authentification, rôles, permissions

- [x] M2.1 BD : tables `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `departments`

- [x] M2.2 Installer et configurer CodeIgniter Shield (ou authentification maison), politique de mot de passe, expiration de session

- [x] M2.3 Seeder : 8 rôles (Demandeur, Magasinier, Service Achat, Finance, DG, Commercial, Responsable stock, Administrateur) et leurs permissions

- [x] M2.4 Créer le filter `PermissionFilter` appliqué par groupe de routes

- [x] M2.5 Créer un service `AuthorizationService::can($user, $permission, $document)` réutilisable dans les Services

- [x] M2.6 Implémenter la règle de séparation des tâches : interdiction d'approuver un document qu'on a créé

- [x] M2.7 VUE : connexion, déconnexion, changement de mot de passe, page « accès refusé »

- [x] M2.8 VUE admin : liste des utilisateurs, création, désactivation, affectation des rôles et du département

- [x] M2.9 Gérer la délégation temporaire d'approbation (table `delegations`, dates de début et de fin)

- [x] M2.10 TST : un rôle sans droit reçoit un refus sur chaque route sensible ; un compte désactivé ne peut plus se connecter

## M3 – Transverse : audit, historique, numérotation, paramètres

- [x] M3.1 BD : `audit_logs`, `status_history`, `approvals`, `attachments`, `number_sequences`, `settings`

- [x] M3.2 Créer `AuditService::log($action, $entite, $id, $avant, $apres, $motif)` (utilisateur, IP, horodatage)

- [x] M3.3 Créer `StatusService::transition($document, $nouveauStatut, $motif)` qui vérifie le tableau des transitions, écrit l'historique et lève `TransitionInterdite` sinon

- [x] M3.4 Brancher les événements de modèle CI4 pour auditer création et modification des entités sensibles

- [x] M3.5 Trigger PostgreSQL ou droits restreints : interdire `UPDATE` et `DELETE` sur `audit_logs`, `status_history`

- [x] M3.6 Créer `NumberingService` basé sur séquences PostgreSQL par type et par année (`DA-2026-0001`, `BC-2026-0001`, `FA-…`) sans doublon en concurrence

- [x] M3.7 Créer `SettingsService` (lecture avec cache, modification tracée) pour seuils d'approbation HT en Ar, tolérances de prix/quantité/délai, sur-livraison (0 % par défaut), TVA par défaut (20 %), devise unique Ar

- [x] M3.8 Gérer les pièces jointes : upload sécurisé (types et taille autorisés), stockage hors dossier public, rattachement à un document

- [x] M3.9 VUE : composant réutilisable « historique du document » et « documents liés »

- [x] M3.10 VUE admin : écran de paramétrage (seuils, tolérances) et consultation du journal d'audit avec filtres

- [x] M3.11 TST : transition interdite refusée ; deux demandes simultanées de numéro ne produisent jamais le même numéro

## M4 – Référentiels

- [x] M4.1 BD + MOD : `units` (unités de mesure), `tax_rates` (avec dates de validité), `cost_centers`, `warehouses`

- [x] M4.2 BD + MOD : `items` (code unique, désignation, unité, type matière première / hors matière première, stock minimum, taux de TVA, actif)

- [x] M4.3 BD + MOD : `suppliers` (coordonnées, conditions de paiement, statut actif)

- [x] M4.4 BD + MOD : `customers` (coordonnées, plafond de crédit optionnel)

- [x] M4.5 CTL + VUE : CRUD de chaque référentiel avec recherche, pagination, activation/désactivation (jamais de suppression si utilisé)

- [x] M4.6 Règle : un article désactivé n'est plus proposé sur les nouveaux documents mais reste visible dans l'historique

- [x] M4.7 Import CSV des articles et fournisseurs avec rapport d'erreurs ligne par ligne

- [x] M4.8 Seeder de démonstration : 3 entrepôts, 20 articles, 5 fournisseurs, 5 clients, taux TVA 0 %, 5 %, 10 %, 20 % (20 % par défaut)

- [x] M4.9 TST : unicité du code article, désactivation d'un article utilisé, validation des champs obligatoires

## M5 – Stock : mouvements et soldes

[x] M5.1 BD : `stock_movements` (type, article, entrepôt, quantité signée, coût unitaire, document d'origine type + id, utilisateur, date), `stock_balances` (article, entrepôt, physique, réservé, quarantaine)

[x] M5.2 Contraintes : quantités et coûts valides, `CHECK` stock physique ≥ 0, droits sans `UPDATE`/`DELETE` sur `stock_movements`

[x] M5.3 SVC `StockService::enregistrerMouvement()` : verrouille la ligne de solde (`FOR UPDATE`), insère le mouvement, met à jour le solde, dans une transaction

[x] M5.4 SVC calcul du coût moyen pondéré (CMUP) à chaque entrée, par article et entrepôt ; stocker la valeur du stock (FIFO non activé en V1)

[x] M5.5 SVC `StockService::disponible($article, $entrepot)` = physique − réservé (hors quarantaine)

[x] M5.6 Gérer le refus de sortie si stock insuffisant (`StockInsuffisant`), sauf paramètre explicite d'autorisation du négatif

[x] M5.7 SVC contre-passation : créer le mouvement inverse lié au mouvement d'origine pour corriger une erreur

[x] M5.8 CTL + VUE : consultation des soldes par article et entrepôt, historique des mouvements filtrable (document d'origine cliquable)

[x] M5.9 Commande de vérification `spark stock:check` : le solde doit égaler la somme des mouvements

☐ M5.10 TST : entrée puis sortie, stock négatif refusé, deux sorties simultanées, cohérence solde = somme des mouvements

## M6 – Achats 1 : demande d'achat (DA)

[x] M6.1 BD + MOD : `purchase_requests` (numéro, demandeur, département, centre de coût, date souhaitée, justification, direction réceptionnaire, statut) et `purchase_request_lines` (article ou libellé libre, quantité, unité)

[x] M6.2 SVC création et modification d'une DA en BROUILLON uniquement

[x] M6.3 SVC validation avant soumission (RG-A1) : centre de coût, quantité > 0, justification, au moins une ligne

[x] M6.4 SVC soumission : BROUILLON → SOUMIS, numéro attribué, notification au magasinier

[x] M6.5 SVC consultation du stock par le magasinier : afficher le disponible pour chaque ligne

[x] M6.6 SVC dispatch interne (RG-A2) : si stock suffisant, sortie de stock vers l'utilisateur liée à la DA, et la DA est close sans achat

[x] M6.7 SVC dispatch partiel : la partie en stock est servie, le reste continue vers l'achat

[x] M6.8 SVC annulation de DA avant COMMANDE avec motif

[x] M6.9 VUE : « Mes DA », formulaire de DA (ajout/suppression de lignes), fiche DA avec historique

[x] M6.10 VUE magasinier : liste « DA à vérifier en stock » avec bouton Dispatcher / Transmettre au Service Achat

[x] M6.11 TST : DA incomplète refusée ; DA soumise non modifiable ; dispatch crée bien une sortie de stock tracée ; un demandeur ne voit que ses DA

## M7 – Achats 2 : consultation et offres fournisseurs

[x] M7.1 BD + MOD : `supplier_quotes` (DA liée, fournisseur, prix, délai de livraison, conditions de paiement, pro-forma joint, statut) et `supplier_quote_lines`

[x] M7.2 SVC saisie d'une offre avec pièce jointe pro-forma ; une seule offre par fournisseur et par DA

[x] M7.3 SVC contrôle du minimum de 3 offres (RG-A3) ; sinon bloquer le passage à l'approbation sauf dérogation motivée

[x] M7.4 SVC dérogation « moins de 3 offres » : demande motivée, approbation Finance ou DG

[x] M7.5 SVC comparateur : prix total, écart avec la moins chère, meilleur délai, conditions de paiement

[x] M7.6 SVC proposition automatique de l'offre la moins chère (RG-A4) ; choix d'une autre offre = motif obligatoire

[x] M7.7 SVC calcul des écarts de prix et de délai par rapport aux seuils (RG-A5) ; marquer « arbitrage DG requis »

[x] M7.8 SVC validation de disponibilité avec le demandeur (Service Achat confirme)

[x] M7.9 VUE : écran comparateur des offres (tableau côte à côte, offre proposée mise en évidence, écarts colorés)

[x] M7.10 TST : exemple 100 unités à 10 000 Ar contre 9 500 Ar avec délai plus long ; offre unique sans dérogation refusée ; changement de choix sans motif refusé

## M8 – Achats 3 : approbation

[x] M8.1 BD + MOD : `approval_thresholds` (montant min/max, niveaux requis) et utilisation de `approvals`

[x] M8.2 SVC moteur de circuit : déterminer les niveaux requis selon le montant de l'offre retenue (RG-A7) : SA, puis Finance, puis DG si nécessaire

[x] M8.3 SVC confirmation budgétaire par Finance (RG-A6) avec saisie de la priorité disponibilité/paiement

[x] M8.4 SVC arbitrage DG (médiateur) quand le seuil d'écart est dépassé ou en cas de désaccord

[x] M8.5 SVC décision APPROUVE ou REJETEE avec motif obligatoire pour le rejet (RG-A8) ; retour pour correction possible

[x] M8.6 SVC application de la séparation des tâches et de la délégation

[x] M8.7 VUE : écran « À traiter » par rôle (documents en attente de ma décision), fiche d'approbation avec historique des décisions

[x] M8.8 Notifications : alerte au prochain approbateur, au demandeur en cas de décision

[x] M8.9 TST : montant faible n'exige pas la DG ; montant élevé l'exige ; auto-approbation refusée ; rejet sans motif refusé ; délégation fonctionnelle

## M9 – Achats 4 : bon de commande (BC)

[x] M9.1 BD + MOD : `purchase_orders` (numéro, fournisseur, DA liée, direction/entrepôt réceptionnaire, conditions, statut) et `purchase_order_lines` (prix, quantité commandée, taux de TVA figé, quantité cumulée acceptée)

[x] M9.2 SVC génération du BC à partir des lignes de DA approuvées uniquement (RG-A9) ; copie des prix de l'offre retenue

[x] M9.3 SVC choix de la direction ou de l'entrepôt réceptionnaire

[x] M9.4 SVC passage BROUILLON → ENVOYE ; DA passe à COMMANDE

[x] M9.5 SVC modification d'un BC : si prix ou quantité hors tolérance, retour en approbation

[x] M9.6 SVC annulation (seulement si aucune réception) et clôture manuelle du reliquat avec motif

[x] M9.7 SVC calcul automatique du statut : PARTIELLEMENT\_RECU, RECU, CLOTURE selon les réceptions

[x] M9.8 VUE : liste et fiche BC avec avancement des réceptions et reliquats ; impression PDF du BC

[x] M9.9 TST : BC impossible depuis une DA non approuvée ; annulation refusée après réception ; statut recalculé après chaque réception

## M10 – Achats 5 : réception et contrôle qualité

[x] M10.1 BD + MOD : `goods_receipts` (BC, bon de livraison fournisseur, date, magasinier, statut), `receipt_lines` (réf. `purchase_order_line`, `qty_received`, `qty_accepted`, `qty_rejected`, motif de refus), `quality_rejections`

[x] M10.2 Contraintes : `qty_accepted + qty_rejected = qty_received` ; cumul accepté ≤ commandé (+ tolérance de sur-livraison)

[x] M10.3 SVC saisie de réception en BROUILLON (comparer BC, BL fournisseur, quantités physiques)

[x] M10.4 SVC validation de réception (irréversible) : une transaction qui verrouille la réception, crée les mouvements d'entrée pour la quantité acceptée seulement, met à jour le CMUP et le cumul du BC

[x] M10.5 Idempotence (RG-R5) : un second clic ou une requête simultanée ne crée aucun second mouvement (contrainte d'unicité + vérification de statut sous verrou)

☐ M10.6 SVC quarantaine activée en V1 : quantités en contrôle qualité indisponibles ; libération ou rejet après contrôle avec motif, retour fournisseur si rejet (à compléter avec la libération qualité séparée)

[x] M10.7 SVC calcul et affichage du reliquat (RG-R4) ; clôture du reliquat motivée

[x] M10.8 SVC correction d'une réception validée par contre-passation, jamais par modification

[x] M10.9 VUE : écran de réception ligne par ligne (reçu / accepté / refusé), impression du bon de réception

[x] M10.10 TST : exemple BC 100, reçu 60 dont 5 refusés → stock +55, reliquat 45 ; sur-livraison refusée ; double validation ne double pas le stock ; réception sans droit refusée

## M11 – Achats 6 : facture fournisseur et rapprochement à 3 pièces

[x] M11.1 BD + MOD : `supplier_invoices` (fournisseur, numéro fournisseur, dates, HT, TVA, TTC, statut), `supplier_invoice_lines` (réf. ligne de BC, quantité, prix, taux de TVA figé), `invoice_matches`

[x] M11.2 SVC saisie de facture ; unicité `(fournisseur, numéro de facture)` (RG-F4) et alerte sur doublon probable (même montant, même date)

[x] M11.3 SVC calcul HT, TVA, TTC par ligne avec arrondis cohérents (RG-F5)

[x] M11.4 SVC suivi des quantités déjà facturées par ligne de BC

[x] M11.5 SVC rapprochement à 3 pièces ligne par ligne (RG-F1) : quantité facturée comparée au cumul accepté − déjà facturé avec tolérance paramétrable de 0 à 2 % ; prix comparé au BC avec tolérance paramétrable de ±2 à ±5 %

[x] M11.6 SVC tolérances (RG-F2) : hors seuil → statut BLOQUEE avec détail des écarts ; exemple 55 acceptées / facture de 60 → 5 bloquées

[x] M11.7 SVC déblocage réservé à Finance (RG-F3) : exception motivée, ou demande d'avoir au fournisseur, ou rejet de la facture

[x] M11.8 SVC interdire la facturation tant qu'aucune quantité acceptée n'existe

[x] M11.9 SVC validation : VALIDEE → A\_PAYER (validation distincte du règlement, RG-F8)

[x] M11.10 VUE : saisie de facture, écran de rapprochement (BC / réception / facture côte à côte, écarts affichés), liste des factures bloquées

[x] M11.11 TST : 55 × 10 000 = 550 000 HT, 110 000 TVA, 660 000 TTC ; facture de 60 sur 55 bloquée ; doublon refusé ; utilisateur non Finance ne peut pas débloquer

## M12 – Achats 7 : paiement fournisseur

[x] M12.1 BD + MOD : `payments` (fournisseur, montant, mode, référence, date) et `payment_allocations` (paiement ↔ facture, montant affecté)

[x] M12.2 SVC enregistrement d'un paiement avec affectation à une ou plusieurs factures (RG-F7)

[x] M12.3 SVC contrôles : total affecté ≤ montant payé ; affectation ≤ solde de la facture ; facture non bloquée

[x] M12.4 SVC mise à jour automatique du statut : PARTIELLEMENT\_PAYEE puis SOLDEE

[x] M12.5 SVC gestion du trop-perçu : montant non affecté conservé, dépassement de facture refusé

[x] M12.6 Séparation des tâches : celui qui a saisi la facture ne peut pas la payer

[x] M12.7 VUE : écran de paiement avec factures dues, répartition manuelle et historique des paiements

[x] M12.8 TST : paiement partiel, paiement couvrant deux factures, trop-perçu, annulation d'un paiement par contre-passation

## M13 – Achats 8 : retour fournisseur et avoir

[x] M13.1 BD + MOD : `supplier_returns`, `supplier_return_lines`, `supplier_credit_notes`

[x] M13.2 SVC retour fournisseur : sortie de stock tracée liée à la réception d'origine, quantité ≤ accepté non consommé

[x] M13.3 SVC création d'un avoir fournisseur lié (selon situation) et imputation sur facture ou paiement futur

[x] M13.4 SVC mise à jour du cumul accepté et du reliquat après retour, selon règle choisie

[x] M13.5 VUE : création de retour depuis une réception, suivi des avoirs attendus

[x] M13.6 TST : retour supérieur au reçu refusé ; stock diminué une seule fois ; avoir lié à la facture

## M14 – Ventes 1 : devis et commande client

[x] M14.1 BD + MOD : `quotes`, `quote_lines`, `sales_orders`, `sales_order_lines` (prix, remise, TVA figée)

[x] M14.2 SVC création de devis, validité (date d'expiration), statuts BROUILLON → ENVOYE → ACCEPTE / REFUSE / EXPIRE

[x] M14.3 SVC remise : approbation du responsable commercial au-delà du seuil (RG-V4)

[x] M14.4 SVC transformation d'un devis accepté en commande client (copie des lignes et prix)

[x] M14.5 SVC contrôle du plafond de crédit client (RG-V5) : blocage et déblocage par Finance

[x] M14.6 VUE : liste et fiche devis, impression PDF, liste des commandes

[x] M14.7 TST : devis expiré non transformable ; remise excessive bloquée sans approbation ; plafond de crédit dépassé

## M15 – Ventes 2 : réservation et livraison

[x] M15.1 BD + MOD : `stock_reservations`, `deliveries`, `delivery_lines`

[x] M15.2 SVC réservation à la confirmation de commande (RG-V1, RG-V2) : disponible = physique − réservé ; verrou pour éviter la sur-réservation

[x] M15.3 SVC libération des réservations à l'annulation ou à l'expiration

[x] M15.4 SVC gestion du manque de stock : refus si stock disponible insuffisant

[x] M15.5 SVC livraison partielle (RG-V3) : sortie de stock liée à la livraison, réduction de la réservation correspondante

[x] M15.6 SVC validation de livraison idempotente (même principe que la réception)

[x] M15.7 VUE : écran de préparation et de livraison, impression du bon de livraison, suivi des reliquats

[x] M15.8 TST : deux commandes concurrentes sur le même stock ; livraison partielle puis complète ; annulation libère la réservation

## M16 – Ventes 3 : facture, encaissement, retour client, avoir

[x] M16.1 BD + MOD : `customer_invoices`, `customer_invoice_lines`, `customer_receipts`, `receipt_allocations`, `customer_credit_notes`, `customer_returns`

[x] M16.2 SVC facture client : basée uniquement sur les quantités livrées (y compris livraison partielle), reliquat sur le non-livré, calcul HT/TVA/TTC, taux figé à la création, numérotation continue

[x] M16.3 SVC encaissement partiel ou multiple avec affectation aux factures (RG-V7), statuts à encaisser / partiellement payée / soldée

[x] M16.4 SVC retour client (RG-V6) : entrée de stock vendable, lien avec la facture, avoir client

[x] M16.5 SVC annulation d'une facture par avoir, jamais par suppression

[x] M16.6 VUE : écran de facture, encaissement et suivi des créances, impression navigateur

[x] M16.7 TST : facture ne dépasse pas le livré ; encaissement partiel ; retour client remet en stock et génère l'avoir

## M17 – Stock 2 : transferts, rebuts, ajustements

☐ M17.1 BD + MOD : `stock_transfers` (+ lignes), `stock_scraps`, `stock_adjustments`

☐ M17.2 SVC transfert en deux temps (RG-S3) : expédition (sortie, quantité en transit) puis réception (entrée) ; alerte si transit trop long

☐ M17.3 SVC rebut avec motif et approbation du responsable stock au-delà du seuil de valeur (RG-S4)

☐ M17.4 SVC ajustement manuel avec motif et approbation ; mouvement correctif tracé

☐ M17.5 SVC gestion de la quarantaine : transfert vers zone quarantaine, libération ou rebut

☐ M17.6 VUE : écrans de transfert, rebut, ajustement, liste des transferts en transit

☐ M17.7 TST : transfert non reçu reste en transit ; rebut sans motif refusé ; ajustement sans approbation refusé

## M18 – Inventaire

☐ M18.1 BD + MOD : `inventory_sessions`, `inventory_counts`, `inventory_variances`

☐ M18.2 SVC ouverture de session : périmètre (entrepôt ou famille), photo du stock théorique (RG-S6)

☐ M18.3 SVC saisie des comptages à l'aveugle (le compteur ne voit pas le théorique) ; possibilité de plusieurs compteurs

☐ M18.4 SVC rapprochement : écart = compté − théorique, valorisation de l'écart

☐ M18.5 SVC recomptage obligatoire au-delà du seuil d'écart

☐ M18.6 SVC gestion des mouvements survenus pendant le comptage (gel de l'entrepôt ou ajustement par rapport à la date de comptage)

☐ M18.7 SVC approbation (le compteur ne peut pas approuver) puis génération automatique d'un mouvement correctif par écart

☐ M18.8 SVC clôture de session et verrouillage

☐ M18.9 VUE : feuille de comptage imprimable et saisie, écran des écarts, approbation

☐ M18.10 TST : un inventaire approuvé génère exactement un mouvement correctif par écart ; approbation par le compteur refusée ; recomptage déclenché au-delà du seuil

## M19 – Notifications et tableaux de bord

☐ M19.1 BD + SVC système de notifications internes (table `notifications`, lu/non lu) et envoi d'email optionnel

☐ M19.2 Brancher les notifications sur chaque étape qui attend une action (approbation, réception attendue, facture bloquée, transfert en transit, inventaire à approuver)

☐ M19.3 Alertes de stock minimum et de rupture ; suggestion de DA à partir du point de commande

☐ M19.4 VUE : tableau de bord par rôle (à traiter, mes documents, indicateurs clés)

☐ M19.5 TST : notification créée à chaque transition prévue, une seule fois

## M20 – États et exports

☐ M20.1 Export PDF : BC, bon de réception, facture, devis, bon de livraison (en-tête société, numéros, totaux)

☐ M20.2 Export CSV/Excel : listes filtrées (DA, BC, factures, stock, mouvements)

☐ M20.3 États : stock valorisé, achats par fournisseur, retards de livraison, factures bloquées, dettes et créances âgées, ventes par client, écarts d'inventaire

☐ M20.4 Export des écritures vers la comptabilité (fichier de journal) pour achats, ventes, règlements

☐ M20.5 TST : totaux des états égaux aux totaux des documents sources

## M21 – Tests transverses et flux de bout en bout

**Tests de sécurité et d'intégrité**

☐ M21.1 Matrice droits × routes : chaque rôle testé sur chaque action sensible (autorisé et refusé)

☐ M21.2 Contrôle CSRF, injection SQL, XSS, accès direct par URL à un document d'un autre service

☐ M21.3 Vérifier qu'aucun `UPDATE`/`DELETE` n'est possible sur journal d'audit, historique, mouvements

☐ M21.4 Test de cohérence globale : solde de stock = somme des mouvements ; facture = somme des lignes ; solde facture = total − affectations

**Tests de concurrence**

☐ M21.5 Double validation d'une même réception (deux onglets simultanés) : stock augmenté une seule fois

☐ M21.6 Deux sorties simultanées du même article : jamais de stock négatif

☐ M21.7 Deux commandes clients réservant le dernier stock : une seule réussit

☐ M21.8 Deux utilisateurs créant un document au même instant : numéros distincts

**Scénarios de flux de bout en bout (à rejouer à chaque version)**

☐ M21.9 **Flux A – Achat nominal** : DA → vérification stock vide → 3 offres → comparaison → approbation → BC → réception complète conforme → facture conforme → paiement total → facture soldée ; vérifier stock, historique, audit, documents liés

☐ M21.10 **Flux B – DA servie par le stock** : DA → stock suffisant → dispatch → aucune offre ni BC créé

☐ M21.11 **Flux C – Réception partielle avec refus** : BC 100 → réception 60 dont 5 refusés → stock +55, reliquat 45 → seconde réception 45 → BC REÇU → CLÔTURÉ

☐ M21.12 **Flux D – Facture hors tolérance** : 55 acceptées, facture de 60 → BLOQUEE → Finance traite (exception ou avoir) → paiement

☐ M21.13 **Flux E – Paiement partiel et multi-factures** : deux factures, un paiement réparti, puis un second paiement complémentaire

☐ M21.14 **Flux F – Rejet et correction** : DA rejetée avec motif → corrigée → resoumise → approuvée

☐ M21.15 **Flux G – Arbitrage DG** : offre moins chère avec délai trop long (écart au-delà du seuil) → DG tranche

☐ M21.16 **Flux H – Retour fournisseur** : marchandise défectueuse après réception → retour tracé → avoir → déduction sur facture

☐ M21.17 **Flux I – Vente nominale** : devis → commande → réservation → livraison complète → facture → encaissement

☐ M21.18 **Flux J – Vente partielle et retour client** : livraison en deux fois, facture, retour d'une partie, avoir client

☐ M21.19 **Flux K – Transfert inter-entrepôts** : sortie, transit, réception ; test avec transfert jamais reçu

☐ M21.20 **Flux L – Inventaire** : comptage, écart, recomptage, approbation, mouvement correctif, stock théorique corrigé

☐ M21.21 **Flux M – Chaîne complète** : un article acheté (Flux A), vendu (Flux I), transféré (Flux K), compté (Flux L) : vérifier que chaque mouvement remonte à son document d'origine

**Tests de non-régression et de charge**

☐ M21.22 Jeu de données volumineux (10 000 articles, 50 000 mouvements) : listes en moins de 2 secondes

☐ M21.23 Index vérifiés avec `EXPLAIN` sur les requêtes lentes

☐ M21.24 Automatiser les flux A à M en tests de feature CI4 lancés avant chaque fusion sur `main`

## M22 – Recette, déploiement, documentation

☐ M22.1 Recette avec des utilisateurs de chaque rôle : jeu de scénarios signés, liste des anomalies et corrections

☐ M22.2 Corriger les anomalies bloquantes et majeures ; figer la version 1.0

☐ M22.3 Préparer l'environnement de production : serveur, PostgreSQL, HTTPS, `.env` de production, `CI_ENVIRONMENT=production`

☐ M22.4 Déployer les migrations et les seeders de base (rôles, TVA, séquences, paramètres)

☐ M22.5 Mettre en place la sauvegarde quotidienne PostgreSQL et tester une restauration complète

☐ M22.6 Configurer la rotation des logs et la supervision des erreurs

☐ M22.7 Rédiger le guide utilisateur par rôle (captures, pas à pas des flux A à M)

☐ M22.8 Rédiger la documentation technique : architecture, schéma de base, liste des services, procédure de déploiement, ajout d'un paramètre ou d'un statut

☐ M22.9 Former les utilisateurs clés ; prévoir une période de suivi après mise en service

☐ M22.10 Planifier la V2 : activation de la gestion des lots et péremption (modèle de données prévu), multi-sociétés, FIFO, portail fournisseur, EDI

## Ordre de travail conseillé (jalons)

| Jalon | Modules | Résultat démontrable |
| --- | --- | --- |
| J1 | M0 à M3 | Application qui démarre, connexion par rôle, audit et numérotation en place |
| J2 | M4, M5 | Référentiels et stock avec mouvements fiables |
| J3 | M6 à M9 | De la DA au BC, avec comparaison d'offres et approbation |
| J4 | M10 à M13 | Réception, facture, rapprochement, paiement, retours (flux A à H) |
| J5 | M14 à M16 | Chaîne de vente complète (flux I, J) |
| J6 | M17, M18 | Transferts, rebuts, ajustements, inventaire (flux K, L) |
| J7 | M19, M20 | Notifications, tableaux de bord, états |
| J8 | M21, M22 | Tests complets, recette, mise en production |
