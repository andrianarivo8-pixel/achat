<?php

namespace App\Services;

use App\Exceptions\DroitRefuse;
use App\Exceptions\StockInsuffisant;
use App\Models\PurchaseRequestModel;
use RuntimeException;

/** Règles métier des demandes d'achat. */
class PurchaseRequestService extends BaseService
{
    public function __construct(?\CodeIgniter\Database\BaseConnection $db = null)
    {
        parent::__construct($db);
    }

    /** @param array<string,mixed> $data @param list<array<string,mixed>> $lignes */
    public function creer(int $demandeurId, array $data, array $lignes = []): int
    {
        $id = 0;
        $this->transaction(function () use ($demandeurId, $data, $lignes, &$id): void {
            $payload = [
                'numero' => 'TEMP-'.strtoupper(bin2hex(random_bytes(8))), 'demandeur_id' => $demandeurId,
                'departement_id' => $this->nullableInt($data['departement_id'] ?? null), 'centre_cout_id' => $this->nullableInt($data['centre_cout_id'] ?? null),
                'direction_receptrice_id' => $this->nullableInt($data['direction_receptrice_id'] ?? null), 'entrepot_id' => $this->nullableInt($data['entrepot_id'] ?? null),
                'date_souhaitee' => $this->nullableDate($data['date_souhaitee'] ?? null), 'justification' => trim((string) ($data['justification'] ?? '')),
                'statut' => 'BROUILLON', 'cree_par' => $demandeurId,
            ];
            $model = new PurchaseRequestModel();
            if (! $model->insert($payload)) throw new RuntimeException(implode(' ', $model->errors()));
            $id = (int) $model->getInsertID();
            $this->remplacerLignes($id, $lignes, false);
        });
        return $id;
    }

    /** @param array<string,mixed> $data @param list<array<string,mixed>> $lignes */
    public function modifier(int $id, int $userId, array $data, array $lignes): void
    {
        $model = new PurchaseRequestModel(); $demande = $model->find($id);
        $this->verifierBrouillon($demande, $userId);
        $this->transaction(function () use ($model, $id, $data, $lignes): void {
            $model->update($id, ['centre_cout_id'=>$this->nullableInt($data['centre_cout_id'] ?? null), 'departement_id'=>$this->nullableInt($data['departement_id'] ?? null), 'direction_receptrice_id'=>$this->nullableInt($data['direction_receptrice_id'] ?? null), 'entrepot_id'=>$this->nullableInt($data['entrepot_id'] ?? null), 'date_souhaitee'=>$this->nullableDate($data['date_souhaitee'] ?? null), 'justification'=>trim((string)($data['justification'] ?? '')), 'modifie_le'=>date('Y-m-d H:i:s')]);
            $this->remplacerLignes($id, $lignes, false);
        });
    }

    public function soumettre(int $id, int $userId): void
    {
        $model = new PurchaseRequestModel(); $demande = $model->avecDetails($id);
        $this->verifierBrouillon($demande, $userId); $this->validerAvantSoumission($demande);
        $numero = service('numbering')->prochain('demande_achat');
        $model->update($id, ['numero'=>$numero, 'modifie_le'=>date('Y-m-d H:i:s')]);
        service('status')->transition(['id'=>$id,'type_document'=>'demande_achat','statut'=>'BROUILLON'], 'SOUMIS', null, $userId);
    }

    public function annuler(int $id, int $userId, string $motif): void
    {
        $model = new PurchaseRequestModel(); $demande = $model->find($id);
        if ($demande === null) throw new RuntimeException('Demande introuvable.');
        if ((int)$demande['demandeur_id'] !== $userId) service('authorization')->exiger(service('auth')->utilisateur(), 'demande_achat.valider');
        if (in_array($demande['statut'], ['COMMANDE','ANNULEE','REJETEE','SERVIE'], true)) throw new RuntimeException('Cette demande ne peut plus être annulée.');
        service('status')->transition(['id'=>$id,'type_document'=>'demande_achat','statut'=>$demande['statut']], 'ANNULEE', $motif, $userId);
    }

    public function transmettreAchat(int $id, int $userId): void
    {
        $demande = (new PurchaseRequestModel())->find($id);
        if ($demande === null) throw new RuntimeException('Demande introuvable.');
        service('status')->transition(['id'=>$id,'type_document'=>'demande_achat','statut'=>$demande['statut']], 'EN_CONSULTATION', null, $userId);
    }

