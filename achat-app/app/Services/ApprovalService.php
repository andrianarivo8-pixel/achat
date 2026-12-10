<?php

namespace App\Services;

use RuntimeException;

/** Circuit d'approbation des offres retenues. */
class ApprovalService extends BaseService
{
    public function demarrer(int $daId, int $offreId, int $userId): void
    {
        $offre = $this->offre($daId, $offreId);
        if ($offre === null || $offre['statut'] !== 'RETENUE') throw new RuntimeException('Une offre retenue est nécessaire.');
        if ($this->db->table('approbations')->where(['type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$offreId])->countAllResults() > 0) throw new RuntimeException('Le circuit d’approbation est déjà lancé.');
        $montant = (float) $this->db->query('SELECT COALESCE(SUM(quantite*prix_unitaire),0) total FROM lignes_offre WHERE offre_id=?',[$offreId])->getRow('total');
        $decision = $this->db->table('decisions_choix_offre')->where(['demande_achat_id'=>$daId,'offre_retenue_id'=>$offreId])->orderBy('id','DESC')->get()->getRowArray();
        $arbitrageDg = !empty($decision['arbitrage_dg_requis']);
        $seuils = $this->db->table('approval_thresholds')->where('actif',true)->orderBy('niveau')->get()->getResultArray();
        if ($seuils === []) throw new RuntimeException('Aucun seuil d’approbation n’est configuré.');
        $this->transaction(function () use ($seuils,$montant,$offreId,$userId,$arbitrageDg): void {
            foreach ($seuils as $seuil) {
                $min=(float)$seuil['montant_min']; $max=$seuil['montant_max']===null?null:(float)$seuil['montant_max'];
                if ($montant >= $min && ($max === null || $montant <= $max)) {
                    for ($niveau=1; $niveau <= (int)$seuil['niveau']; $niveau++) {
                        $etape=$this->db->table('approval_thresholds')->where(['niveau'=>$niveau,'actif'=>true])->get()->getRowArray();
                        if ($etape === null) continue;
                        $this->db->table('approbations')->insert(['type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$offreId,'etape'=>$niveau,'role_requis'=>$etape['role_code'],'decision'=>null,'cree_par'=>$userId]);
                    }
                    if ($arbitrageDg && $this->db->table('approbations')->where(['document_id'=>$offreId,'role_requis'=>'DG'])->countAllResults()===0) $this->db->table('approbations')->insert(['type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$offreId,'etape'=>99,'role_requis'=>'DG','decision'=>null,'cree_par'=>$userId]);
                    return;
                }
            }
            throw new RuntimeException('Aucun circuit ne correspond au montant de l’offre.');
        });
        $this->notifierRoles($this->roleAtraiter($offreId), $offreId, 'Une offre fournisseur attend votre approbation.');
    }

    public function aTraiter(array $utilisateur): array
    {
        $roles = $this->rolesEligibles((int)$utilisateur['id']);
        if ($roles === []) return [];
        return $this->db->table('approbations a')->select("a.*, o.demande_achat_id, o.id offre_id, f.nom fournisseur_nom, da.numero, da.cree_par demandeur_id, COALESCE((SELECT SUM(lo.quantite*lo.prix_unitaire) FROM lignes_offre lo WHERE lo.offre_id=o.id),0) montant_ht")->join('offres_fournisseur o','o.id=a.document_id')->join('fournisseurs f','f.id=o.fournisseur_id')->join('demandes_achat da','da.id=o.demande_achat_id')->where('a.type_document','OFFRE_FOURNISSEUR')->where('a.decision IS NULL',null,false)->whereIn('a.role_requis',$roles)->where("NOT EXISTS (SELECT 1 FROM approbations precedente WHERE precedente.document_id=a.document_id AND precedente.type_document=a.type_document AND precedente.etape<a.etape AND (precedente.decision IS NULL OR precedente.decision <> 'APPROUVE'))",null,false)->orderBy('a.cree_le','ASC')->get()->getResultArray();
    }

    public function decider(int $approvalId, int $userId, array $utilisateur, string $decision, ?string $motif, ?string $priorite=null): void
    {
        $approval=$this->db->table('approbations')->where(['id'=>$approvalId,'type_document'=>'OFFRE_FOURNISSEUR'])->get()->getRowArray();
        if ($approval===null || $approval['decision']!==null) throw new RuntimeException('Approbation introuvable ou déjà traitée.');
        $roles=$this->rolesEligibles($userId); if (!in_array($approval['role_requis'],$roles,true)) throw new RuntimeException('Cette approbation ne vous est pas destinée.');
        $offre=$this->db->table('offres_fournisseur')->where('id',$approval['document_id'])->get()->getRowArray();
        if ($offre===null) throw new RuntimeException('Offre introuvable.');
        service('authorization')->verifierSeparationDesTaches($utilisateur,$offre,'approuver');
        $decision=strtoupper(trim($decision)); $motif=trim((string)$motif);
        if (!in_array($decision,['APPROUVE','REJETEE','RETOUR'],true)) throw new RuntimeException('Décision invalide.');
        if (in_array($decision,['REJETEE','RETOUR'],true) && $motif==='') throw new RuntimeException('Le motif est obligatoire pour un rejet ou un retour.');
        if ($approval['role_requis']==='FINANCE' && !in_array($priorite,['DISPONIBILITE','PAIEMENT'],true)) throw new RuntimeException('Finance doit saisir la priorité disponibilité ou paiement.');
        $this->transaction(function () use ($approval,$userId,$decision,$motif,$priorite,$offre): void {
            $this->db->table('approbations')->where('id',$approval['id'])->update(['utilisateur_id'=>$userId,'decision'=>$decision,'motif'=>$motif!==''?$motif:null,'priorite_finance'=>$priorite,'decide_le'=>date('Y-m-d H:i:s'),'modifie_le'=>date('Y-m-d H:i:s')]);
            if ($decision==='REJETEE') { $this->transitionDa((int)$offre['demande_achat_id'],'REJETEE',$motif,$userId); }
            elseif ($decision==='RETOUR') { $this->transitionDa((int)$offre['demande_achat_id'],'BROUILLON',$motif,$userId); }
            elseif ((int)$this->db->query("SELECT COUNT(*) total FROM approbations WHERE type_document='OFFRE_FOURNISSEUR' AND document_id=? AND (decision IS NULL OR decision <> 'APPROUVE')",[$approval['document_id']])->getRow('total')===0) { $this->transitionDa((int)$offre['demande_achat_id'],'APPROUVE',null,$userId); }
        });
        if ($decision==='APPROUVE') { $next=$this->roleAtraiter((int)$approval['document_id']); if ($next!==null) $this->notifierRoles($next,(int)$approval['document_id'],'Une offre fournisseur attend votre approbation.'); }
        $this->notifyRequester((int)$offre['demande_achat_id'],$decision==='APPROUVE'?'Une approbation a été enregistrée.':'Votre demande d’achat a fait l’objet d’une décision.');
    }

    public function historique(int $offreId): array { return $this->db->table('approbations')->where(['type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$offreId])->orderBy('etape')->get()->getResultArray(); }
    public function seuils(): array { return $this->db->table('approval_thresholds')->where('actif',true)->orderBy('niveau')->get()->getResultArray(); }
    private function offre(int $daId,int $offreId):?array { return $this->db->table('offres_fournisseur')->where(['id'=>$offreId,'demande_achat_id'=>$daId])->get()->getRowArray(); }
    private function roleAtraiter(int $offreId):?string { $row=$this->db->table('approbations')->where(['type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$offreId])->where('decision IS NULL',null,false)->orderBy('etape')->get()->getRowArray(); return $row['role_requis']??null; }
    private function rolesEligibles(int $userId):array { $roles=array_column((new \App\Models\UtilisateurModel())->rolesDe($userId),'code'); foreach(service('delegation')->activesPour($userId) as $d){$roles=array_merge($roles,array_column((new \App\Models\UtilisateurModel())->rolesDe((int)$d['de_utilisateur_id']),'code'));} return array_values(array_unique($roles)); }
    private function transitionDa(int $daId,string $statut,?string $motif,int $userId):void { $da=$this->db->table('demandes_achat')->where('id',$daId)->get()->getRowArray(); if($da!==null) service('status')->transition(['id'=>$daId,'type_document'=>'demande_achat','statut'=>$da['statut']],$statut,$motif,$userId,'demandes_achat'); }
    private function notifierRoles(?string $role,int $documentId,string $message):void { if($role===null)return; $users=$this->db->query('SELECT DISTINCT u.id FROM utilisateurs u JOIN utilisateur_roles ur ON ur.utilisateur_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.actif=TRUE AND r.code=?',[$role])->getResultArray(); foreach($users as $u)$this->db->table('notifications')->insert(['destinataire_id'=>$u['id'],'type_document'=>'OFFRE_FOURNISSEUR','document_id'=>$documentId,'message'=>$message]); }
    private function notifyRequester(int $daId,string $message):void { $id=$this->db->table('demandes_achat')->select('cree_par')->where('id',$daId)->get()->getRow('cree_par'); if($id)$this->db->table('notifications')->insert(['destinataire_id'=>$id,'type_document'=>'DEMANDE_ACHAT','document_id'=>$daId,'message'=>$message]); }
}
