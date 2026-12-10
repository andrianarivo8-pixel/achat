<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 page-heading mb-1">Mes délégations</h1>
        <p class="text-secondary mb-0">Délégations temporaires d'approbation.</p>
    </div>
    <a href="<?= esc(site_url('delegations/nouvelle')) ?>" class="btn btn-success">Nouvelle délégation</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Délégations reçues (actives)</div>
            <ul class="list-group list-group-flush">
                <?php if ($recues === []): ?>
                    <li class="list-group-item text-secondary">Aucune délégation active reçue.</li>
                <?php endif ?>
                <?php foreach ($recues as $delegation): ?>
                    <li class="list-group-item">
                        <div class="fw-semibold"><?= esc($delegation['delegant_nom']) ?></div>
                        <div class="small text-secondary">
                            Du <?= esc($delegation['date_debut']) ?>
                            au <?= esc($delegation['date_fin'] ?? 'sans terme') ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Délégations accordées</div>
            <ul class="list-group list-group-flush">
                <?php if ($accordees === []): ?>
                    <li class="list-group-item text-secondary">Vous n'avez accordé aucune délégation.</li>
                <?php endif ?>
                <?php foreach ($accordees as $delegation): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold"><?= esc($delegation['delegataire_nom']) ?></div>
                            <div class="small text-secondary">
                                Du <?= esc($delegation['date_debut']) ?>
                                au <?= esc($delegation['date_fin'] ?? 'sans terme') ?>
                            </div>
                        </div>
                        <?= form_open(site_url('delegations/' . $delegation['id'] . '/supprimer')) ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                        <?= form_close() ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
