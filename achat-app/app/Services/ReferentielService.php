<?php
namespace App\Services;

use App\Exceptions\DoublonDetecte;
use App\Models\ReferentielModel;
use RuntimeException;

class ReferentielService extends BaseService
{
    /** @param array<string,mixed> $data */
    public function creer(ReferentielModel $model, array $data): int
    {
        if (! $model->insert($data)) throw new RuntimeException(implode(' ', $model->errors()));
        return (int) $model->getInsertID();
    }

    /** @param array<string,mixed> $data */
    public function modifier(ReferentielModel $model, int $id, array $data): void
    {
        if (! $model->find($id)) throw new RuntimeException('Référentiel introuvable.');
        if (! $model->update($id, $data)) throw new RuntimeException(implode(' ', $model->errors()));
    }

    public function basculer(ReferentielModel $model, int $id): void
    {
        $ligne = $model->find($id);
        if (! $ligne || ! array_key_exists('actif', $ligne)) throw new RuntimeException('Référentiel introuvable.');
        $model->update($id, ['actif' => ! $this->versBool($ligne['actif']), 'modifie_le' => date('Y-m-d H:i:s')]);
    }

    public function supprimer(ReferentielModel $model, int $id): void
    {
        if (! $model->find($id)) throw new RuntimeException('Référentiel introuvable.');
        try {
            if (! $model->delete($id)) throw new RuntimeException('Suppression impossible.');
        } catch (\Throwable $e) {
            throw new RuntimeException('Ce référentiel est utilisé : désactivez-le au lieu de le supprimer.', 0, $e);
        }
    }

    /** @return array{importes:int, erreurs:list<array{ligne:int,erreur:string}>} */
    public function importerCsv(ReferentielModel $model, string $fichier, array $colonnes): array
    {
        $handle = fopen($fichier, 'rb');
        if ($handle === false) throw new RuntimeException('Le fichier CSV est illisible.');
        $importes = 0; $erreurs = []; $ligne = 0;
        $entete = fgetcsv($handle, 0, ';'); $ligne++;
        if ($entete === false) throw new RuntimeException('Le fichier CSV est vide.');
        while (($valeurs = fgetcsv($handle, 0, ';')) !== false) {
            $ligne++;
            if (count(array_filter($valeurs, static fn($v) => trim((string) $v) !== '')) === 0) continue;
            $data = [];
            foreach ($entete as $index => $nom) if (isset($colonnes[$nom])) $data[$colonnes[$nom]] = trim((string) ($valeurs[$index] ?? ''));
            try { $this->creer($model, $data); $importes++; }
            catch (\Throwable $e) { $erreurs[] = ['ligne' => $ligne, 'erreur' => $e->getMessage()]; }
        }
        fclose($handle);
        return ['importes' => $importes, 'erreurs' => $erreurs];
    }
}
