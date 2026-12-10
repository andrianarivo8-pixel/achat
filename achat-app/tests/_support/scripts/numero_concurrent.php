<?php

/**
 * Script de test de concurrence pour NumberingService.
 *
 * Lancé dans un processus séparé par PHPUnit afin d'éviter tout partage de
 * connexion PostgreSQL. Il démarre CodeIgniter en environnement testing,
 * ouvre une connexion indépendante au groupe `tests` et réserve N numéros.
 *
 * Usage : php tests/_support/scripts/numero_concurrent.php <type> <annee> <nombre>
 */

require __DIR__ . '/../../../vendor/codeigniter4/framework/system/Test/bootstrap.php';

$type   = $argv[1] ?? 'bon_commande';
$annee  = (int) ($argv[2] ?? date('Y'));
$nombre = max(1, (int) ($argv[3] ?? 10));

$db      = Config\Database::connect('tests', false);
$service = new App\Services\NumberingService($db);
$numeros = [];

for ($i = 0; $i < $nombre; $i++) {
    $numeros[] = $service->prochain($type, $annee);
}

$db->close();

echo json_encode($numeros, JSON_THROW_ON_ERROR);
