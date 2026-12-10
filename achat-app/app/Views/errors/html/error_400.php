<?php

$detail  = $message ?? '';
$code    = 400;
$titre   = 'Requête invalide';
$message = ENVIRONMENT !== 'production' && $detail !== ''
    ? $detail
    : "La requête envoyée n'est pas valide. Vérifiez les informations saisies puis réessayez.";

require __DIR__ . '/_page.php';
