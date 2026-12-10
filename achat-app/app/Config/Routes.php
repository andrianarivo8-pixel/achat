<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('connexion', 'AuthController::connexion');
$routes->post('connexion', 'AuthController::tenterConnexion');

$routes->post('deconnexion', 'AuthController::deconnexion', ['filter' => 'auth']);

$routes->get('mot-de-passe', 'AuthController::motDePasse', ['filter' => 'auth']);
$routes->post('mot-de-passe', 'AuthController::changerMotDePasse', ['filter' => 'auth']);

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

$routes->get('/', 'Home::index', ['filter' => 'auth']);
