<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class SalesFulfillmentController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('ventes/livraisons/index',['title'=>'Préparation et livraisons','commandes'=>service('ventesStock')->commandes()]);}
    public function reserver():RedirectResponse{try{service('ventesStock')->reserver((int)$this->request->getPost('commande_id'),(int)$this->request->getPost('entrepot_id'),(int)$this->user()['id']);return redirect()->back()->with('success','Stock réservé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function nouvelle(int $commandeId):RedirectResponse{try{$id=service('ventesStock')->creerLivraison($commandeId,(int)$this->user()['id']);return redirect()->to(site_url('ventes/livraisons/'.$id))->with('success','Livraison préparée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$livraison=service('ventesStock')->livraison($id);if($livraison===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('Livraison');return view('ventes/livraisons/show',['title'=>'Livraison '.$id,'livraison'=>$livraison]);}
    public function enregistrer(int $id):RedirectResponse{try{$lines=[];foreach(($this->request->getPost('ligne_commande_id')??[]) as $i=>$line)$lines[]=['ligne_commande_id'=>$line,'quantite'=>($this->request->getPost('quantite')??[])[$i]??0];db_connect()->table('lignes_livraison')->where('livraison_id',$id)->delete();foreach($lines as $l)if((float)$l['quantite']>0)db_connect()->table('lignes_livraison')->insert(['livraison_id'=>$id,'ligne_commande_id'=>(int)$l['ligne_commande_id'],'quantite'=>(float)$l['quantite'],'cree_par'=>(int)$this->user()['id']]);return redirect()->back()->with('success','Quantités de livraison enregistrées.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function valider(int $id):RedirectResponse{try{service('ventesStock')->validerLivraison($id,(int)$this->user()['id']);return redirect()->back()->with('success','Livraison validée et stock sorti.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function annuler(int $id):RedirectResponse{try{service('ventesStock')->annuler($id,(int)$this->user()['id']);return redirect()->back()->with('success','Commande annulée et réservation libérée.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
