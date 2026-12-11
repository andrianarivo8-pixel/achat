<?php

namespace App\Services;

use RuntimeException;

class InventoryService extends BaseService
{
    public function ouvrir(int $entrepot, int $userId): int
    {
        return $this->transaction(function () use ($entrepot, $userId): int {
            $this->db->table('sessions_inventaire')->insert(['entrepot_id'=>$entrepot,'statut'=>'OUVERT','cree_par'=>$userId]);
            $id=(int)$this->db->insertID();
            $soldes=$this->db->table('soldes_stock')->where('entrepot_id',$entrepot)->get()->getResultArray();
            foreach($soldes as $s) $this->db->table('comptages_inventaire')->insert(['session_id'=>$id,'article_id'=>$s['article_id'],'quantite_theorique'=>$s['quantite_physique'],'cout_theorique'=>$s['cout_moyen'],'cree_par'=>$userId]);
            service('notifications')->roles('RESPONSABLE_STOCK','Un inventaire attend un comptage et une approbation.','INVENTAIRE',$id);
            return $id;
        });
    }

    public function compter(int $session, int $article, float $quantite, int $userId): void
    {
        if($quantite<0) throw new RuntimeException('La quantité comptée ne peut pas être négative.');
        $s=$this->db->table('sessions_inventaire')->where('id',$session)->get()->getRowArray();
        if($s===null||$s['statut']!=='OUVERT') throw new RuntimeException('Session non ouverte.');
        $c=$this->db->table('comptages_inventaire')->where(['session_id'=>$session,'article_id'=>$article])->get()->getRowArray();
        if($c===null) throw new RuntimeException('Article absent du périmètre inventorié.');
        $this->db->table('comptages_inventaire')->where('id',$c['id'])->update(['quantite_comptee'=>$quantite,'compteur_id'=>$userId,'modifie_le'=>date('Y-m-d H:i:s')]);
    }

    public function rapprocher(int $session): void
    {
        $s=$this->db->table('sessions_inventaire')->where('id',$session)->get()->getRowArray();
        if($s===null||$s['statut']!=='OUVERT') throw new RuntimeException('Session non ouverte.');
        foreach($this->db->table('comptages_inventaire')->where('session_id',$session)->where('quantite_comptee IS NOT NULL',null,false)->get()->getResultArray() as $c){$ecart=round((float)$c['quantite_comptee']-(float)$c['quantite_theorique'],3);$val=round($ecart*(float)$c['cout_theorique'],2);$old=$this->db->table('ecarts_inventaire')->where(['session_id'=>$session,'article_id'=>$c['article_id']])->get()->getRowArray();$data=['ecart_quantite'=>$ecart,'ecart_valeur'=>$val,'statut'=>abs($ecart)>0?'A_TRAITER':'SANS_ECART','cree_par'=>$c['compteur_id']];if($old)$this->db->table('ecarts_inventaire')->where('id',$old['id'])->update($data);else{$data['session_id']=$session;$data['article_id']=$c['article_id'];$this->db->table('ecarts_inventaire')->insert($data);}} service('notifications')->roles('RESPONSABLE_STOCK','Les écarts d’un inventaire sont prêts à être approuvés.','INVENTAIRE',$session);
    }

    public function approuver(int $session, int $userId, array $user): void
    {
        $this->transaction(function()use($session,$userId,$user):void{$s=$this->db->table('sessions_inventaire')->where('id',$session)->get()->getRowArray();if($s===null||$s['statut']!=='OUVERT')throw new RuntimeException('Session non approuvable.');if(!service('authorization')->can($user,'inventaire.approuver'))throw new RuntimeException('Approbation inventaire requise.');$this->rapprocher($session);foreach($this->db->table('ecarts_inventaire')->where(['session_id'=>$session,'statut'=>'A_TRAITER'])->get()->getResultArray() as $e){if((int)$e['cree_par']===$userId)throw new RuntimeException('Le compteur ne peut pas approuver son propre écart.');$c=$this->db->table('comptages_inventaire')->where(['session_id'=>$session,'article_id'=>$e['article_id']])->get()->getRowArray();$q=(float)$e['ecart_quantite'];$mid=service('stock')->enregistrerMouvement(['article_id'=>$e['article_id'],'entrepot_id'=>$s['entrepot_id'],'type_mouvement'=>$q>0?'ENTREE':'SORTIE','quantite'=>$q>0?$q:-abs($q),'cout_unitaire'=>(float)$c['cout_theorique'],'type_document_origine'=>'INVENTAIRE','document_origine_id'=>$session,'ligne_origine_id'=>$e['id'],'utilisateur_id'=>$userId]);$this->db->table('ecarts_inventaire')->where('id',$e['id'])->update(['statut'=>'APPROUVE','mouvement_id'=>$mid,'approuve_par'=>$userId,'approuve_le'=>date('Y-m-d H:i:s')]);}$this->db->table('sessions_inventaire')->where('id',$session)->update(['statut'=>'CLOTUREE','approuve_par'=>$userId,'cloturee_le'=>date('Y-m-d H:i:s')]);});
    }
}
