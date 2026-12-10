<?php

namespace App\Models;

class PurchaseRequestModel extends BaseAuditModel
{
    protected $table = 'demandes_achat';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['numero', 'demandeur_id', 'departement_id', 'centre_cout_id', 'direction_receptrice_id', 'entrepot_id', 'date_souhaitee', 'justification', 'statut', 'modifie_le', 'cree_par'];
    protected string $entiteAudit = 'demande_achat';

    public function lignes(int $id): array
    {
        return $this->db->table('lignes_demande_achat l')
            ->select('l.*, a.code AS article_code, a.libelle AS article_libelle, u.code AS unite_code')
            ->join('articles a', 'a.id = l.article_id', 'left')
            ->join('unites u', 'u.id = l.unite_id')
            ->where('l.demande_achat_id', $id)->orderBy('l.id')->get()->getResultArray();
    }

    public function avecDetails(int $id): ?array
    {
        $demande = $this->db->table('demandes_achat d')
            ->select("d.*, u.nom AS demandeur_nom, cc.code AS centre_code, cc.nom AS centre_nom, e.code AS entrepot_code, e.nom AS entrepot_nom, COALESCE((SELECT SUM(lo.quantite * lo.prix_unitaire) FROM decisions_choix_offre dc JOIN lignes_offre lo ON lo.offre_id = dc.offre_retenue_id WHERE dc.demande_achat_id = d.id AND dc.id = (SELECT MAX(dc2.id) FROM decisions_choix_offre dc2 WHERE dc2.demande_achat_id = d.id AND dc2.offre_retenue_id IS NOT NULL)), 0) AS montant_offre_retenue_ht")
            ->join('utilisateurs u', 'u.id = d.demandeur_id', 'left')
            ->join('centres_cout cc', 'cc.id = d.centre_cout_id', 'left')
            ->join('entrepots e', 'e.id = d.entrepot_id', 'left')
            ->where('d.id', $id)->get()->getRowArray();
        if ($demande === null) return null;
        $demande['lignes'] = $this->lignes($id);
        $demande['dispatches'] = $this->db->table('dispatchs_internes di')
            ->select('di.*, u.nom AS magasinier_nom, e.code AS entrepot_code')
            ->join('utilisateurs u', 'u.id = di.magasinier_id', 'left')
            ->join('entrepots e', 'e.id = di.entrepot_id', 'left')
            ->join('lignes_demande_achat l', 'l.id = di.ligne_da_id')
            ->where('l.demande_achat_id', $id)->get()->getResultArray();
        return $demande;
    }

    public function pourDemandeur(int $userId): array
    {
        return $this->where('demandeur_id', $userId)->orderBy('id', 'DESC')->findAll();
    }

    public function aVerifierStock(): array
    {
        return $this->whereIn('statut', ['SOUMIS', 'EN_CONSULTATION'])->orderBy('id', 'ASC')->findAll();
    }
}
