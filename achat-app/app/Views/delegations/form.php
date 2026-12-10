<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 page-heading mb-0">Nouvelle délégation</h1>
            <a href="<?= esc(site_url('delegations')) ?>" class="btn btn-sm btn-outline-secondary">Retour</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <p class="text-secondary">
                    Vous pouvez déléguer temporairement vos approbations à un utilisateur actif.
                    La séparation des tâches reste appliquée.
                </p>

                <?= form_open(site_url('delegations')) ?>

                    <div class="mb-3">
                        <label for="a_utilisateur_id" class="form-label">Délégataire</label>
                        <select class="form-select" id="a_utilisateur_id" name="a_utilisateur_id" required>
                            <option value="">— Choisir —</option>
                            <?php foreach ($autres as $utilisateur): ?>
                                <option value="<?= esc($utilisateur['id']) ?>">
                                    <?= esc($utilisateur['nom'] . ' (' . $utilisateur['courriel'] . ')') ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="date_debut" class="form-label">Date de début</label>
                            <input type="date" class="form-control" id="date_debut" name="date_debut"
                                   value="<?= esc(old('date_debut') ?? $aujourdhui) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="date_fin" class="form-label">Date de fin (optionnelle)</label>
                            <input type="date" class="form-control" id="date_fin" name="date_fin"
                                   value="<?= esc(old('date_fin') ?? '') ?>">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success">Enregistrer</button>
                        <a href="<?= esc(site_url('delegations')) ?>" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
