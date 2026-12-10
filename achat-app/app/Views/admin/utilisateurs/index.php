<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 page-heading mb-1">Utilisateurs</h1>
        <p class="text-secondary mb-0">Comptes, rôles et rattachement à une direction.</p>
    </div>
    <a href="<?= esc(site_url('admin/utilisateurs/nouveau')) ?>" class="btn btn-success">Nouvel utilisateur</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Courriel</th>
                    <th scope="col">Direction</th>
                    <th scope="col">Rôles</th>
                    <th scope="col">Statut</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($utilisateur['nom']) ?></td>
                        <td><?= esc($utilisateur['courriel']) ?></td>
                        <td><?= esc($utilisateur['direction_nom'] ?? '—') ?></td>
                        <td>
                            <?php foreach ($utilisateur['roles'] as $role): ?>
                                <span class="badge text-bg-secondary"><?= esc($role['libelle']) ?></span>
                            <?php endforeach ?>
                        </td>
                        <td>
                            <?php if ($utilisateur['actif']): ?>
                                <span class="badge text-bg-success">Actif</span>
                            <?php else: ?>
                                <span class="badge text-bg-danger">Désactivé</span>
                            <?php endif ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary"
                               href="<?= esc(site_url('admin/utilisateurs/' . $utilisateur['id'] . '/modifier')) ?>">Modifier</a>
                            <?= form_open(site_url('admin/utilisateurs/' . $utilisateur['id'] . '/basculer'), ['class' => 'd-inline']) ?>
                                <button type="submit" class="btn btn-sm <?= $utilisateur['actif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                    <?= $utilisateur['actif'] ? 'Désactiver' : 'Réactiver' ?>
                                </button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
