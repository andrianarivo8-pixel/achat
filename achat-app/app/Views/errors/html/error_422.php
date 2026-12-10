<?php

$code    = 422;
$titre   = 'Opération impossible';
$message = $message ?: "L'opération demandée ne peut pas être effectuée dans l'état actuel des données.";

require __DIR__ . '/_page.php';
