<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('connexion', 'AuthController::connexion');
$routes->post('connexion', 'AuthController::tenterConnexion');

$routes->post('deconnexion', 'AuthController::deconnexion', ['filter' => 'auth']);

$routes->get('mot-de-passe', 'AuthController::motDePasse', ['filter' => 'auth']);
$routes->post('mot-de-passe', 'AuthController::changerMotDePasse', ['filter' => 'auth']);
$routes->get('profil', 'AuthController::profil', ['filter' => 'auth']);

$routes->group('delegations', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'DelegationsController::index');
    $routes->get('nouvelle', 'DelegationsController::nouveau');
    $routes->post('/', 'DelegationsController::creer');
    $routes->post('(:num)/supprimer', 'DelegationsController::supprimer/$1');
});

$routes->group('admin', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->group('utilisateurs', ['filter' => 'permission:utilisateurs.gerer'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Admin\UtilisateursController::index');
        $routes->get('nouveau', 'Admin\UtilisateursController::nouveau');
        $routes->post('nouveau', 'Admin\UtilisateursController::creer');
        $routes->get('(:num)/modifier', 'Admin\UtilisateursController::modifier/$1');
        $routes->post('(:num)/modifier', 'Admin\UtilisateursController::enregistrer/$1');
        $routes->post('(:num)/basculer', 'Admin\UtilisateursController::basculer/$1');
    });

    $routes->group('parametres', ['filter' => 'permission:parametres.gerer'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Admin\ParametresController::index');
        $routes->post('/', 'Admin\ParametresController::enregistrer');
    });

    $routes->group('audit', ['filter' => 'permission:audit.consulter'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Admin\AuditController::index');
    });
});

$routes->get('/', 'DashboardController::index', ['filter' => 'auth']);
$routes->group('notifications', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'NotificationsController::index');
    $routes->post('(:num)/lire', 'NotificationsController::lire/$1');
});
$routes->group('rapports', ['filter' => 'permission:rapport.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'ReportsController::index');
    $routes->get('csv', 'ReportsController::csv');
});

foreach (['unites', 'taux-tva', 'centres-cout', 'entrepots', 'articles', 'fournisseurs', 'clients'] as $typeReferentiel) {
    $routes->group('referentiels/'.$typeReferentiel, ['filter' => 'permission:referentiel.consulter'], static function (RouteCollection $routes) use ($typeReferentiel): void {
        $routes->get('/', 'ReferentielsController::index/'.$typeReferentiel);
        $routes->get('nouveau', 'ReferentielsController::nouveau/'.$typeReferentiel, ['filter' => 'permission:referentiel.gerer']);
        $routes->post('/', 'ReferentielsController::creer/'.$typeReferentiel, ['filter' => 'permission:referentiel.gerer']);
        $routes->get('(:num)/modifier', 'ReferentielsController::modifier/'.$typeReferentiel.'/$1', ['filter' => 'permission:referentiel.gerer']);
        $routes->post('(:num)/modifier', 'ReferentielsController::enregistrer/'.$typeReferentiel.'/$1', ['filter' => 'permission:referentiel.gerer']);
        $routes->post('(:num)/basculer', 'ReferentielsController::basculer/'.$typeReferentiel.'/$1', ['filter' => 'permission:referentiel.gerer']);
        $routes->post('(:num)/supprimer', 'ReferentielsController::supprimer/'.$typeReferentiel.'/$1', ['filter' => 'permission:referentiel.gerer']);
        $routes->post('importer', 'ReferentielsController::importer/'.$typeReferentiel, ['filter' => 'permission:referentiel.importer']);
    });
}

$routes->group('stock', ['filter' => 'permission:stock.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'StockController::index');
    $routes->get('mouvements', 'StockController::mouvements');
    $routes->get('mouvement/nouveau', 'StockController::nouveau', ['filter' => 'permission:stock.sortie']);
    $routes->post('mouvements', 'StockController::enregistrer', ['filter' => 'permission:stock.sortie']);
    $routes->post('mouvements/(:num)/contrepasser', 'StockController::contrepasser/$1', ['filter' => 'permission:stock.sortie']);
    $routes->get('operations', 'StockOperationsController::index');
    $routes->post('operations/transfert', 'StockOperationsController::creerTransfert', ['filter' => 'permission:stock.transfert']);
    $routes->post('operations/transfert/(:num)/expedier', 'StockOperationsController::expedier/$1', ['filter' => 'permission:stock.transfert']);
    $routes->post('operations/transfert/(:num)/recevoir', 'StockOperationsController::recevoir/$1', ['filter' => 'permission:stock.transfert']);
    $routes->post('operations/rebut', 'StockOperationsController::creerRebut', ['filter' => 'permission:stock.rebut.demander']);
    $routes->post('operations/rebut/(:num)/approuver', 'StockOperationsController::approuverRebut/$1', ['filter' => 'permission:stock.rebut.approuver']);
    $routes->post('operations/ajustement', 'StockOperationsController::creerAjustement', ['filter' => 'permission:stock.ajustement.demander']);
    $routes->post('operations/ajustement/(:num)/approuver', 'StockOperationsController::approuverAjustement/$1', ['filter' => 'permission:stock.ajustement.approuver']);
    $routes->post('operations/quarantaine', 'StockOperationsController::quarantaine', ['filter' => 'permission:stock.sortie']);
    $routes->get('inventaires', 'InventoryController::index', ['filter' => 'permission:stock.consulter']);
    $routes->post('inventaires', 'InventoryController::ouvrir', ['filter' => 'permission:inventaire.realiser']);
    $routes->get('inventaires/(:num)/compter', 'InventoryController::compter/$1', ['filter' => 'permission:inventaire.realiser']);
    $routes->post('inventaires/(:num)/compter', 'InventoryController::enregistrerComptage/$1', ['filter' => 'permission:inventaire.realiser']);
    $routes->post('inventaires/(:num)/rapprocher', 'InventoryController::rapprocher/$1', ['filter' => 'permission:inventaire.realiser']);
    $routes->post('inventaires/(:num)/approuver', 'InventoryController::approuver/$1', ['filter' => 'permission:inventaire.approuver']);
});

