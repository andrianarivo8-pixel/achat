<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h3 page-heading mb-1">Journal d'audit</h1>
        <p class="text-secondary mb-0">Traçabilité des actions applicatives — journal en lecture seule.</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <?= form_open(site_url('admin/audit'), ['method' => 'get', 'class' => 'row g-2 align-items-end']) ?>
            <div class="col-md-3">
                <label for="f_utilisateur" class="form-label small">Utilisateur</label>
                <select class="form-select form-select-sm" id="f_utilisateur" name="utilisateur_id">
                    <option value="">Tous</option>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <option value="<?= esc($utilisateur['id']) ?>"
                            <?= (int) ($filtres['utilisateur_id'] ?? 0) === (int) $utilisateur['id'] ? 'selected' : '' ?>>
                            <?= esc($utilisateur['nom']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="f_entite" class="form-label small">Entité</label>
                <select class="form-select form-select-sm" id="f_entite" name="entite">
                    <option value="">Toutes</option>
                    <?php foreach ($entites as $entite): ?>
                        <option value="<?= esc($entite) ?>" <?= ($filtres['entite'] ?? '') === $entite ? 'selected' : '' ?>>
                            <?= esc($entite) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="f_action" class="form-label small">Action</label>
                <select class="form-select form-select-sm" id="f_action" name="action">
                    <option value="">Toutes</option>
                    <?php foreach ($actions as $action): ?>
                        <option value="<?= esc($action) ?>" <?= ($filtres['action'] ?? '') === $action ? 'selected' : '' ?>>
                            <?= esc($action) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="f_debut" class="form-label small">Du</label>
                <input type="date" class="form-control form-control-sm" id="f_debut" name="date_debut"
                       value="<?= esc($filtres['date_debut'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label for="f_fin" class="form-label small">Au</label>
                <input type="date" class="form-control form-control-sm" id="f_fin" name="date_fin"
                       value="<?= esc($filtres['date_fin'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label for="f_q" class="form-label small">Recherche</label>
                <input type="search" class="form-control form-control-sm" id="f_q" name="q"
                       value="<?= esc($filtres['q'] ?? '') ?>" placeholder="Action, entité, motif, utilisateur…">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success">Filtrer</button>
                <a href="<?= esc(site_url('admin/audit')) ?>" class="btn btn-sm btn-outline-secondary">Réinitialiser</a>
            </div>
        <?= form_close() ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Utilisateur</th>
                    <th scope="col">Action</th>
                    <th scope="col">Entité</th>
                    <th scope="col">ID</th>
                    <th scope="col">IP</th>
                    <th scope="col">Motif</th>
                    <th scope="col">Détails</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultat['lignes'] === []): ?>
                    <tr><td colspan="8" class="text-secondary text-center py-4">Aucune entrée pour ces filtres.</td></tr>
                <?php endif ?>
                <?php foreach ($resultat['lignes'] as $ligne): ?>
                    <tr>
                        <td class="text-nowrap small"><?= esc($ligne['cree_le']) ?></td>
                        <td class="small">
                            <?= esc($ligne['utilisateur_nom'] ?? 'Système') ?>
                            <?php if (! empty($ligne['utilisateur_courriel'])): ?>
                                <div class="text-secondary"><?= esc($ligne['utilisateur_courriel']) ?></div>
                            <?php endif ?>
                        </td>
                        <td><span class="badge text-bg-secondary"><?= esc($ligne['action']) ?></span></td>
                        <td class="small"><?= esc($ligne['entite']) ?></td>
                        <td class="small"><?= esc($ligne['entite_id'] ?? '—') ?></td>
                        <td class="small"><?= esc($ligne['adresse_ip'] ?? '—') ?></td>
                        <td class="small"><?= esc($ligne['motif'] ?? '—') ?></td>
                        <td>
                            <?php if (! empty($ligne['valeur_avant']) || ! empty($ligne['valeur_apres'])): ?>
                                <details>
                                    <summary class="small">Voir</summary>
                                    <?php if (! empty($ligne['valeur_avant'])): ?>
                                        <div class="small text-secondary mt-1">Avant</div>
                                        <pre class="small bg-light border rounded p-2 mb-1"><?= esc($ligne['valeur_avant']) ?></pre>
                                    <?php endif ?>
                                    <?php if (! empty($ligne['valeur_apres'])): ?>
                                        <div class="small text-secondary mt-1">Après</div>
                                        <pre class="small bg-light border rounded p-2 mb-0"><?= esc($ligne['valeur_apres']) ?></pre>
                                    <?php endif ?>
                                </details>
                            <?php else: ?>
                                <span class="text-secondary">—</span>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if ($resultat['pages'] > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <?php
            $parametresPage = array_filter([
                'utilisateur_id' => $filtres['utilisateur_id'] ?? null,
                'entite'         => $filtres['entite'] ?? null,
                'action'         => $filtres['action'] ?? null,
                'date_debut'     => $filtres['date_debut'] ?? null,
                'date_fin'       => $filtres['date_fin'] ?? null,
                'q'              => $filtres['q'] ?? null,
            ], static fn ($v) => $v !== null && $v !== '');
            ?>
            <span class="small text-secondary">
                Page <?= esc($resultat['page']) ?> / <?= esc($resultat['pages']) ?>
                — <?= esc($resultat['total']) ?> entrée(s)
            </span>
            <div class="d-flex gap-2">
                <?php if ($resultat['page'] > 1): ?>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="<?= esc(site_url('admin/audit') . '?' . http_build_query($parametresPage + ['page' => $resultat['page'] - 1])) ?>">Précédent</a>
                <?php endif ?>
                <?php if ($resultat['page'] < $resultat['pages']): ?>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="<?= esc(site_url('admin/audit') . '?' . http_build_query($parametresPage + ['page' => $resultat['page'] + 1])) ?>">Suivant</a>
                <?php endif ?>
            </div>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
