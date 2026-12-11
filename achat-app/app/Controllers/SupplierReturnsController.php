<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SupplierReturnsController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('achats/retours/index',['title'=>'Retours fournisseurs','retours'=>service('retoursFournisseur')->liste(),'receptions'=>service('retoursFournisseur')->receptionsDisponibles()]);}
    public function nouveau():string{$receptionId=(int)$this->request->getGet('reception_id');$reception=db_connect()->table('receptions r')->select('r.*,bc.numero bc_numero,bc.fournisseur_id,fo.nom fournisseur_nom')->join('bons_commande bc','bc.id=r.bon_commande_id')->join('fournisseurs fo','fo.id=bc.fournisseur_id')->where('r.id',$receptionId)->get()->getRowArray();if($reception===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Réception');$reception['lignes']=service('retoursFournisseur')->lignesReception($receptionId);$factures=db_connect()->table('factures_fournisseur')->where('fournisseur_id',$reception['fournisseur_id']??0)->whereIn('statut',['A_PAYER','PARTIELLEMENT_PAYEE','SOLDEE'])->orderBy('id','DESC')->get()->getResultArray();return view('achats/retours/form',['title'=>'Nouveau retour fournisseur','reception'=>$reception,'factures'=>$factures]);}
    public function creer():RedirectResponse{try{$lignes=[];foreach(($this->request->getPost('ligne_reception_id')??[]) as $i=>$line){$q=(float)(($this->request->getPost('quantite')??[])[$i]??0);if($q>0)$lignes[]=['ligne_reception_id'=>$line,'quantite'=>$q];}$id=service('retoursFournisseur')->creer((int)$this->request->getPost('reception_id'),$lignes,($this->request->getPost('facture_id')?:null)?(int)$this->request->getPost('facture_id'):null,(string)$this->request->getPost('motif'),(int)$this->user()['id']);return redirect()->to(site_url('achats/retours-fournisseur/'.$id))->with('success','Retour enregistré en brouillon.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$retour=service('retoursFournisseur')->find($id);if($retour===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Retour');return view('achats/retours/show',['title'=>'Retour fournisseur '.$id,'retour'=>$retour]);}
    public function valider(int $id):RedirectResponse{try{service('retoursFournisseur')->valider($id,(int)$this->user()['id']);return redirect()->back()->with('success','Retour validé et stock diminué.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
