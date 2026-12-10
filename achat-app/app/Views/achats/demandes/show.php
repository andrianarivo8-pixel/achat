<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between"><h1><?= esc($demande['numero']) ?></h1><span class="badge text-bg-secondary align-self-center"><?= esc($demande['statut']) ?></span></div>
<?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif ?>
<?php if (session('error')): ?><div class="alert alert-danger"><?= esc(session('error')) ?></div><?php endif ?>
<p>Demandeur : <?= esc($demande['demandeur_nom'] ?? $demande['demandeur_id']) ?> · Centre : <?= esc($demande['centre_nom'] ?? '—') ?> · Justification : <?= esc($demande['justification'] ?? '') ?></p><?php if ((float)($demande['montant_offre_retenue_ht'] ?? 0) > 0): ?><div class="alert alert-info"><strong>Montant de l’offre retenue :</strong> <?= number_format((float)$demande['montant_offre_retenue_ht'],2,',',' ') ?> Ar HT</div><?php endif ?>
<table class="table"><thead><tr><th>Article</th><th>Libellé</th><th>Quantité</th><th>Unité</th></tr></thead><tbody>
<?php foreach ($demande['lignes'] as $l): ?><tr><td><?= esc($l['article_code'] ?? '—') ?></td><td><?= esc($l['article_libelle'] ?? $l['libelle_libre'] ?? '') ?></td><td><?= esc($l['quantite']) ?></td><td><?= esc($l['unite_code']) ?></td></tr><?php endforeach ?>
</tbody></table>
<div class="d-flex gap-2">
<?php if (service('authorization')->can(service('auth')->utilisateur(), 'offre.consulter')): ?><a class="btn btn-outline-secondary" href="<?= site_url('achats/offres?da_id='.$demande['id']) ?>">Offres fournisseurs</a><?php endif ?>
<?php if ($demande['statut'] === 'APPROUVE' && service('authorization')->can(service('auth')->utilisateur(), 'bon_commande.creer')): ?><a class="btn btn-success" href="<?= site_url('achats/bons-commande/nouveau?da_id='.$demande['id']) ?>">Créer le BC</a><?php endif ?>
<?php if ($demande['statut'] === 'BROUILLON'): ?><a class="btn btn-outline-primary" href="<?= site_url('achats/demandes/'.$demande['id'].'/modifier') ?>">Modifier</a><form method="post" action="<?= site_url('achats/demandes/'.$demande['id'].'/soumettre') ?>"><?= csrf_field() ?><button class="btn btn-primary">Soumettre</button></form><?php endif ?>
<?php if (! in_array($demande['statut'], ['COMMANDE','ANNULEE','REJETEE','SERVIE'], true)): ?><form method="post" action="<?= site_url('achats/demandes/'.$demande['id'].'/annuler') ?>"><?= csrf_field() ?><input type="hidden" name="motif" value="Annulation demandée"><button class="btn btn-outline-danger">Annuler</button></form><?php endif ?>
</div>
<hr><h2 class="h5">Historique</h2><ul><?php foreach ($historique as $h): ?><li><?= esc($h['ancien_statut'] ?? '') ?> → <?= esc($h['nouveau_statut']) ?> (<?= esc($h['cree_le']) ?>)</li><?php endforeach ?></ul>
<?= $this->endSection() ?>
