<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $authConfig = config('Auth'); ?>
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <h1 class="h3 page-heading mb-3">Changer mon mot de passe</h1>
                <p class="text-secondary">
                    Minimum <?= esc($authConfig->longueurMinimale) ?> caractères,
                    avec majuscule, minuscule, chiffre et caractère spécial.
                </p>

                <?= form_open(site_url('mot-de-passe')) ?>

                    <div class="mb-3">
                        <label for="mot_de_passe_actuel" class="form-label">Mot de passe actuel</label>
                        <input type="password" class="form-control" id="mot_de_passe_actuel"
                               name="mot_de_passe_actuel" required autocomplete="current-password">
                    </div>

                    <div class="mb-3">
                        <label for="nouveau_mot_de_passe" class="form-label">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="nouveau_mot_de_passe"
                               name="nouveau_mot_de_passe" required autocomplete="new-password">
                    </div>

                    <div class="mb-4">
                        <label for="confirmation" class="form-label">Confirmer le nouveau mot de passe</label>
                        <input type="password" class="form-control" id="confirmation"
                               name="confirmation" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-success">Enregistrer</button>
                    <a href="<?= esc(site_url('/')) ?>" class="btn btn-outline-secondary">Annuler</a>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
