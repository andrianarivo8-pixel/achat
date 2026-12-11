<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h1 class="page-heading">Tableau de bord</h1>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-secondary">Notifications non lues</div><div class="display-6"><?= esc($dashboard['non_lues']) ?></div><a href="<?= site_url('notifications') ?>">Voir les notifications</a></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-secondary">Articles sous le minimum</div><div class="display-6"><?= count($dashboard['ruptures']) ?></div><a href="<?= site_url('stock') ?>">Voir le stock</a></div></div></div>
</div>
<h2 class="h5">Alertes de stock</h2>
<?php if($dashboard['ruptures']===[]): ?><p class="text-secondary">Aucune alerte.</p><?php else: ?><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Article</th><th>Entrepôt</th><th>Stock</th><th>Minimum</th></tr></thead><tbody><?php foreach($dashboard['ruptures'] as $a): ?><tr><td><?= esc($a['code'].' — '.$a['libelle']) ?></td><td><?= esc($a['entrepot_code']) ?></td><td><?= esc($a['quantite_physique']) ?></td><td><?= esc($a['stock_minimum']) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
<h2 class="h5 mt-4">À traiter</h2>
<?php if($notifications===[]): ?><p class="text-secondary">Rien à traiter.</p><?php else: ?><ul><?php foreach($notifications as $n): ?><li><?= esc($n['message']) ?></li><?php endforeach ?></ul><?php endif ?>
<?= $this->endSection() ?>
