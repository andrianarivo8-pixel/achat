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

$routes->group('admin', ['filter' => 'permission:utilisateurs.gerer'], static function (RouteCollection $routes): void {
    $routes->get('utilisateurs', 'Admin\UtilisateursController::index');
    $routes->get('utilisateurs/nouveau', 'Admin\UtilisateursController::nouveau');
    $routes->post('utilisateurs/nouveau', 'Admin\UtilisateursController::creer');
    $routes->get('utilisateurs/(:num)/modifier', 'Admin\UtilisateursController::modifier/$1');
    $routes->post('utilisateurs/(:num)/modifier', 'Admin\UtilisateursController::enregistrer/$1');
    $routes->post('utilisateurs/(:num)/basculer', 'Admin\UtilisateursController::basculer/$1');
});

$routes->get('/', 'Home::index', ['filter' => 'auth']);
