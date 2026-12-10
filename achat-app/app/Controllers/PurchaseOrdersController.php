<?php

namespace App\Controllers;

use App\Models\{DirectionModel,EntrepotModel};
use CodeIgniter\HTTP\RedirectResponse;

class PurchaseOrdersController extends BaseController
{
    private function user():array{return service('auth')->utilisateur()??[];}
    public function index():string{return view('achats/bons_commande/index',['title'=>'Bons de commande','bons'=>service('bonsCommande')->liste()]);}
    public function nouveau():string{$da=(int)$this->request->getGet('da_id');return view('achats/bons_commande/form',['title'=>'Nouveau bon de commande','da_id'=>$da,'directions'=>(new DirectionModel())->orderBy('nom')->findAll(),'entrepots'=>(new EntrepotModel())->where('actif',true)->orderBy('code')->findAll()]);}
    public function creer():RedirectResponse{try{$id=service('bonsCommande')->creer((int)$this->request->getPost('demande_achat_id'),(int)$this->user()['id'],($this->request->getPost('direction_receptrice_id')?:null)?(int)$this->request->getPost('direction_receptrice_id'):null,($this->request->getPost('entrepot_id')?:null)?(int)$this->request->getPost('entrepot_id'):null);return redirect()->to(site_url('achats/bons-commande/'.$id))->with('success','BC créé en brouillon.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function afficher(int $id):string{$bc=service('bonsCommande')->find($id);if($bc===null)throw new \CodeIgniter\Exceptions\PageNotFoundException('BC');return view('achats/bons_commande/show',['title'=>$bc['numero'],'bc'=>$bc]);}
    public function envoyer(int $id):RedirectResponse{try{service('bonsCommande')->envoyer($id,(int)$this->user()['id']);return redirect()->back()->with('success','BC envoyé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
    public function annuler(int $id):RedirectResponse{try{service('bonsCommande')->annuler($id,(int)$this->user()['id'],(string)$this->request->getPost('motif'));return redirect()->back()->with('success','BC annulé.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function cloturer(int $id):RedirectResponse{try{service('bonsCommande')->cloturer($id,(string)$this->request->getPost('motif'));return redirect()->back()->with('success','BC clôturé.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function modifierLigne(int $lineId):RedirectResponse{try{service('bonsCommande')->modifierLigneBc($lineId,(float)$this->request->getPost('quantite'),(float)$this->request->getPost('prix_unitaire'));return redirect()->back()->with('success','Ligne BC modifiée.');}catch(\Throwable $e){return redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function recalculer(int $id):RedirectResponse{try{service('bonsCommande')->recalculerStatut($id);return redirect()->back()->with('success','Statut du BC recalculé.');}catch(\Throwable $e){return redirect()->back()->with('error',$e->getMessage());}}
}
