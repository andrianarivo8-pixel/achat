<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<h1 class="page-heading">Mon profil</h1>
<div class="card">
    <div class="card-body">
        <h2 class="h4"><?= esc($utilisateur['nom']) ?></h2>
        <p class="mb-1"><strong>Courriel :</strong> <?= esc($utilisateur['courriel']) ?></p>
        <p class="mb-1"><strong>Direction :</strong> <?= esc($utilisateur['direction']['nom'] ?? 'Non renseignée') ?></p>
        <p><strong>Rôles :</strong> <?php foreach ($utilisateur['roles'] as $role): ?><span class="badge text-bg-primary me-1"><?= esc($role['libelle']) ?></span><?php endforeach ?></p><a class="btn btn-outline-primary" href="<?= site_url('mot-de-passe') ?>">Changer mon mot de passe</a>
    </div>
</div>
<h2 class="h5 mt-4">Droits fonctionnels</h2>
<div class="d-flex flex-wrap gap-2"><?php foreach ($utilisateur['permissions'] as $permission): ?><span class="badge text-bg-light border"><?= esc($permission) ?></span><?php endforeach ?></div>
<?= $this->endSection() ?>