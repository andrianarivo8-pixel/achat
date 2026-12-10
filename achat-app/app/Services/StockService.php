<?php

namespace App\Services;

use App\Exceptions\StockInsuffisant;
use RuntimeException;

/** Mouvements immuables, soldes verrouillés et valorisation CMUP. */
class StockService extends BaseService
{
    private const TYPES_PHYSIQUES = ['ENTREE', 'SORTIE'];

    /** @param array<string,mixed> $data */
    public function enregistrerMouvement(array $data): int
    {
        return $this->transaction(fn (): int => $this->enregistrerDansTransaction($data));
    }

    /** @param array<string,mixed> $data */
    private function enregistrerDansTransaction(array $data): int
    {
        $article = (int) ($data['article_id'] ?? 0);
        $entrepot = (int) ($data['entrepot_id'] ?? 0);
        $type = strtoupper(trim((string) ($data['type_mouvement'] ?? '')));
        $quantite = (float) ($data['quantite'] ?? 0);
        $cout = ! array_key_exists('cout_unitaire', $data) || $data['cout_unitaire'] === null ? null : (float) $data['cout_unitaire'];

        if ($article <= 0 || $entrepot <= 0 || $type === '' || abs($quantite) < 0.0005) throw new RuntimeException('Article, entrepôt, type et quantité non nulle sont obligatoires.');
        if ($cout !== null && $cout < 0) throw new RuntimeException('Le coût unitaire ne peut pas être négatif.');
        if ($type === 'ENTREE' && ($quantite <= 0 || $cout === null)) throw new RuntimeException('Une entrée exige une quantité et un coût positifs.');
        if ($type === 'SORTIE' && $quantite >= 0) throw new RuntimeException('Une sortie doit avoir une quantité négative.');
        if (in_array($type, ['QUARANTAINE_ENTREE', 'LIBERATION_QUARANTAINE', 'REJET_QUARANTAINE', 'RESERVATION', 'LIBERATION_RESERVATION'], true) && $quantite <= 0) throw new RuntimeException('Cette opération exige une quantité positive.');

        $this->db->query('INSERT INTO soldes_stock (article_id, entrepot_id) VALUES (?, ?) ON CONFLICT (article_id, entrepot_id) DO NOTHING', [$article, $entrepot]);
        $solde = $this->db->query('SELECT * FROM soldes_stock WHERE article_id = ? AND entrepot_id = ? FOR UPDATE', [$article, $entrepot])->getRowArray();
        if ($solde === null) throw new RuntimeException('Solde stock introuvable.');

        $physique = (float) $solde['quantite_physique'];
        $reserve = (float) $solde['quantite_reservee'];
        $quarantaine = (float) $solde['quantite_quarantaine'];
        $cmup = (float) $solde['cout_moyen'];
        $coutMouvement = $cout ?? $cmup;

        switch ($type) {
            case 'ENTREE':
                $nouveauPhysique = $physique + $quantite;
                $cmup = $nouveauPhysique > 0 ? (($physique * $cmup) + ($quantite * $coutMouvement)) / $nouveauPhysique : 0;
                $physique = $nouveauPhysique;
                break;
            case 'SORTIE':
                if ($physique - abs($quantite) < -0.0005 || ($physique - abs($quantite) - $reserve) < -0.0005) throw new StockInsuffisant('Stock disponible insuffisant pour cette sortie.');
                $physique += $quantite;
                break;
            case 'QUARANTAINE_ENTREE': $quarantaine += $quantite; break;
            case 'LIBERATION_QUARANTAINE':
                if ($quarantaine < $quantite) throw new StockInsuffisant('Quantité en quarantaine insuffisante.');
                $quarantaine -= $quantite; $physique += $quantite; break;
            case 'REJET_QUARANTAINE':
                if ($quarantaine < $quantite) throw new StockInsuffisant('Quantité en quarantaine insuffisante.');
                $quarantaine -= $quantite; break;
            case 'RESERVATION':
                if (($physique - $reserve) < $quantite - 0.0005) throw new StockInsuffisant('Stock disponible insuffisant pour cette réservation.');
                $reserve += $quantite; break;
            case 'LIBERATION_RESERVATION':
                if ($reserve < $quantite) throw new StockInsuffisant('Quantité réservée insuffisante.');
                $reserve -= $quantite; break;
            case 'CONTRE_PASSATION':
                $origine = strtoupper((string) ($data['_type_origine'] ?? ''));
                if ($origine === 'ENTREE') {
                    if ($physique < abs($quantite) - 0.0005) throw new StockInsuffisant('La contre-passation dépasserait le stock actuel.');
                    $physique += $quantite;
                } elseif ($origine === 'SORTIE') {
                    $physique += abs($quantite);
                } elseif ($origine === 'QUARANTAINE_ENTREE') {
                    if ($quarantaine < abs($quantite) - 0.0005) throw new StockInsuffisant('La contre-passation dépasserait la quarantaine actuelle.');
                    $quarantaine -= abs($quantite);
                } else {
                    throw new RuntimeException('Contre-passation non supportée pour ce type de mouvement.');
                }
                break;
            default: throw new RuntimeException('Type de mouvement stock inconnu.');
        }

        $mouvement = [
            'article_id' => $article, 'entrepot_id' => $entrepot, 'type_mouvement' => $type,
            'quantite' => $quantite, 'cout_unitaire' => $coutMouvement,
            'type_document_origine' => $data['type_document_origine'] ?? null,
            'document_origine_id' => $data['document_origine_id'] ?? null,
            'ligne_origine_id' => $data['ligne_origine_id'] ?? null,
            'utilisateur_id' => $data['utilisateur_id'] ?? null,
        ];
        $this->db->table('mouvements_stock')->insert($mouvement);
        $id = (int) $this->db->insertID();
        $this->db->table('soldes_stock')->where(['article_id' => $article, 'entrepot_id' => $entrepot])->update([
            'quantite_physique' => round($physique, 3), 'quantite_reservee' => round($reserve, 3),
            'quantite_quarantaine' => round($quarantaine, 3), 'cout_moyen' => round($cmup, 4),
            'version' => ((int) $solde['version']) + 1,
        ]);
        return $id;
    }

