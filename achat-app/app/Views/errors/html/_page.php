<?php

/**
 * Gabarit commun des pages d'erreur HTML.
 *
 * Variables attendues :
 * - int    $code
 * - string $titre
 * - string $message
 */
helper('url');

$code    = $code ?? 500;
$titre   = $titre ?? 'Erreur';
$message = $message ?? 'Une erreur est survenue.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= esc($code) ?> · <?= esc($titre) ?></title>
    <style>
        :root { --achat-ink: #17324d; --achat-accent: #167d75; }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f4f7fa;
            color: #263746;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .carte {
            width: 100%;
            max-width: 34rem;
            background: #fff;
            border-top: 4px solid var(--achat-accent);
            border-radius: .75rem;
            box-shadow: 0 1rem 3rem rgba(23, 50, 77, .12);
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .code {
            display: inline-block;
            margin-bottom: 1rem;
            padding: .35rem .8rem;
            border-radius: 999px;
            background: #e8f3f2;
            color: var(--achat-accent);
            font-size: .85rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        h1 {
            margin: 0 0 .75rem;
            color: var(--achat-ink);
            font-size: 1.6rem;
            line-height: 1.25;
        }
        p {
            margin: 0 0 1.75rem;
            color: #5b6b7b;
            line-height: 1.6;
        }
        a {
            display: inline-block;
            padding: .65rem 1.1rem;
            border-radius: .5rem;
            background: var(--achat-ink);
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }
        a:hover, a:focus { background: var(--achat-accent); }
    </style>
</head>
<body>
    <main class="carte" role="alert">
        <span class="code">Erreur <?= esc($code) ?></span>
        <h1><?= esc($titre) ?></h1>
        <p><?= nl2br(esc($message)) ?></p>
        <a href="<?= esc(site_url('/')) ?>">Retour à l'accueil</a>
    </main>
</body>
</html>
