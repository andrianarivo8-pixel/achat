<?php

$detail  = $message ?? '';
$code    = 404;
$titre   = 'Page introuvable';
$message = ENVIRONMENT !== 'production' && $detail !== ''
    ? $detail
    : "La page demandée n'existe pas ou a été déplacée.";

require __DIR__ . '/_page.php';
