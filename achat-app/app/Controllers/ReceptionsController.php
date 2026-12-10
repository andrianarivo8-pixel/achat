<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class ReceptionsController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('achats/receptions/index',['title'=>'Réceptions fournisseur','receptions'=>service('receptions')->liste(),'bons'=>service('receptions')->bonsARecevoir()]);}
    public function nouveau():string{$bcId=(int)$this->request->getGet('bc_id');$bc=service('bonsCommande')->find($bcId);if($bc===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('BC');return view('achats/receptions/form',['title'=>'Nouvelle réception','bc'=>$bc]);}
    public function creer():RedirectResponse{try{$lignes=[];foreach(($this->request->getPost('ligne_bc_id')??[]) as $i=>$line)$lignes[]=['ligne_bc_id'=>$line,'quantite_recue'=>($this->request->getPost('quantite_recue')??[])[$i]??0,'quantite_acceptee'=>($this->request->getPost('quantite_acceptee')??[])[$i]??0,'quantite_refusee'=>($this->request->getPost('quantite_refusee')??[])[$i]??0,'motif_refus'=>($this->request->getPost('motif_refus')??[])[$i]??null];$id=service('receptions')->creer((int)$this->request->getPost('bon_commande_id'),(string)$this->request->getPost('numero_bl_fournisseur'),$this->request->getPost('date_reception'),$lignes,(int)$this->user()['id']);return redirect()->to(site_url('achats/receptions/'.$id))->with('success','Réception enregistrée en brouillon.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$r=service('receptions')->find($id);if($r===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Réception');return view('achats/receptions/show',['title'=>'Réception '.$id,'reception'=>$r]);}
    public function valider(int $id):RedirectResponse{try{service('receptions')->valider($id,(int)$this->user()['id']);return redirect()->back()->with('success','Réception validée et stock mis à jour.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function corriger(int $id):RedirectResponse{try{service('receptions')->contrePasser($id,(int)$this->user()['id'],(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Réception contre-passée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
