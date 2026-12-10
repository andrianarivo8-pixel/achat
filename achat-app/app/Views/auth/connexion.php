<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm welcome-card">
            <div class="card-body p-4 p-lg-5">
                <p class="text-uppercase small fw-semibold text-success mb-2">Espace sécurisé</p>
                <h1 class="h3 page-heading mb-4">Connexion</h1>

                <?= form_open(site_url('connexion')) ?>

                    <div class="mb-3">
                        <label for="courriel" class="form-label">Courriel</label>
                        <input type="email" class="form-control" id="courriel" name="courriel"
                               value="<?= esc(old('courriel') ?? '') ?>" required autofocus autocomplete="username">
                    </div>

                    <div class="mb-4">
                        <label for="mot_de_passe" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe"
                               required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn btn-success w-100">Se connecter</button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
