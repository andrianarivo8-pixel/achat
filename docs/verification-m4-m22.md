# Vérification M4–M22 (Achat/Vente/Stock)

_Date : 2026-12-11_  
_Contexte : vérification fonctionnelle ciblée sur le code actuel (`main` local, commits jusqu’à `1bc6d47`)._

## Méthode

- Réinitialisation de la base de test : `composer db:reset-tests` (groupe `tests`, base `achat_test`).
- Suite existante : `php vendor/bin/phpunit -c phpunit.dist.xml --no-coverage` → **48 tests, 128 assertions, OK**.
- Vérification métier bout en bout (script temporaire `/tmp/opencode/FluxVerificationTest.php`) : **13 tests, 73 assertions, OK**.
- Smoke test HTTP GET sur les pages principales avec un utilisateur possédant tous les rôles (script temporaire `/tmp/opencode/RouteSmokeTest.php`) : **45/50 pages en 200/302**, 5 pages en 404 attendu faute de paramètre contexte.
- Lint PHP : `php -l` sur tous les fichiers `app/` → aucun erreur de syntaxe.
- Base dev (`achat`) : migrations rattrapées jusqu’à `000023` puis `php spark db:seed DatabaseSeeder`.

## Bugs corrigés pendant la vérification (non commités)

> Correctifs appliqués dans le working tree, suite existante toujours verte. À valider/revoir avant commit.

| Fichier | Problème | Impact | Correctif |
|---|---|---|---|
| `achat-app/app/Services/ApprovalService.php` | `arbitrage_dg_requis` (booléen PostgreSQL renvoyé `'f'`) testé avec `!empty(...)`, donc évalué à vrai. | **Bloquant** : une étape DG était ajoutée sans arbitrage requis ; la DA restait `EN_CONSULTATION` et le flux achat (DA → BC) ne pouvait pas aboutir. | Comparaison via normaliseur booléen. |
| `achat-app/app/Services/ReferentielService.php` | Bascule d’activation faite avec `! (bool) $ligne['actif']`. | Impossible de réactiver un référentiel désactivé (`(bool) 'f' === true` en PHP). | Utilisation de `versBool()`. |
| `achat-app/app/Services/DelegationService.php` | Délégataire désactivé testé avec `! $delegataire['actif']`. | Un délégataire désactivé pouvait être accepté. | Normalisation booléenne explicite. |
| `achat-app/app/Services/SalesQuoteService.php` | `credit_bloque` testé en truthy direct. | Le garde-fou de déblocage crédit ne se déclenchait pas correctement pour un devis non bloqué. | Utilisation de `versBool()`. |
| `achat-app/app/Services/ReportService.php` | Requête commandes utilisait `bons_commande.total_ttc`. | Erreur SQL (colonne inexistante) sur le rapport commandes/export. | Total TTC calculé depuis `lignes_bon_commande`. |
| `achat-app/app/Services/BaseService.php` | Pas de normalisation centralisée des booléens PG. | Risque de bugs similaires (`'f'` truthy). | Ajout de `versBool()`. |
| `achat-app/phpunit.dist.xml` | Identifiants DB tests pointaient vers `mira/mira`. | La suite ne pouvait pas se connecter à PostgreSQL sur cet environnement. | Aligné sur `postgres/1234` (à confirmer selon l’environnement cible). |

## Ce qui fonctionne (vérifié)

| Module | Statut | Vérification effectuée |
|---|---|---|
| M4 Référentiels | OK (partiel) | Création article, unicité code, désactivation puis réactivation. Pages référentiels en 200. |
| M5 Stock | OK | Entrée/sortie, CMUP, refus stock négatif, immuabilité mouvement, contre-passation (tests feature existants). |
| M6 Demandes d’achat | OK | Création brouillon, ajout lignes, soumission (numéro `DA-...`), passage en consultation, dispatch stock → DA `SERVIE`. |
| M7 Offres fournisseur | OK (partiel) | Saisie 3 offres, comparateur, proposition automatique du moins cher, sélection offre retenue. |
| M8 Approbations | OK | Circuit multi-niveaux selon seuils, séparation des tâches, rejet avec motif, arbitrage DG quand offre non proposée, passage DA à `APPROUVE`. |
| M9 Bons de commande | OK | Création BC depuis DA approuvée, envoi, statut BC/DA cohérent, clôture. |
| M10 Réceptions | OK (partiel) | Réception complète et partielle, refus avec motif, reliquat, seconde réception, stock incrémenté sur quantités acceptées, BC `PARTIELLEMENT_RECU` puis `RECU`. |
| M11 Factures fournisseur | OK (partiel) | Saisie facture, rapprochement 3 voies, blocage hors tolérance, déblocage avec motif, validation puis passage `A_PAYER`. |
| M12 Paiements fournisseur | OK (partiel) | Paiement total, paiement partiel multi-factures, calcul du solde, passage facture à `PARTIELLEMENT_PAYEE` puis `SOLDEE`. |
| M13 Retours fournisseur | OK (partiel) | Retour sur réception, mouvement stock inverse, avoir fournisseur créé. |
| M14 Devis clients | OK (partiel) | Création, envoi, acceptation, transformation en commande client. |
| M15 Livraisons/réservations | OK (partiel) | Réservation stock, création livraison, validation livraison, décrément stock, commande `LIVREE`. |
| M16 Facturation client | OK (partiel) | Facture depuis commande livrée, encaissement partiel puis total, retour client, avoir client. |
| M17 Opérations stock | OK (partiel) | Transfert (expédition/réception), rebut, ajustement avec approbation par un autre utilisateur. |
| M18 Inventaire | OK (partiel) | Ouverture session, comptage, rapprochement/écart, refus d’auto-approbation, approbation, mouvement correctif, clôture. |
| M19 Notifications | OK (partiel) | Envoi, dédoublonnage, compteur non lues/dashboard. |
| M20 Rapports | OK (partiel) | États `stock`, `mouvements`, `demandes`, `commandes`, `factures`, `ventes`, `journal` retournent des données ; export CSV présent. |
| M21 Flux transverses | Partiel | Flux vérifiés par script : A (nominal achat), B (DA servie stock), C (réception partielle/refus), D (facture hors tolérance), E (paiement partiel multi-factures), G (arbitrage DG), H (retour fournisseur), I (vente nominale), J (retour client), K (transfert), L (inventaire). |
| M22 Déploiement/recette | Non vérifié | Migrations/seeders exécutables en local ; recette/prod/sauvegardes non faites. |