    public function disponible(int $article, int $entrepot): float
    {
        $solde = $this->db->table('soldes_stock')->where(['article_id' => $article, 'entrepot_id' => $entrepot])->get()->getRowArray();
        if ($solde === null) return 0.0;
        return max(0, (float) $solde['quantite_physique'] - (float) $solde['quantite_reservee']);
    }

    public function contrePasser(int $mouvementId, ?int $utilisateurId = null, ?string $motif = null): int
    {
        return $this->transaction(function () use ($mouvementId, $utilisateurId, $motif): int {
            $original = $this->db->query('SELECT * FROM mouvements_stock WHERE id = ? FOR UPDATE', [$mouvementId])->getRowArray();
            if ($original === null) throw new RuntimeException('Mouvement d’origine introuvable.');
            $deja = $this->db->table('mouvements_stock')->where(['type_document_origine' => 'CONTRE_PASSATION', 'document_origine_id' => $mouvementId])->countAllResults();
            if ($deja > 0) throw new RuntimeException('Ce mouvement a déjà été contre-passé.');
            $data = $original;
            unset($data['id'], $data['cree_le']);
            $data['quantite'] = -((float) $original['quantite']);
            $data['type_mouvement'] = 'CONTRE_PASSATION';
            $data['type_document_origine'] = 'CONTRE_PASSATION';
            $data['document_origine_id'] = $mouvementId;
            $data['ligne_origine_id'] = $mouvementId;
            $data['utilisateur_id'] = $utilisateurId;
            $data['_type_origine'] = $original['type_mouvement'];
            return $this->enregistrerDansTransaction($data);
        });
    }

    /** @return list<array<string,mixed>> */
    public function verifierCohérence(): array
    {
        return $this->db->query(<<<'SQL'
SELECT s.article_id, s.entrepot_id, s.quantite_physique,
       COALESCE(SUM(CASE WHEN m.type_mouvement IN ('ENTREE','SORTIE','CONTRE_PASSATION') THEN m.quantite ELSE 0 END), 0) AS total_mouvements
FROM soldes_stock s
LEFT JOIN mouvements_stock m ON m.article_id = s.article_id AND m.entrepot_id = s.entrepot_id
GROUP BY s.article_id, s.entrepot_id, s.quantite_physique
HAVING ABS(s.quantite_physique - COALESCE(SUM(CASE WHEN m.type_mouvement IN ('ENTREE','SORTIE','CONTRE_PASSATION') THEN m.quantite ELSE 0 END), 0)) > 0.001
SQL)->getResultArray();
    }
}
