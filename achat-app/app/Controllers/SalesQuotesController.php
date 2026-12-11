<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SalesQuotesController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    private function role(array $roles):void{if(array_intersect($roles,array_column($this->user()['roles']??[],'code'))===[])throw new \App\Exceptions\DroitRefuse('Accès ventes refusé.');}
    public function index():string{$this->role(['COMMERCIAL','FINANCE']);return view('ventes/devis/index',['title'=>'Devis clients','devis'=>service('devisVentes')->liste(),'commandes'=>service('devisVentes')->commandes()]);}
    public function nouveau():string{$this->role(['COMMERCIAL']);return view('ventes/devis/form',['title'=>'Nouveau devis','clients'=>service('devisVentes')->clients(),'articles'=>service('devisVentes')->articles()]);}
    public function creer():RedirectResponse{try{$lignes=[];foreach(($this->request->getPost('article_id')??[]) as $i=>$a){$q=(float)(($this->request->getPost('quantite')??[])[$i]??0);if((int)$a>0&&$q>0)$lignes[]=['article_id'=>$a,'quantite'=>$q,'prix_unitaire'=>($this->request->getPost('prix_unitaire')??[])[$i]??0,'remise'=>($this->request->getPost('remise')??[])[$i]??0];}$id=service('devisVentes')->creer((int)$this->request->getPost('client_id'),$this->request->getPost('valide_jusqu_au'),$lignes,(int)$this->user()['id']);return redirect()->to(site_url('ventes/devis/'.$id))->with('success','Devis créé.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$devis=service('devisVentes')->find($id);if($devis===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Devis');return view('ventes/devis/show',['title'=>$devis['numero'],'devis'=>$devis]);}
    public function envoyer(int $id):RedirectResponse{try{service('devisVentes')->envoyer($id);return redirect()->back()->with('success','Devis envoyé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function accepter(int $id):RedirectResponse{try{service('devisVentes')->accepter($id);return redirect()->back()->with('success','Devis accepté.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function remise(int $id):RedirectResponse{try{service('devisVentes')->approuverRemise($id,(int)$this->user()['id'],$this->user(),(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Remise approuvée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function credit(int $id):RedirectResponse{try{service('devisVentes')->debloquerCredit($id,(int)$this->user()['id'],$this->user(),(string)$this->request->getPost('motif'));return redirect()->back()->with('success','Crédit débloqué.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function transformer(int $id):RedirectResponse{try{$new=service('devisVentes')->transformer($id,(int)$this->user()['id']);return redirect()->to(site_url('ventes/devis/'.$id))->with('success','Commande client créée (#'.$new.').');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
