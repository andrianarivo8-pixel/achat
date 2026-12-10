<?php

namespace App\Models;

class SupplierQuoteModel extends BaseAuditModel
{
    protected $table = 'offres_fournisseur';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['demande_achat_id','fournisseur_id','delai_livraison_jours','condition_paiement_id','proforma','proposee_par_systeme','statut','modifie_le','cree_par'];
    protected string $entiteAudit = 'offre_fournisseur';

    public function lignes(int $id): array { return $this->db->table('lignes_offre lo')->select('lo.*, l.article_id, l.libelle_libre, a.code AS article_code')->join('lignes_demande_achat l','l.id=lo.ligne_da_id')->join('articles a','a.id=l.article_id','left')->where('lo.offre_id',$id)->orderBy('lo.id')->get()->getResultArray(); }
}
