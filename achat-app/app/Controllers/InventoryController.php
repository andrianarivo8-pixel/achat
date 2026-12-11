<?php

namespace App\Controllers;

use App\Models\EntrepotModel;
use CodeIgniter\HTTP\RedirectResponse;

class InventoryController extends BaseController
{
    private function uid(): int { return (int)(service('auth')->utilisateur()['id']??0); }
    private function back(string $message,string $type='success'): RedirectResponse { return redirect()->to(site_url('stock/inventaires'))->with($type,$message); }
    public function index(): string
    {
        $db=db_connect();$sessions=$db->table('sessions_inventaire s')->select('s.*,e.code entrepot_code,u.nom createur')->join('entrepots e','e.id=s.entrepot_id')->join('utilisateurs u','u.id=s.cree_par','left')->orderBy('s.id','DESC')->get()->getResultArray();
        return view('stock/inventaires',['title'=>'Inventaires','sessions'=>$sessions,'entrepots'=>(new EntrepotModel())->where('actif',true)->orderBy('code')->findAll()]);
    }
    public function ouvrir(): RedirectResponse { try{$id=service('inventory')->ouvrir((int)$this->request->getPost('entrepot_id'),$this->uid());return $this->back("Inventaire #$id ouvert.");}catch(\Throwable $e){return $this->back($e->getMessage(),'error');} }
    public function compter(int $id): string
    { $db=db_connect();$s=$db->table('sessions_inventaire')->where('id',$id)->get()->getRowArray();$l=$db->table('comptages_inventaire c')->select('c.id,c.article_id,c.quantite_comptee,a.code article_code,a.libelle article_libelle')->join('articles a','a.id=c.article_id')->where('c.session_id',$id)->orderBy('a.code')->get()->getResultArray();return view('stock/inventaire_compter',['title'=>'Comptage inventaire','session'=>$s,'lignes'=>$l]); }
    public function enregistrerComptage(int $id): RedirectResponse { try{service('inventory')->compter($id,(int)$this->request->getPost('article_id'),(float)$this->request->getPost('quantite_comptee'),$this->uid());return $this->back('Comptage enregistré.');}catch(\Throwable $e){return $this->back($e->getMessage(),'error');} }
    public function rapprocher(int $id): RedirectResponse { try{service('inventory')->rapprocher($id);return $this->back('Écarts calculés.');}catch(\Throwable $e){return $this->back($e->getMessage(),'error');} }
    public function approuver(int $id): RedirectResponse { try{service('inventory')->approuver($id,$this->uid(),service('auth')->utilisateur()??[]);return $this->back('Inventaire approuvé et clôturé.');}catch(\Throwable $e){return $this->back($e->getMessage(),'error');} }
}
