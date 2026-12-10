<?php
/**
 * Composant réutilisable : documents liés (M3.9).
 *
 * Variables attendues :
 * - array $documentsLies : chaque entrée contient au minimum
 *   type_document, numero, statut. Une clé url est facultative.
 * - string|null $titre : titre facultatif du panneau.
 */
$workflows = config('Workflows');
$titre     = $titre ?? 'Documents liés';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold"><?= esc($titre) ?></div>
    <?php if (empty($documentsLies)): ?>
        <div class="card-body text-secondary">Aucun document lié.</div>
    <?php else: ?>
        <ul class="list-group list-group-flush">
            <?php foreach ($documentsLies as $document): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <span class="fw-semibold"><?= esc($document['numero'] ?? '—') ?></span>
                        <span class="small text-secondary"><?= esc($document['type_document'] ?? '') ?></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-light border">
                            <?= esc($workflows->libelle((string) ($document['statut'] ?? ''))) ?>
                        </span>
                        <?php if (! empty($document['url'])): ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= esc($document['url']) ?>">Ouvrir</a>
                        <?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</div>
