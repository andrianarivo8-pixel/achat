<?php

namespace App\Controllers;

use App\Models\{CentreCoutModel, EntrepotModel, PurchaseRequestModel, UniteModel, ArticleModel};
use CodeIgniter\HTTP\RedirectResponse;

class PurchaseRequestsController extends BaseController
{
    private function user(): array { return service('auth')->utilisateur() ?? []; }
    private function lignesPost(): array
    {
        $articles=$this->request->getPost('article_id') ?? []; $libelles=$this->request->getPost('libelle_libre') ?? []; $quantites=$this->request->getPost('quantite') ?? []; $unites=$this->request->getPost('unite_id') ?? []; $result=[];
        foreach (array_keys($quantites) as $i) $result[]=['article_id'=>$articles[$i] ?? null,'libelle_libre'=>$libelles[$i] ?? null,'quantite'=>$quantites[$i] ?? null,'unite_id'=>$unites[$i] ?? null];
        return $result;
    }
    private function formulaire(): array { return ['articles'=>(new ArticleModel())->where('actif',true)->orderBy('code')->findAll(),'unites'=>(new UniteModel())->where('actif',true)->orderBy('code')->findAll(),'centres'=>(new CentreCoutModel())->where('actif',true)->orderBy('code')->findAll(),'entrepots'=>(new EntrepotModel())->where('actif',true)->orderBy('code')->findAll()]; }
    public function index(): string
    {
        $u=$this->user(); $m=new PurchaseRequestModel(); $roleCodes=array_column($u['roles'] ?? [], 'code'); $demandes=in_array('DEMANDEUR',$roleCodes,true)?$m->pourDemandeur((int)$u['id']):$m->orderBy('id','DESC')->findAll();
        return view('achats/demandes/index',['title'=>'Demandes d’achat','demandes'=>$demandes,'peutCreer'=>service('authorization')->can($u,'demande_achat.creer')]);
    }
    public function stock(): string { $model=new PurchaseRequestModel(); $db=db_connect(); $demandes=$model->aVerifierStock(); foreach($demandes as &$d){$detail=$model->avecDetails((int)$d['id']);$d['lignes']=$detail['lignes']??[];foreach($d['lignes'] as &$l){$l['servi']=(float)$db->table('dispatchs_internes')->where('ligne_da_id',$l['id'])->selectSum('quantite')->get()->getRow('quantite');$l['reliquat']=max(0,(float)$l['quantite']-$l['servi']);$l['disponible']=empty($l['article_id'])||empty($d['entrepot_id'])?null:service('stock')->disponible((int)$l['article_id'],(int)$d['entrepot_id']);}}return view('achats/demandes/stock',['title'=>'DA à vérifier en stock','demandes'=>$demandes,'entrepots'=>(new EntrepotModel())->where('actif',true)->orderBy('code')->findAll()]); }
    public function nouveau(): string { return view('achats/demandes/form',array_merge(['title'=>'Nouvelle demande d’achat','demande'=>null,'lignes'=>[]],$this->formulaire())); }
    public function creer(): RedirectResponse { try { $id=service('demandesAchat')->creer((int)$this->user()['id'],$this->request->getPost(),$this->lignesPost()); return redirect()->to(site_url('achats/demandes/'.$id))->with('success','DA créée en brouillon.'); } catch(\Throwable $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); } }
    public function afficher(int $id): string { $demande=(new PurchaseRequestModel())->avecDetails($id); if($demande===null) throw new \CodeIgniter\Exceptions\PageNotFoundException('DA'); $u=$this->user(); if(in_array('DEMANDEUR',array_column($u['roles']??[],'code'),true)&&(int)$demande['demandeur_id']!==(int)$u['id']) throw new \App\Exceptions\DroitRefuse('Cette demande appartient à un autre demandeur.'); return view('achats/demandes/show',['title'=>'Demande '.$demande['numero'],'demande'=>$demande,'historique'=>service('status')->historique('demande_achat',$id)]); }
    public function modifier(int $id): string { $m=new PurchaseRequestModel(); $d=$m->avecDetails($id); if($d===null) throw new \CodeIgniter\Exceptions\PageNotFoundException('DA'); return view('achats/demandes/form',array_merge(['title'=>'Modifier la demande','demande'=>$d,'lignes'=>$d['lignes']],$this->formulaire())); }
    public function enregistrer(int $id): RedirectResponse { try { service('demandesAchat')->modifier($id,(int)$this->user()['id'],$this->request->getPost(),$this->lignesPost()); return redirect()->to(site_url('achats/demandes/'.$id))->with('success','DA modifiée.'); } catch(\Throwable $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); } }
    public function soumettre(int $id): RedirectResponse { try { service('demandesAchat')->soumettre($id,(int)$this->user()['id']); return redirect()->back()->with('success','DA soumise.'); } catch(\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    public function annuler(int $id): RedirectResponse { try { service('demandesAchat')->annuler($id,(int)$this->user()['id'],(string)$this->request->getPost('motif')); return redirect()->back()->with('success','DA annulée.'); } catch(\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    public function transmettre(int $id): RedirectResponse { try { service('demandesAchat')->transmettreAchat($id,(int)$this->user()['id']); return redirect()->back()->with('success','DA transmise au Service Achat.'); } catch(\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    public function dispatcher(): RedirectResponse { try { service('demandesAchat')->dispatch((int)$this->request->getPost('ligne_id'),(float)$this->request->getPost('quantite'),(int)$this->user()['id'],(int)$this->request->getPost('entrepot_id')); return redirect()->back()->with('success','Dispatch enregistré.'); } catch(\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
}