## Ce qui ne va pas / reste à traiter

### Bloquants ou écarts fonctionnels

- **Flux F (M21.14) impossible** : une DA rejetée ne peut pas être corrigée puis resoumise.
  - `Config\Workflows` : `demande_achat.REJETEE => []`.
  - `PurchaseRequestService` limite modification/soumission au statut `BROUILLON`.
  - Conséquence : le flux « rejetée avec motif → corrigée → resoumise → approuvée » n’est pas réalisable en l’état.
- **M10.6 quarantaine qualité incomplet** : pas de cycle complet de libération/rejet après contrôle qualité avec motif et retour fournisseur dédié (au-delà du refus de quantités en réception).
- **Autorisations métier appliquées surtout au niveau route/filtre, pas dans les services** (risque si appel direct/service réutilisé hors contrôleur) :
  - `SupplierInvoiceService::debloquer/valider/mettreAPayer` ne vérifie pas la permission/rôle.
  - `SupplierPaymentService::creer` vérifie la séparation des tâches mais pas explicitement la permission `paiement.fournisseur.executer`.
  - Audit plus large des services sensibles recommandé.
- **M4 seed/dev** : le seeder ne crée aucun centre de coût (`centres_cout = 0` après seed). Une DA en a besoin.

### Fonctionnalités prévues mais absentes/incomplètes

- **M18** : comptage à l’aveugle non garanti (M18.3), recomptage obligatoire au-delà du seuil absent (M18.5), gestion des mouvements pendant comptage absente (M18.6).
- **M19.3** : alertes stock minimum/rupture et suggestion de DA non implémentées (le dashboard expose des ruptures, mais pas le flux d’alerte/suggestion).
- **M20** : export PDF (M20.1), états avancés (M20.3 : retards livraison, dettes/créances âgées, achats par fournisseur détaillés, etc.), export comptable (M20.4).
- **M21/M22** : recette multi-rôles, corrections formalisées, environnement prod/HTTPS, sauvegarde/restauration PostgreSQL, rotation logs/supervision, formation, plan V2 (items M22 ouverts).

### UX / navigation

- Pages « nouveau » qui renvoient **404** sans paramètre contexte (pas un crash serveur, mais pas navigables directement) :
  - `/achats/offres?da_id=...`
  - `/achats/offres/nouveau?da_id=...`
  - `/achats/factures-fournisseur/nouveau?bc_id=...`
  - `/achats/receptions/nouveau?bc_id=...`
  - `/achats/retours-fournisseur/nouveau?reception_id=...`

### Couverture de test / confiance

- Les tests `tests/unit/*ConfigurationTest.php` (M6–M20) valident surtout l’existence de fichiers/routes, pas le comportement métier.
- Non vérifiés automatiquement :
  - M21.4 cohérence globale (stock = somme mouvements, facture = somme lignes, solde = total − affectations).
  - M21.5–M21.8 concurrence (double validation réception, sorties simultanées, réservation dernier stock, numéros simultanés).
  - M21.22–M21.23 volumétrie/perf (`EXPLAIN`, 10k articles / 50k mouvements).
  - M21.24 automatisation des flux A–M en CI.
- Risque résiduel : d’autres comparaisons booléennes PostgreSQL (`'t'/'f'`) peuvent exister hors chemins testés. Les cas rencontrés ont été corrigés ; un audit ciblé des champs booléens est recommandé.

## Points d’attention

- Les scripts de vérification utilisés sont temporaires : `/tmp/opencode/FluxVerificationTest.php`, `/tmp/opencode/RouteSmokeTest.php` (non ajoutés au dépôt).
- `phpunit.dist.xml` a été modifié localement pour l’environnement courant ; à adapter/valider avant commit.
- La base dev a été migrée/seedée pendant la vérification ; elle contient désormais les données seed (admin, rôles, référentiels de base). Mot de passe seed admin : `Admin@Achat2026!`.
