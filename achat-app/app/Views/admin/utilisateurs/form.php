<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$estModification = $utilisateur !== null;
$action = $estModification
    ? site_url('admin/utilisateurs/' . $utilisateur['id'] . '/modifier')
    : site_url('admin/utilisateurs/nouveau');
$rolesSelectionnes = array_map('intval', array_column($utilisateur['roles'] ?? [], 'id'));
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 page-heading mb-0"><?= esc($title) ?></h1>
            <a href="<?= esc(site_url('admin/utilisateurs')) ?>" class="btn btn-sm btn-outline-secondary">Retour</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <?= form_open($action) ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom"
                                   value="<?= esc(old('nom') ?? ($utilisateur['nom'] ?? '')) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="courriel" class="form-label">Courriel</label>
                            <input type="email" class="form-control" id="courriel" name="courriel"
                                   value="<?= esc(old('courriel') ?? ($utilisateur['courriel'] ?? '')) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="direction_id" class="form-label">Direction</label>
                            <select class="form-select" id="direction_id" name="direction_id">
                                <option value="">— Aucune —</option>
                                <?php foreach ($directions as $direction): ?>
                                    <option value="<?= esc($direction['id']) ?>"
                                        <?= (int) old('direction_id', $utilisateur['direction_id'] ?? 0) === (int) $direction['id'] ? 'selected' : '' ?>>
                                        <?= esc($direction['nom']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <?php if (! $estModification): ?>
                            <div class="col-md-6">
                                <label for="mot_de_passe" class="form-label">Mot de passe initial</label>
                                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" required autocomplete="new-password">
                                <div class="form-text">Minimum 12 caractères, majuscule, minuscule, chiffre et caractère spécial.</div>
                            </div>
                        <?php endif ?>

                        <div class="col-12">
                            <fieldset>
                                <legend class="form-label fs-6">Rôles</legend>
                                <div class="row g-2">
                                    <?php foreach ($roles as $role): ?>
                                        <div class="col-md-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                       id="role_<?= esc($role['id']) ?>" name="roles[]"
                                                       value="<?= esc($role['id']) ?>"
                                                    <?= in_array((int) $role['id'], $rolesSelectionnes, true) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="role_<?= esc($role['id']) ?>">
                                                    <?= esc($role['libelle']) ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            </fieldset>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-success"><?= $estModification ? 'Enregistrer' : 'Créer l\'utilisateur' ?></button>
                        <a href="<?= esc(site_url('admin/utilisateurs')) ?>" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