$routes->group('achats/demandes', ['filter' => 'permission:demande_achat.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'PurchaseRequestsController::index');
    $routes->get('nouveau', 'PurchaseRequestsController::nouveau', ['filter' => 'permission:demande_achat.creer']);
    $routes->post('/', 'PurchaseRequestsController::creer', ['filter' => 'permission:demande_achat.creer']);
    $routes->get('stock', 'PurchaseRequestsController::stock', ['filter' => 'permission:demande_achat.dispatcher']);
    $routes->get('(:num)', 'PurchaseRequestsController::afficher/$1');
    $routes->get('(:num)/modifier', 'PurchaseRequestsController::modifier/$1', ['filter' => 'permission:demande_achat.creer']);
    $routes->post('(:num)/modifier', 'PurchaseRequestsController::enregistrer/$1', ['filter' => 'permission:demande_achat.creer']);
    $routes->post('(:num)/soumettre', 'PurchaseRequestsController::soumettre/$1', ['filter' => 'permission:demande_achat.soumettre']);
    $routes->post('(:num)/annuler', 'PurchaseRequestsController::annuler/$1', ['filter' => 'permission:demande_achat.creer']);
    $routes->post('(:num)/transmettre', 'PurchaseRequestsController::transmettre/$1', ['filter' => 'permission:demande_achat.dispatcher']);
    $routes->post('dispatcher', 'PurchaseRequestsController::dispatcher', ['filter' => 'permission:demande_achat.dispatcher']);
});

$routes->group('achats/offres', ['filter' => 'permission:offre.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SupplierQuotesController::index');
    $routes->get('nouveau', 'SupplierQuotesController::nouveau', ['filter' => 'permission:offre.gerer']);
    $routes->post('/', 'SupplierQuotesController::creer', ['filter' => 'permission:offre.gerer']);
    $routes->post('(:num)/proposer', 'SupplierQuotesController::proposer/$1', ['filter' => 'permission:offre.gerer']);
    $routes->post('(:num)/choisir', 'SupplierQuotesController::choisir/$1', ['filter' => 'permission:offre.gerer']);
    $routes->post('(:num)/derogation', 'SupplierQuotesController::derogation/$1', ['filter' => 'permission:offre.gerer']);
    $routes->post('(:num)/disponibilite', 'SupplierQuotesController::confirmer/$1', ['filter' => 'permission:offre.gerer']);
    $routes->post('(:num)/derogation/(:num)/approuver', 'SupplierQuotesController::approuverDerogation/$1/$2', ['filter' => 'auth']);
});

$routes->group('achats/approbations', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'ApprovalsController::index');
    $routes->post('demarrer', 'ApprovalsController::demarrer');
    $routes->post('(:num)/decider', 'ApprovalsController::decider/$1');
});

$routes->group('achats/bons-commande', ['filter' => 'permission:bon_commande.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'PurchaseOrdersController::index');
    $routes->get('nouveau', 'PurchaseOrdersController::nouveau', ['filter' => 'permission:bon_commande.creer']);
    $routes->post('/', 'PurchaseOrdersController::creer', ['filter' => 'permission:bon_commande.creer']);
    $routes->get('(:num)', 'PurchaseOrdersController::afficher/$1');
    $routes->post('(:num)/envoyer', 'PurchaseOrdersController::envoyer/$1', ['filter' => 'permission:bon_commande.envoyer']);
    $routes->post('(:num)/annuler', 'PurchaseOrdersController::annuler/$1', ['filter' => 'permission:bon_commande.creer']);
    $routes->post('(:num)/cloturer', 'PurchaseOrdersController::cloturer/$1', ['filter' => 'permission:bon_commande.creer']);
    $routes->post('ligne/(:num)/modifier', 'PurchaseOrdersController::modifierLigne/$1', ['filter' => 'permission:bon_commande.creer']);
    $routes->post('(:num)/recalculer', 'PurchaseOrdersController::recalculer/$1', ['filter' => 'permission:bon_commande.consulter']);
});

