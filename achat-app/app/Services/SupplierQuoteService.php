<?php

namespace App\Services;

use App\Models\SupplierQuoteModel;
use RuntimeException;

/** Saisie, comparaison et choix contrôlé des offres fournisseurs. */
class SupplierQuoteService extends BaseService
{
    /** @param list<array<string,mixed>> $lignes */
    public function creer(int $daId, int $fournisseurId, array $data, array $lignes, ?\CodeIgniter\HTTP\Files\UploadedFile $proforma, int $userId): int
    {
        $da = $this->db->table('demandes_achat')->where('id',$daId)->get()->getRowArray();
        if ($da === null || !in_array($da['statut'],['SOUMIS','EN_CONSULTATION'],true)) throw new RuntimeException('La DA doit être soumise ou en consultation.');
        if ($this->db->table('offres_fournisseur')->where(['demande_achat_id'=>$daId,'fournisseur_id'=>$fournisseurId])->countAllResults()>0) throw new RuntimeException('Une offre existe déjà pour ce fournisseur et cette DA.');
        if ($lignes === []) throw new RuntimeException('L’offre doit contenir au moins une ligne.');
        $this->validerLignes($daId,$lignes);
        $id=0;
        $this->transaction(function() use($daId,$fournisseurId,$data,$lignes,$proforma,$userId,&$id):void{
            $this->db->table('offres_fournisseur')->insert(['demande_achat_id'=>$daId,'fournisseur_id'=>$fournisseurId,'delai_livraison_jours'=>$this->nullableInt($data['delai_livraison_jours']??null),'condition_paiement_id'=>$this->nullableInt($data['condition_paiement_id']??null),'proforma'=>$proforma?->getClientName(),'statut'=>'SAISIE','cree_par'=>$userId]);
            $id=(int)$this->db->insertID();
            foreach($lignes as $l) $this->db->table('lignes_offre')->insert(['offre_id'=>$id,'ligne_da_id'=>(int)$l['ligne_da_id'],'quantite'=>(float)$l['quantite'],'prix_unitaire'=>(float)$l['prix_unitaire'],'cree_par'=>$userId]);
        });
        if ($proforma!==null && $proforma->isValid()) service('piecesJointes')->enregistrer($proforma,'offre_fournisseur',$id,$userId);
        return $id;
    }

    public function comparateur(int $daId): array
    {
        $rows=$this->db->query('SELECT o.*, f.nom AS fournisseur_nom, COALESCE(SUM(lo.quantite*lo.prix_unitaire),0) AS total_ht FROM offres_fournisseur o JOIN fournisseurs f ON f.id=o.fournisseur_id LEFT JOIN lignes_offre lo ON lo.offre_id=o.id WHERE o.demande_achat_id=? GROUP BY o.id,f.nom ORDER BY total_ht ASC,o.delai_livraison_jours ASC',[$daId])->getResultArray();
        $moins=(float)($rows[0]['total_ht']??0); $delaiMin=null; foreach($rows as $row){if($row['delai_livraison_jours']!==null){$delaiMin=$delaiMin===null?(int)$row['delai_livraison_jours']:min($delaiMin,(int)$row['delai_livraison_jours']);}} $seuilPrix=service('settings')->decimal('ecart_offre_prix_pct_dg',10); $seuilDelai=service('settings')->entier('ecart_offre_delai_jours_dg',15); foreach($rows as &$r){$r['ecart_prix']=round((float)$r['total_ht']-$moins,2);$r['ecart_prix_pct']=$moins>0?round((((float)$r['total_ht']-$moins)/$moins)*100,2):0;$r['ecart_delai_jours']=($delaiMin!==null&&$r['delai_livraison_jours']!==null)?(int)$r['delai_livraison_jours']-$delaiMin:null;$r['arbitrage_dg_requis']=$r['ecart_prix_pct']>$seuilPrix||($r['ecart_delai_jours']!==null&&$r['ecart_delai_jours']>$seuilDelai);}
        return $rows;
    }

    public function proposerAutomatiquement(int $daId, int $userId): int
    {
        $offres=$this->comparateur($daId); if($offres===[]) throw new RuntimeException('Aucune offre à comparer.'); $id=(int)$offres[0]['id']; $this->db->table('offres_fournisseur')->where('demande_achat_id',$daId)->update(['proposee_par_systeme'=>false]); $this->db->table('offres_fournisseur')->where('id',$id)->update(['proposee_par_systeme'=>true,'modifie_le'=>date('Y-m-d H:i:s')]); return $id;
    }

