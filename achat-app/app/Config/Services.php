<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function auth(bool $getShared = true): \App\Services\AuthService
    {
        if ($getShared) {
            return static::getSharedInstance('auth');
        }

        return new \App\Services\AuthService();
    }

    public static function authorization(bool $getShared = true): \App\Services\AuthorizationService
    {
        if ($getShared) {
            return static::getSharedInstance('authorization');
        }

        return new \App\Services\AuthorizationService();
    }

    public static function delegation(bool $getShared = true): \App\Services\DelegationService
    {
        if ($getShared) {
            return static::getSharedInstance('delegation');
        }

        return new \App\Services\DelegationService();
    }

    public static function audit(bool $getShared = true): \App\Services\AuditService
    {
        if ($getShared) {
            return static::getSharedInstance('audit');
        }

        return new \App\Services\AuditService();
    }

    public static function status(bool $getShared = true): \App\Services\StatusService
    {
        if ($getShared) {
            return static::getSharedInstance('status');
        }

        return new \App\Services\StatusService();
    }

    public static function numbering(bool $getShared = true): \App\Services\NumberingService
    {
        if ($getShared) {
            return static::getSharedInstance('numbering');
        }

        return new \App\Services\NumberingService();
    }

    public static function settings(bool $getShared = true): \App\Services\SettingsService
    {
        if ($getShared) {
            return static::getSharedInstance('settings');
        }

        return new \App\Services\SettingsService();
    }

    public static function approvals(bool $getShared = true): \App\Services\ApprovalService
    {
        if ($getShared) return static::getSharedInstance('approvals');
        return new \App\Services\ApprovalService();
    }

    public static function bonsCommande(bool $getShared = true): \App\Services\PurchaseOrderService
    {
        if ($getShared) return static::getSharedInstance('bonsCommande');
        return new \App\Services\PurchaseOrderService();
    }

    public static function receptions(bool $getShared = true): \App\Services\ReceptionService
    {
        if ($getShared) return static::getSharedInstance('receptions');
        return new \App\Services\ReceptionService();
    }

    public static function facturesFournisseur(bool $getShared = true): \App\Services\SupplierInvoiceService
    {
        if ($getShared) return static::getSharedInstance('facturesFournisseur');
        return new \App\Services\SupplierInvoiceService();
    }

    public static function paiementsFournisseur(bool $getShared = true): \App\Services\SupplierPaymentService
    {
        if ($getShared) return static::getSharedInstance('paiementsFournisseur');
        return new \App\Services\SupplierPaymentService();
    }

    public static function retoursFournisseur(bool $getShared = true): \App\Services\SupplierReturnService
    {
        if ($getShared) return static::getSharedInstance('retoursFournisseur');
        return new \App\Services\SupplierReturnService();
    }

    public static function devisVentes(bool $getShared = true): \App\Services\SalesQuoteService
    {
        if ($getShared) return static::getSharedInstance('devisVentes');
        return new \App\Services\SalesQuoteService();
    }

    public static function ventesStock(bool $getShared = true): \App\Services\SalesFulfillmentService
    {
        if ($getShared) return static::getSharedInstance('ventesStock');
        return new \App\Services\SalesFulfillmentService();
    }

    public static function facturationClient(bool $getShared = true): \App\Services\CustomerBillingService
    {
        if ($getShared) return static::getSharedInstance('facturationClient');
        return new \App\Services\CustomerBillingService();
    }

    public static function referentiels(bool $getShared = true): \App\Services\ReferentielService
    {
        if ($getShared) {
            return static::getSharedInstance('referentiels');
        }
        return new \App\Services\ReferentielService(db_connect());
    }

    public static function stock(bool $getShared = true): \App\Services\StockService
    {
        if ($getShared) return static::getSharedInstance('stock');
        return new \App\Services\StockService(db_connect());
    }

    public static function stockOperations(bool $getShared = true): \App\Services\StockOperationsService
    {
        if ($getShared) return static::getSharedInstance('stockOperations');
        return new \App\Services\StockOperationsService(db_connect());
    }

    public static function inventory(bool $getShared = true): \App\Services\InventoryService
    {
        if ($getShared) return static::getSharedInstance('inventory');
        return new \App\Services\InventoryService(db_connect());
    }

    public static function notifications(bool $getShared = true): \App\Services\NotificationService
    {
        if ($getShared) return static::getSharedInstance('notifications');
        return new \App\Services\NotificationService(db_connect());
    }

    public static function reports(bool $getShared = true): \App\Services\ReportService
    {
        if ($getShared) return static::getSharedInstance('reports');
        return new \App\Services\ReportService(db_connect());
    }

    public static function demandesAchat(bool $getShared = true): \App\Services\PurchaseRequestService
    {
        if ($getShared) return static::getSharedInstance('demandesAchat');
        return new \App\Services\PurchaseRequestService(db_connect());
    }

    public static function offres(bool $getShared = true): \App\Services\SupplierQuoteService
    {
        if ($getShared) return static::getSharedInstance('offres');
        return new \App\Services\SupplierQuoteService(db_connect());
    }

    public static function piecesJointes(bool $getShared = true): \App\Services\PiecesJointesService
    {
        if ($getShared) {
            return static::getSharedInstance('piecesJointes');
        }

        return new \App\Services\PiecesJointesService();
    }
}
