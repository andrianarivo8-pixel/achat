<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h1><?= esc($titre) ?></h1>
<?php if (session('error')): ?><div class="alert alert-danger"><?= esc(session('error')) ?></div><?php endif ?>
<form method="post" action="<?= site_url('referentiels/'.$type.($ligne ? '/'.$ligne['id'].'/modifier' : '')) ?>" class="row g-3"><?= csrf_field() ?>
<?php foreach ($champs as $champ): if ($champ === 'actif'): ?><div class="col-12 form-check"><input type="checkbox" class="form-check-input" name="actif" value="1" <?= ($ligne === null || !empty($ligne['actif'])) ? 'checked' : '' ?>><label class="form-check-label">Actif</label></div><?php else: ?><div class="col-md-6"><label class="form-label" for="<?= esc($champ) ?>"><?= esc(ucwords(str_replace('_',' ',$champ))) ?></label><input class="form-control" id="<?= esc($champ) ?>" name="<?= esc($champ) ?>" value="<?= esc((string) old($champ, $ligne[$champ] ?? '')) ?>" <?= in_array($champ,['adresse'],true) ? '' : 'required' ?>></div><?php endif; endforeach ?>
<div class="col-12"><button class="btn btn-primary">Enregistrer</button> <a class="btn btn-secondary" href="<?= site_url('referentiels/'.$type) ?>">Annuler</a></div></form>
<?= $this->endSection() ?>