    public function demanderDerogation(int $daId,string $motif,int $userId): int
    {
        if(trim($motif)==='') throw new RuntimeException('Le motif de dérogation est obligatoire.'); if($this->compter($daId)>=3) throw new RuntimeException('La dérogation est inutile : trois offres sont présentes.'); $this->db->table('decisions_choix_offre')->insert(['demande_achat_id'=>$daId,'derogation_motif'=>trim($motif),'cree_par'=>$userId]); return (int)$this->db->insertID();
    }

    public function approuverDerogation(int $decisionId,int $userId,array $utilisateur): void
    {
        if(!service('authorization')->can($utilisateur,'budget.confirmer')&&!service('authorization')->can($utilisateur,'document.arbitrer')) throw new RuntimeException('Seule Finance ou la DG peut approuver cette dérogation.'); $this->db->table('decisions_choix_offre')->where('id',$decisionId)->update(['derogation_approuvee_par'=>$userId,'modifie_le'=>date('Y-m-d H:i:s')]);
    }

    public function decisionsEnAttente(int $daId): array { return $this->db->table('decisions_choix_offre')->where(['demande_achat_id'=>$daId])->where('derogation_motif IS NOT NULL',null,false)->where('derogation_approuvee_par IS NULL',null,false)->orderBy('id','DESC')->get()->getResultArray(); }

    public function choisir(int $daId,int $offreId,?string $motif,int $userId): void
    {
        $offre=$this->db->table('offres_fournisseur')->where(['id'=>$offreId,'demande_achat_id'=>$daId])->get()->getRowArray(); if($offre===null) throw new RuntimeException('Offre introuvable pour cette DA.'); $offres=$this->comparateur($daId); $proposee=(int)($offres[0]['id']??0); if($this->compter($daId)<3&&!$this->derogationApprouvee($daId)) throw new RuntimeException('Au moins trois offres sont nécessaires, ou une dérogation approuvée.'); if($offreId!==$proposee&&trim((string)$motif)==='') throw new RuntimeException('Le choix d’une autre offre exige un motif.');
        $this->transaction(function()use($daId,$offreId,$proposee,$motif,$userId):void{$this->db->table('offres_fournisseur')->where('demande_achat_id',$daId)->where('id !=',$offreId)->update(['statut'=>'ECARTEE']);$this->db->table('offres_fournisseur')->where('id',$offreId)->update(['statut'=>'RETENUE','modifie_le'=>date('Y-m-d H:i:s')]);$this->db->table('decisions_choix_offre')->insert(['demande_achat_id'=>$daId,'offre_proposee_id'=>$proposee?:null,'offre_retenue_id'=>$offreId,'motif_ecart'=>trim((string)$motif)?:null,'arbitrage_dg_requis'=>$offreId!==$proposee,'cree_par'=>$userId]);});
    }

    public function confirmerDisponibilite(int $daId,int $userId): void { $decision=$this->db->table('decisions_choix_offre')->where('demande_achat_id',$daId)->orderBy('id','DESC')->get()->getRowArray(); if($decision===null) throw new RuntimeException('Aucun choix d’offre à confirmer.'); $this->db->table('decisions_choix_offre')->where('id',$decision['id'])->update(['disponibilite_confirmee_par'=>$userId,'modifie_le'=>date('Y-m-d H:i:s')]); }
    public function compter(int $daId): int { return $this->db->table('offres_fournisseur')->where('demande_achat_id',$daId)->countAllResults(); }
    private function derogationApprouvee(int $daId): bool { return $this->db->table('decisions_choix_offre')->where(['demande_achat_id'=>$daId])->where('derogation_approuvee_par IS NOT NULL',null,false)->countAllResults()>0; }
    /** @param list<array<string,mixed>> $lignes */ private function validerLignes(int $daId,array $lignes):void{foreach($lignes as $l){if((float)($l['quantite']??0)<=0||(float)($l['prix_unitaire']??-1)<0)throw new RuntimeException('Quantités et prix d’offre invalides.');$ok=$this->db->table('lignes_demande_achat')->where(['id'=>(int)$l['ligne_da_id'],'demande_achat_id'=>$daId])->countAllResults();if($ok!==1)throw new RuntimeException('Une ligne d’offre ne correspond pas à la DA.');}}
    private function nullableInt(mixed $v):?int{return $v===null||trim((string)$v)===''?null:(int)$v;}
}
