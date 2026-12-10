<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h1 class="page-heading">Approbations à traiter</h1>
<p class="text-secondary">Documents qui attendent votre décision.</p>
<?php if ($seuils !== []): ?><p class="small text-secondary">Seuils : <?php foreach ($seuils as $s): ?><?= esc($s['role_code']) ?> à partir de <?= esc($s['montant_min']) ?> Ar<?= $s['montant_max'] !== null ? ' jusqu’à '.esc($s['montant_max']).' Ar' : '' ?> ; <?php endforeach ?></p><?php endif ?>
<?php if ($approbations === []): ?><div class="alert alert-info">Aucune approbation en attente.</div><?php else: ?>
<div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>DA</th><th>Fournisseur</th><th>Étape</th><th>Décision</th><th>Motif / priorité</th></tr></thead><tbody>
<?php foreach ($approbations as $a): ?><tr><td><?= esc($a['numero']) ?></td><td><?= esc($a['fournisseur_nom']) ?></td><td><?= number_format((float)$a['montant_ht'],2,',',' ') ?> Ar HT</td><td><?= esc($a['role_requis']) ?></td><td><form method="post" action="<?= site_url('achats/approbations/'.$a['id'].'/decider') ?>"><?= csrf_field() ?><div class="d-flex gap-1"><select class="form-select form-select-sm" name="decision"><option value="APPROUVE">Approuver</option><option value="RETOUR">Retour</option><option value="REJETEE">Rejeter</option></select><?php if ($a['role_requis']==='FINANCE'): ?><select class="form-select form-select-sm" name="priorite_finance" required><option value="">Priorité</option><option value="DISPONIBILITE">Disponibilité</option><option value="PAIEMENT">Paiement</option></select><?php endif ?><input class="form-control form-control-sm" name="motif" placeholder="Motif si retour/rejet"><button class="btn btn-sm btn-primary">Valider</button></div></form></td><td>Étape <?= esc($a['etape']) ?><details><summary>Historique</summary><?php foreach ($a['historique'] as $h): ?><div><?= esc($h['role_requis']) ?> : <?= esc($h['decision'] ?? 'En attente') ?><?= $h['motif'] ? ' — '.esc($h['motif']) : '' ?></div><?php endforeach ?></details></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
<?= $this->endSection() ?>
