# Documentation technique — M22

## Architecture

Application CodeIgniter 4.7, PHP 8.2+, PostgreSQL, migrations dans `app/Database/Migrations`, seeders dans `app/Database/Seeds`, services métier dans `app/Services`, contrôleurs dans `app/Controllers` et vues dans `app/Views`.

## Services métier

Les principaux services sont `PurchaseRequestService`, `ApprovalService`, `StockService`, `StockOperationsService`, `InventoryService`, `ReceptionService`, `SupplierInvoiceService`, `SupplierPaymentService`, `SalesQuoteService`, `SalesFulfillmentService`, `CustomerBillingService`, `NotificationService` et `ReportService`.

## Déploiement

1. Pointer le serveur web vers `achat-app/public`, jamais vers la racine du projet.
2. Installer les dépendances avec `composer install --no-dev --optimize-autoloader`.
3. Créer `.env` à partir de `env`, configurer PostgreSQL et mettre `CI_ENVIRONMENT=production`.
4. Vérifier `app.baseURL`, les droits de `writable/` et HTTPS.
5. Exécuter `php spark migrate`.
6. Exécuter `php spark db:seed DatabaseSeeder` uniquement sur une base vide ou après validation de l’administrateur.
7. Vérifier connexion, permissions, migrations et journaux.

## Ajouter un paramètre ou un statut

Ajouter le paramètre dans le seeder de paramètres, sa validation dans `SettingsService` si nécessaire, puis le documenter. Pour un statut, modifier les transitions autorisées dans `StatusService`, ajouter l’historique attendu et un test négatif.

## Vérifications avant mise en production

```bash
composer install --no-dev --optimize-autoloader
php spark migrate:status
php spark routes
vendor/bin/phpunit -c phpunit.dist.xml
```

Ne jamais copier le mot de passe de `.env` dans le dépôt ni dans les logs.
