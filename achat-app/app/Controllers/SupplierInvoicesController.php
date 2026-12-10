<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SupplierInvoicesController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('achats/factures/index',['title'=>'Factures fournisseurs','factures'=>service('facturesFournisseur')->liste(),'bons'=>service('facturesFournisseur')->bonsFacturables()]);}
    public function nouveau():string{$bcId=(int)$this->request->getGet('bc_id');$bc=service('bonsCommande')->find($bcId);if($bc===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('BC');return view('achats/factures/form',['title'=>'Nouvelle facture fournisseur','bc'=>$bc]);}
    public function creer():RedirectResponse{try{$lignes=[];foreach(($this->request->getPost('ligne_bc_id')??[]) as $i=>$line)$lignes[]=['ligne_bc_id'=>$line,'quantite'=>($this->request->getPost('quantite')??[])[$i]??0,'prix_unitaire'=>($this->request->getPost('prix_unitaire')??[])[$i]??0];$id=service('facturesFournisseur')->creer((int)$this->request->getPost('bon_commande_id'),(string)$this->request->getPost('numero_facture'),$this->request->getPost('date_facture'),$lignes,(int)$this->user()['id']);return redirect()->to(site_url('achats/factures-fournisseur/'.$id))->with('success','Facture enregistrée.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$facture=service('facturesFournisseur')->find($id);if($facture===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Facture');return view('achats/factures/show',['title'=>'Facture '.$facture['numero_facture'],'facture'=>$facture]);}
    public function debloquer(int $id):RedirectResponse{try{service('facturesFournisseur')->debloquer($id,(int)$this->user()['id'],(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Facture débloquée et validée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function valider(int $id):RedirectResponse{try{service('facturesFournisseur')->valider($id,(int)$this->user()['id']);return redirect()->back()->with('success','Facture validée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function payer(int $id):RedirectResponse{try{service('facturesFournisseur')->mettreAPayer($id);return redirect()->back()->with('success','Facture mise à payer.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