$routes->group('achats/receptions', ['filter' => 'permission:reception.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'ReceptionsController::index');
    $routes->get('nouveau', 'ReceptionsController::nouveau', ['filter' => 'permission:reception.gerer']);
    $routes->post('/', 'ReceptionsController::creer', ['filter' => 'permission:reception.gerer']);
    $routes->get('(:num)', 'ReceptionsController::afficher/$1');
    $routes->post('(:num)/valider', 'ReceptionsController::valider/$1', ['filter' => 'permission:reception.gerer']);
    $routes->post('(:num)/corriger', 'ReceptionsController::corriger/$1', ['filter' => 'permission:reception.gerer']);
});

$routes->group('achats/factures-fournisseur', ['filter' => 'permission:facture_fournisseur.consulter'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SupplierInvoicesController::index');
    $routes->get('nouveau', 'SupplierInvoicesController::nouveau', ['filter' => 'permission:facture_fournisseur.saisir']);
    $routes->post('/', 'SupplierInvoicesController::creer', ['filter' => 'permission:facture_fournisseur.saisir']);
    $routes->get('(:num)', 'SupplierInvoicesController::afficher/$1');
    $routes->post('(:num)/valider', 'SupplierInvoicesController::valider/$1', ['filter' => 'permission:facture_fournisseur.valider']);
    $routes->post('(:num)/debloquer', 'SupplierInvoicesController::debloquer/$1', ['filter' => 'permission:facture_fournisseur.debloquer']);
    $routes->post('(:num)/a-payer', 'SupplierInvoicesController::payer/$1', ['filter' => 'permission:facture_fournisseur.valider']);
});

$routes->group('achats/paiements-fournisseurs', ['filter' => 'permission:paiement.fournisseur.executer'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SupplierPaymentsController::index');
    $routes->get('nouveau', 'SupplierPaymentsController::nouveau');
    $routes->post('/', 'SupplierPaymentsController::creer');
    $routes->post('(:num)/annuler', 'SupplierPaymentsController::annuler/$1');
});

$routes->group('achats/retours-fournisseur', ['filter' => 'permission:reception.gerer'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SupplierReturnsController::index');
    $routes->get('nouveau', 'SupplierReturnsController::nouveau');
    $routes->post('/', 'SupplierReturnsController::creer');
    $routes->get('(:num)', 'SupplierReturnsController::afficher/$1');
    $routes->post('(:num)/valider', 'SupplierReturnsController::valider/$1');
});

$routes->group('ventes/devis', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SalesQuotesController::index');
    $routes->get('nouveau', 'SalesQuotesController::nouveau', ['filter' => 'permission:devis.creer']);
    $routes->post('/', 'SalesQuotesController::creer', ['filter' => 'permission:devis.creer']);
    $routes->get('(:num)', 'SalesQuotesController::afficher/$1');
    $routes->post('(:num)/envoyer', 'SalesQuotesController::envoyer/$1', ['filter' => 'permission:devis.creer']);
    $routes->post('(:num)/accepter', 'SalesQuotesController::accepter/$1', ['filter' => 'permission:devis.creer']);
    $routes->post('(:num)/remise', 'SalesQuotesController::remise/$1', ['filter' => 'permission:devis.creer']);
    $routes->post('(:num)/credit', 'SalesQuotesController::credit/$1', ['filter' => 'permission:budget.confirmer']);
    $routes->post('(:num)/transformer', 'SalesQuotesController::transformer/$1', ['filter' => 'permission:commande_client.creer']);
});

$routes->group('ventes/livraisons', ['filter' => 'permission:livraison.gerer'], static function (RouteCollection $routes): void {
    $routes->get('/', 'SalesFulfillmentController::index');
    $routes->post('reserver', 'SalesFulfillmentController::reserver');
    $routes->get('nouvelle/(:num)', 'SalesFulfillmentController::nouvelle/$1');
    $routes->get('(:num)', 'SalesFulfillmentController::afficher/$1');
    $routes->post('(:num)/enregistrer', 'SalesFulfillmentController::enregistrer/$1');
    $routes->post('(:num)/valider', 'SalesFulfillmentController::valider/$1');
    $routes->post('commande/(:num)/annuler', 'SalesFulfillmentController::annuler/$1');
});

$routes->group('ventes/facturation', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'CustomerBillingController::index');
    $routes->post('commandes/(:num)/facturer', 'CustomerBillingController::creer/$1', ['filter' => 'permission:facture_client.creer']);
    $routes->post('encaissements', 'CustomerBillingController::encaisser', ['filter' => 'permission:encaissement.executer']);
    $routes->post('retours', 'CustomerBillingController::retour', ['filter' => 'permission:facture_client.creer']);
    $routes->post('factures/(:num)/annuler', 'CustomerBillingController::annuler/$1', ['filter' => 'permission:facture_client.creer']);
});
