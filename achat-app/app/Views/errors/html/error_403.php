<?php

$detail  = $message ?? '';
$code    = 403;
$titre   = 'Accès refusé';
$message = ENVIRONMENT !== 'production' && $detail !== ''
    ? $detail
    : "Vous n'avez pas les droits nécessaires pour effectuer cette action.";

require __DIR__ . '/_page.php';
