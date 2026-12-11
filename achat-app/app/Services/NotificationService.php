<?php

namespace App\Services;

class NotificationService extends BaseService
{
    public function envoyer(int $destinataire, string $message, ?string $type=null, ?int $document=null): void
    {
        $exists=$this->db->table('notifications')->where(['destinataire_id'=>$destinataire,'type_document'=>$type,'document_id'=>$document,'message'=>$message,'lue'=>false])->countAllResults();
        if($exists===0)$this->db->table('notifications')->insert(['destinataire_id'=>$destinataire,'type_document'=>$type,'document_id'=>$document,'message'=>$message]);
    }
    public function roles(string $role, string $message, ?string $type=null, ?int $document=null): void
    {
        $users=$this->db->query('SELECT DISTINCT u.id FROM utilisateurs u JOIN utilisateur_roles ur ON ur.utilisateur_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.actif=TRUE AND r.code=?',[$role])->getResultArray();
        foreach($users as $u)$this->envoyer((int)$u['id'],$message,$type,$document);
    }
    public function liste(int $userId, bool $nonLues=false): array
    {
        $q=$this->db->table('notifications')->where('destinataire_id',$userId)->orderBy('id','DESC');if($nonLues)$q->where('lue',false);return $q->get()->getResultArray();
    }
    public function lire(int $id,int $userId): void { $this->db->table('notifications')->where(['id'=>$id,'destinataire_id'=>$userId])->update(['lue'=>true]); }
    public function dashboard(int $userId): array
    {
        $nonLues=$this->db->table('notifications')->where(['destinataire_id'=>$userId,'lue'=>false])->countAllResults();
        $ruptures=$this->db->query('SELECT s.*,a.code,a.libelle,a.stock_minimum,e.code entrepot_code FROM soldes_stock s JOIN articles a ON a.id=s.article_id JOIN entrepots e ON e.id=s.entrepot_id WHERE s.quantite_physique<=0 OR s.quantite_physique<a.stock_minimum ORDER BY a.code')->getResultArray();
        return ['non_lues'=>$nonLues,'ruptures'=>$ruptures];
    }
}
