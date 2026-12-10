<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h1 class="page-heading">Réceptions fournisseur</h1>
<h2 class="h5">BC à réceptionner</h2>
<?php if ($bons === []): ?><div class="alert alert-info">Aucun BC à réceptionner. Le Service Achat doit d’abord créer puis envoyer un BC.</div><?php endif ?>
<table class="table table-striped"><thead><tr><th>BC</th><th>Fournisseur</th><th>Statut</th><th></th></tr></thead><tbody>
<?php foreach($bons as $bc): ?><tr><td><?= esc($bc['numero']) ?></td><td><?= esc($bc['fournisseur_nom']) ?></td><td><?= esc($bc['statut']) ?></td><td><a class="btn btn-sm btn-primary" href="<?= site_url('achats/receptions/nouveau?bc_id='.$bc['id']) ?>">Nouvelle réception</a></td></tr><?php endforeach ?>
</tbody></table>
<h2 class="h5 mt-4">Réceptions saisies</h2>
<table class="table table-striped"><thead><tr><th>Réception</th><th>BC</th><th>BL fournisseur</th><th>Statut</th><th></th></tr></thead><tbody>
<?php foreach($receptions as $r): ?><tr><td>#<?= esc($r['id']) ?></td><td><?= esc($r['bc_numero']) ?></td><td><?= esc($r['numero_bl_fournisseur']??'—') ?></td><td><?= esc($r['statut']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= site_url('achats/receptions/'.$r['id']) ?>">Ouvrir</a></td></tr><?php endforeach ?>
</tbody></table>
<?= $this->endSection() ?>
