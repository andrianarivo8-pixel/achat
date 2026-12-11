<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class CustomerBillingController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('ventes/facturation/index',['title'=>'Facturation client','factures'=>service('facturationClient')->factures(),'dues'=>service('facturationClient')->facturesDues(),'encaissements'=>service('facturationClient')->encaissements(),'commandes'=>service('facturationClient')->commandesFacturables()]);}
    public function creer(int $commandeId):RedirectResponse{try{$id=service('facturationClient')->creerFacture($commandeId,(int)$this->user()['id']);return redirect()->back()->with('success','Facture client créée (#'.$id.').');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function encaisser():RedirectResponse{try{$a=[];foreach(($this->request->getPost('facture_id')??[]) as $i=>$f){$v=(float)(($this->request->getPost('affectation')??[])[$i]??0);if($v>0)$a[]=['facture_id'=>$f,'montant'=>$v];}$id=service('facturationClient')->encaisser((float)$this->request->getPost('montant'),$a,(int)$this->user()['id']);return redirect()->back()->with('success','Encaissement enregistré (#'.$id.').');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function retour():RedirectResponse{try{service('facturationClient')->retour((int)$this->request->getPost('facture_id'),(int)$this->request->getPost('article_id'),(float)$this->request->getPost('quantite'),(int)$this->user()['id'],(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Retour client enregistré et avoir créé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function annuler(int $id):RedirectResponse{try{service('facturationClient')->annulerFacture($id,(string)$this->request->getPost('motif'),(int)$this->user()['id']);return redirect()->back()->with('success','Facture annulée par avoir.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
