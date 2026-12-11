<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SupplierPaymentsController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('achats/paiements/index',['title'=>'Paiements fournisseurs','factures'=>service('paiementsFournisseur')->facturesDues(),'paiements'=>service('paiementsFournisseur')->liste()]);}
    public function nouveau():string{return view('achats/paiements/form',['title'=>'Nouveau paiement fournisseur','factures'=>service('paiementsFournisseur')->facturesDues()]);}
    public function creer():RedirectResponse{try{$aff=[];foreach(($this->request->getPost('facture_id')??[]) as $i=>$f){$v=(float)(($this->request->getPost('affectation')??[])[$i]??0);if($v>0)$aff[]=['facture_id'=>$f,'montant'=>$v];}$id=service('paiementsFournisseur')->creer((float)$this->request->getPost('montant'),($this->request->getPost('mode_paiement_id')?:null)?(int)$this->request->getPost('mode_paiement_id'):null,$this->request->getPost('reference_paiement'),$this->request->getPost('paye_le'),$aff,(int)$this->user()['id'],$this->user());return redirect()->to(site_url('achats/paiements-fournisseurs'))->with('success','Paiement enregistré (#'.$id.').');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function annuler(int $id):RedirectResponse{try{service('paiementsFournisseur')->annuler($id,(int)$this->user()['id'],(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Paiement contre-passé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
