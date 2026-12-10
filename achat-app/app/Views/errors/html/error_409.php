<?php

$code    = 409;
$titre   = 'Conflit détecté';
$message = $message ?: "L'opération entre en conflit avec l'état actuel du document. Rechargez la page puis réessayez.";

require __DIR__ . '/_page.php';