    public function dispatch(int $ligneId, float $quantite, int $magasinierId, int $entrepotId): void
    {
        if ($quantite <= 0) throw new RuntimeException('La quantité dispatchée doit être positive.');
        $this->transaction(function () use ($ligneId, $quantite, $magasinierId, $entrepotId): void {
            $ligne = $this->db->query('SELECT l.*, d.id AS da_id, d.demandeur_id, d.statut AS da_statut FROM lignes_demande_achat l JOIN demandes_achat d ON d.id = l.demande_achat_id WHERE l.id = ? FOR UPDATE', [$ligneId])->getRowArray();
            if ($ligne === null) throw new RuntimeException('Ligne de DA introuvable.');
            if (!in_array($ligne['da_statut'], ['SOUMIS','EN_CONSULTATION'], true)) throw new RuntimeException('Cette DA n’est pas dispatchable.');
            if (empty($ligne['article_id'])) throw new RuntimeException('Une ligne libre doit être transmise à l’achat.');
            $deja = (float) $this->db->table('dispatchs_internes')->where('ligne_da_id', $ligneId)->selectSum('quantite')->get()->getRow('quantite');
            $reste = (float)$ligne['quantite'] - $deja;
            if ($quantite > $reste + 0.0005) throw new RuntimeException('La quantité dépasse le reliquat de la ligne.');
            $mouvement = service('stock')->enregistrerMouvement(['article_id'=>(int)$ligne['article_id'],'entrepot_id'=>$entrepotId,'type_mouvement'=>'SORTIE','quantite'=>-$quantite,'type_document_origine'=>'DEMANDE_ACHAT','document_origine_id'=>(int)$ligne['da_id'],'ligne_origine_id'=>$ligneId,'utilisateur_id'=>$magasinierId]);
            if ($mouvement <= 0) throw new StockInsuffisant('Sortie de stock non enregistrée.');
            $this->db->table('dispatchs_internes')->insert(['ligne_da_id'=>$ligneId,'entrepot_id'=>$entrepotId,'beneficiaire_id'=>$ligne['demandeur_id'],'quantite'=>$quantite,'magasinier_id'=>$magasinierId]);
            $totalApres = $deja + $quantite;
            if ($totalApres >= (float)$ligne['quantite'] - 0.0005) {
                $restants = $this->db->query('SELECT l.id, l.quantite, COALESCE(SUM(di.quantite),0) AS servi FROM lignes_demande_achat l LEFT JOIN dispatchs_internes di ON di.ligne_da_id=l.id WHERE l.demande_achat_id=? GROUP BY l.id,l.quantite', [$ligne['da_id']])->getResultArray();
                $complet = $restants !== [] && array_reduce($restants, static fn(bool $ok, array $r): bool => $ok && (float)$r['servi'] >= (float)$r['quantite'] - 0.0005, true);
                if ($complet) service('status')->transition(['id'=>$ligne['da_id'],'type_document'=>'demande_achat','statut'=>$ligne['da_statut']], 'SERVIE', 'Dispatch interne complet', $magasinierId);
            } elseif ($ligne['da_statut'] === 'SOUMIS') {
                service('status')->transition(['id'=>$ligne['da_id'],'type_document'=>'demande_achat','statut'=>'SOUMIS'], 'EN_CONSULTATION', null, $magasinierId);
            }
        });
    }

    private function verifierBrouillon(?array $demande, int $userId): void
    {
        if ($demande === null) throw new RuntimeException('Demande introuvable.');
        if ((int)$demande['demandeur_id'] !== $userId) throw new DroitRefuse('Cette demande appartient à un autre demandeur.');
        if ($demande['statut'] !== 'BROUILLON') throw new RuntimeException('Seule une DA en brouillon est modifiable.');
    }

    private function validerAvantSoumission(array $demande): void
    {
        if (empty($demande['centre_cout_id'])) throw new RuntimeException('Le centre de coût est obligatoire.');
        if (trim((string)$demande['justification']) === '') throw new RuntimeException('La justification est obligatoire.');
        if (empty($demande['lignes'])) throw new RuntimeException('La DA doit contenir au moins une ligne.');
        foreach ($demande['lignes'] as $ligne) {
            if ((float)$ligne['quantite'] <= 0) throw new RuntimeException('Toutes les quantités doivent être supérieures à zéro.');
            if (empty($ligne['article_id']) && trim((string)($ligne['libelle_libre'] ?? '')) === '') throw new RuntimeException('Chaque ligne doit avoir un article ou un libellé libre.');
            if (!empty($ligne['article_id'])) {
                $article = $this->db->table('articles')->where(['id'=>$ligne['article_id'],'actif'=>true])->get()->getRowArray();
                if ($article === null) throw new RuntimeException('Un article est inexistant ou désactivé.');
            }
        }
    }

    /** @param list<array<string,mixed>> $lignes */
    private function remplacerLignes(int $demandeId, array $lignes, bool $soumission): void
    {
        $this->db->table('lignes_demande_achat')->where('demande_achat_id', $demandeId)->delete();
        foreach ($lignes as $ligne) {
            if (trim((string)($ligne['article_id'] ?? '')) === '' && trim((string)($ligne['libelle_libre'] ?? '')) === '' && trim((string)($ligne['quantite'] ?? '')) === '') continue;
            $articleId = !empty($ligne['article_id']) ? (int)$ligne['article_id'] : null;
            $this->db->table('lignes_demande_achat')->insert(['demande_achat_id'=>$demandeId,'article_id'=>$articleId,'libelle_libre'=>trim((string)($ligne['libelle_libre'] ?? '')) ?: null,'quantite'=>(float)($ligne['quantite'] ?? 0),'unite_id'=>(int)($ligne['unite_id'] ?? 0),'cree_par'=>service('auth')->utilisateur()['id'] ?? null]);
        }
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || trim((string) $value) === '' ? null : (int) $value;
    }

    private function nullableDate(mixed $value): ?string
    {
        return $value === null || trim((string) $value) === '' ? null : (string) $value;
    }
}
