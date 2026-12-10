<?php

$code    = 403;
$titre   = 'Accès refusé';
$message = $message ?: "Vous n'avez pas les droits nécessaires pour effectuer cette action.";

require __DIR__ . '/_page.php';
