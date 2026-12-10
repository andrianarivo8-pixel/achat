<?php
/**
 * Composant réutilisable : historique d'un document (M3.9).
 *
 * Variables attendues :
 * - array $historique : lignes de historique_statuts, avec idéalement
 *   ancien_statut, nouveau_statut, motif, cree_le, utilisateur_nom.
 * - string|null $titre : titre facultatif du panneau.
 */
$workflows = config('Workflows');
$titre     = $titre ?? 'Historique du document';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold"><?= esc($titre) ?></div>
    <?php if (empty($historique)): ?>
        <div class="card-body text-secondary">Aucun changement de statut enregistré.</div>
    <?php else: ?>
        <ol class="list-group list-group-flush">
            <?php foreach ($historique as $ligne): ?>
                <li class="list-group-item">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-1">
                        <div>
                            <?php if (! empty($ligne['ancien_statut'])): ?>
                                <span class="badge text-bg-light border"><?= esc($workflows->libelle((string) $ligne['ancien_statut'])) ?></span>
                                <span class="text-secondary">→</span>
                            <?php endif ?>
                            <span class="badge text-bg-success"><?= esc($workflows->libelle((string) $ligne['nouveau_statut'])) ?></span>
                        </div>
                        <div class="small text-secondary text-md-end">
                            <?= esc($ligne['cree_le'] ?? '') ?>
                            <?php if (! empty($ligne['utilisateur_nom'])): ?>
                                · <?= esc($ligne['utilisateur_nom']) ?>
                            <?php endif ?>
                        </div>
                    </div>
                    <?php if (! empty($ligne['motif'])): ?>
                        <div class="small mt-1"><span class="text-secondary">Motif :</span> <?= esc($ligne['motif']) ?></div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>
    <?php endif ?>
</div>
