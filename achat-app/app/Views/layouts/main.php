<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Application de gestion des achats, ventes et stocks">
    <title><?= esc($title ?? 'Accueil') ?> · Achat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        :root { --achat-ink: #17324d; --achat-accent: #167d75; }
        body { min-height: 100vh; display: flex; flex-direction: column; background: #f4f7fa; color: #263746; }
        .navbar-brand { font-weight: 700; letter-spacing: .02em; }
        .navbar { background: var(--achat-ink); }
        .navbar .nav-link { color: rgba(255,255,255,.78); }
        .navbar .nav-link:hover, .navbar .nav-link:focus { color: #fff; }
        main { flex: 1; }
        .page-heading { color: var(--achat-ink); }
        .welcome-card { border: 0; border-top: 4px solid var(--achat-accent); }
        footer { background: #fff; }
    </style>
</head>
<body>
    <?php
    $utilisateurConnecte = service('auth')->utilisateur();
    $codesRoles = $utilisateurConnecte === null
        ? []
        : array_map(static fn ($role) => $role['code'], $utilisateurConnecte['roles']);
    $menu = [
        ['label' => 'Accueil', 'url' => site_url('/'), 'roles' => []],
        ['label' => 'Achats', 'url' => site_url('achats/demandes'), 'roles' => ['ADMINISTRATEUR', 'DEMANDEUR', 'SERVICE_ACHAT', 'MAGASINIER', 'FINANCE', 'DG'], 'children' => [
            ['label' => 'Demandes d’achat', 'url' => 'achats/demandes', 'roles' => ['ADMINISTRATEUR', 'DEMANDEUR', 'SERVICE_ACHAT', 'MAGASINIER', 'FINANCE', 'DG']],
            ['label' => 'Nouvelle DA', 'url' => 'achats/demandes/nouveau', 'roles' => ['DEMANDEUR']],
            ['label' => 'DA à vérifier en stock', 'url' => 'achats/demandes/stock', 'roles' => ['MAGASINIER', 'RESPONSABLE_STOCK']],
            ['label' => 'Approbations à traiter', 'url' => 'achats/approbations', 'roles' => ['SERVICE_ACHAT', 'FINANCE', 'DG']],
            ['label' => 'Bons de commande', 'url' => 'achats/bons-commande', 'roles' => ['SERVICE_ACHAT', 'FINANCE', 'DG']],
            ['label' => 'Réceptions fournisseur', 'url' => 'achats/receptions', 'roles' => ['MAGASINIER', 'SERVICE_ACHAT']],
            ['label' => 'Factures fournisseurs', 'url' => 'achats/factures-fournisseur', 'roles' => ['SERVICE_ACHAT', 'FINANCE']],
            ['label' => 'Paiements fournisseurs', 'url' => 'achats/paiements-fournisseurs', 'roles' => ['FINANCE']],
            ['label' => 'Retours fournisseurs', 'url' => 'achats/retours-fournisseur', 'roles' => ['SERVICE_ACHAT', 'MAGASINIER']],
        ]],
        ['label' => 'Référentiels', 'url' => site_url('referentiels/articles'), 'roles' => ['ADMINISTRATEUR', 'SERVICE_ACHAT', 'COMMERCIAL', 'RESPONSABLE_STOCK'], 'children' => [
            ['label' => 'Articles', 'url' => 'referentiels/articles'], ['label' => 'Unités', 'url' => 'referentiels/unites'], ['label' => 'Taux de TVA', 'url' => 'referentiels/taux-tva'],
            ['label' => 'Centres de coût', 'url' => 'referentiels/centres-cout'], ['label' => 'Entrepôts', 'url' => 'referentiels/entrepots'], ['label' => 'Fournisseurs', 'url' => 'referentiels/fournisseurs'], ['label' => 'Clients', 'url' => 'referentiels/clients'],
        ]],
        ['label' => 'Stock', 'url' => site_url('stock'), 'roles' => ['ADMINISTRATEUR', 'SERVICE_ACHAT', 'MAGASINIER', 'COMMERCIAL', 'RESPONSABLE_STOCK'], 'children' => [
            ['label' => 'Soldes', 'url' => 'stock'], ['label' => 'Mouvements', 'url' => 'stock/mouvements'], ['label' => 'Opérations (transferts, rebuts)', 'url' => 'stock/operations', 'roles' => ['MAGASINIER', 'RESPONSABLE_STOCK']], ['label' => 'Inventaires', 'url' => 'stock/inventaires', 'roles' => ['MAGASINIER', 'RESPONSABLE_STOCK']], ['label' => 'Nouveau mouvement', 'url' => 'stock/mouvement/nouveau', 'roles' => ['MAGASINIER', 'RESPONSABLE_STOCK']],
        ]],
        ['label' => 'Ventes', 'url' => site_url('ventes/devis'), 'roles' => ['COMMERCIAL', 'FINANCE'], 'children' => [
            ['label' => 'Devis clients', 'url' => 'ventes/devis', 'roles' => ['COMMERCIAL', 'FINANCE']],
            ['label' => 'Nouveau devis', 'url' => 'ventes/devis/nouveau', 'roles' => ['COMMERCIAL']],
            ['label' => 'Préparation / livraisons', 'url' => 'ventes/livraisons', 'roles' => ['COMMERCIAL']],
            ['label' => 'Facturation / encaissements', 'url' => 'ventes/facturation', 'roles' => ['COMMERCIAL', 'FINANCE']],
        ]],
    ];
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark" aria-label="Navigation principale">
        <div class="container">
            <a class="navbar-brand" href="<?= site_url('/') ?>">Achat <span class="text-info">·</span> Gestion</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Afficher le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavigation">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php foreach ($menu as $item): ?>
                        <?php if ($item['roles'] === [] || array_intersect($codesRoles, $item['roles']) !== []): ?>
                            <?php if (! empty($item['children'])): ?>
                                <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= esc($item['label']) ?></a><ul class="dropdown-menu"><?php foreach ($item['children'] as $child): ?><?php if (! isset($child['roles']) || array_intersect($codesRoles, $child['roles']) !== []): ?><li><a class="dropdown-item" href="<?= site_url($child['url']) ?>"><?= esc($child['label']) ?></a></li><?php endif ?><?php endforeach ?></ul></li>
                            <?php else: ?>
                                <li class="nav-item"><a class="nav-link" href="<?= esc($item['url']) ?>"><?= esc($item['label']) ?></a></li>
                            <?php endif ?>
                        <?php endif ?>
                    <?php endforeach ?>
                </ul>
                <?php if ($utilisateurConnecte !== null): ?>
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                        <?php if (service('authorization')->can($utilisateurConnecte, 'utilisateurs.gerer')): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('admin/utilisateurs')) ?>">Utilisateurs</a></li>
                        <?php endif ?>
                        <?php if (service('authorization')->can($utilisateurConnecte, 'parametres.gerer')): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('admin/parametres')) ?>">Paramètres</a></li>
                        <?php endif ?>
                        <?php if (service('authorization')->can($utilisateurConnecte, 'audit.consulter')): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('admin/audit')) ?>">Journal d'audit</a></li>
                        <?php endif ?>
                        <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('delegations')) ?>">Délégations</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('notifications')) ?>">Notifications<?php $nbNotifications=service('notifications')->liste((int)$utilisateurConnecte['id'],true); if(count($nbNotifications)>0): ?> <span class="badge text-bg-warning"><?= count($nbNotifications) ?></span><?php endif ?></a></li>
                        <?php if (service('authorization')->can($utilisateurConnecte, 'rapport.consulter')): ?><li class="nav-item"><a class="nav-link" href="<?= esc(site_url('rapports')) ?>">États / exports</a></li><?php endif ?>
                        <li class="nav-item"><a class="nav-link" href="<?= esc(site_url('profil')) ?>"><?= esc($utilisateurConnecte['nom']) ?> <small>(<?= esc($codesRoles[0] ?? 'Utilisateur') ?>)</small></a></li>
                        <li class="nav-item">
                            <?= form_open(site_url('deconnexion'), ['class' => 'd-inline']) ?>
                                <button type="submit" class="btn btn-sm btn-outline-light">Déconnexion</button>
                            <?= form_close() ?>
                        </li>
                    </ul>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-light" href="<?= esc(site_url('connexion')) ?>">Connexion</a>
                <?php endif ?>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-lg-5">
        <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $style): ?>
            <?php if (session()->getFlashdata($key)): ?>
                <div class="alert alert-<?= $style ?> alert-dismissible fade show" role="alert">
                    <?= esc(session()->getFlashdata($key)) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif ?>
        <?php endforeach ?>

        <?= $this->renderSection('content') ?>
    </main>

    <footer class="border-top py-3 mt-4">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-1 small text-secondary">
            <span>Gestion des achats, ventes et stocks</span>
            <span>&copy; <?= date('Y') ?> · Application interne</span>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
