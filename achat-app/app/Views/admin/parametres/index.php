<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $anciennes = old('parametres'); $anciennes = is_array($anciennes) ? $anciennes : []; ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 page-heading mb-1">Paramètres</h1>
        <p class="text-secondary mb-0">Seuils, tolérances, TVA et options générales.</p>
    </div>
</div>

<?= form_open(site_url('admin/parametres')) ?>
    <?php foreach ($config->groupes as $codeGroupe => $groupe): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h2 class="h5 mb-1"><?= esc($groupe['libelle']) ?></h2>
                <p class="small text-secondary mb-0"><?= esc($groupe['description']) ?></p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($groupe['parametres'] as $cle => $definition): ?>
                        <?php
                        $type   = $definition['type'] ?? 'texte';
                        $valeur = $anciennes[$cle] ?? ($valeurs[$cle] ?? ($definition['defaut'] ?? ''));
                        $id     = 'parametre_' . preg_replace('/[^a-z0-9_]/', '_', $cle);
                        ?>
                        <div class="col-md-6">
                            <?php if ($type === 'booleen'): ?>
                                <?php $actif = in_array(mb_strtolower((string) $valeur), ['1', 'true', 'oui', 'on'], true); ?>
                                <input type="hidden" name="parametres[<?= esc($cle) ?>]" value="0">
                                <div class="form-check mt-4 pt-2">
                                    <input class="form-check-input" type="checkbox" value="1"
                                           id="<?= esc($id) ?>" name="parametres[<?= esc($cle) ?>]"
                                           <?= $actif ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="<?= esc($id) ?>">
                                        <?= esc($definition['libelle']) ?>
                                    </label>
                                </div>
                            <?php else: ?>
                                <label for="<?= esc($id) ?>" class="form-label"><?= esc($definition['libelle']) ?></label>
                                <?php if ($type === 'entier' || $type === 'decimal'): ?>
                                    <input type="number"
                                           step="<?= $type === 'entier' ? '1' : '0.01' ?>"
                                           min="<?= esc($definition['min'] ?? '') ?>"
                                           max="<?= esc($definition['max'] ?? '') ?>"
                                           class="form-control" id="<?= esc($id) ?>"
                                           name="parametres[<?= esc($cle) ?>]"
                                           value="<?= esc($valeur) ?>">
                                <?php else: ?>
                                    <input type="text" class="form-control" id="<?= esc($id) ?>"
                                           name="parametres[<?= esc($cle) ?>]"
                                           value="<?= esc($valeur) ?>">
                                <?php endif ?>
                            <?php endif ?>

                            <?php if (! empty($definition['aide'])): ?>
                                <div class="form-text"><?= esc($definition['aide']) ?></div>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    <?php endforeach ?>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-success">Enregistrer les paramètres</button>
        <a href="<?= esc(site_url('/')) ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
<?= form_close() ?>
<?= $this->endSection() ?>
