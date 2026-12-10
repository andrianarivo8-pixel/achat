<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <p class="text-uppercase small fw-semibold text-success mb-2">Espace de gestion</p>
        <h1 class="page-heading display-6 fw-bold mb-4">Bienvenue dans Achat · Vente · Stock</h1>

        <div class="card welcome-card shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <h2 class="h4">Votre espace de travail est prêt</h2>
                <p class="text-secondary mb-4">Cette application regroupera le suivi des demandes d'achat, des ventes et des mouvements de stock.</p>
                <div class="row g-3">
                    <div class="col-md-4"><div class="h-100 rounded border bg-light p-3"><h3 class="h6 fw-bold">Achats</h3><p class="small text-secondary mb-0">Demandes, consultations fournisseurs et commandes.</p></div></div>
                    <div class="col-md-4"><div class="h-100 rounded border bg-light p-3"><h3 class="h6 fw-bold">Ventes</h3><p class="small text-secondary mb-0">Devis, commandes clients et livraisons.</p></div></div>
                    <div class="col-md-4"><div class="h-100 rounded border bg-light p-3"><h3 class="h6 fw-bold">Stock</h3><p class="small text-secondary mb-0">Disponibilités par article et entrepôt.</p></div></div>
                </div>
                <p class="small text-secondary mt-4 mb-0">Les accès et le menu par rôle seront reliés à l'authentification prévue au module M2.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
