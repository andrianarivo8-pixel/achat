<?php

namespace App\Controllers;

use App\Models\{ArticleModel, EntrepotModel};
use CodeIgniter\HTTP\RedirectResponse;

class StockOperationsController extends BaseController
{
    private function retour(string $message, string $type = 'success'): RedirectResponse
    {
        return redirect()->to(site_url('stock/operations'))->with($type, $message);
    }

    public function index(): string
    {
        $db = db_connect();
        $transferts = $db->table('transferts_stock t')->select('t.*, es.code source_code, ed.code destination_code, u.nom createur')
            ->join('entrepots es', 'es.id=t.entrepot_source_id')->join('entrepots ed', 'ed.id=t.entrepot_destination_id')
            ->join('utilisateurs u', 'u.id=t.cree_par', 'left')->orderBy('t.id', 'DESC')->get()->getResultArray();
        $rebuts = $db->table('rebuts_stock r')->select('r.*, a.code article_code, e.code entrepot_code, u.nom createur')->join('articles a', 'a.id=r.article_id')->join('entrepots e', 'e.id=r.entrepot_id')->join('utilisateurs u', 'u.id=r.cree_par', 'left')->orderBy('r.id', 'DESC')->get()->getResultArray();
        $ajustements = $db->table('ajustements_stock a')->select('a.*, ar.code article_code, e.code entrepot_code, u.nom createur')->join('articles ar', 'ar.id=a.article_id')->join('entrepots e', 'e.id=a.entrepot_id')->join('utilisateurs u', 'u.id=a.cree_par', 'left')->orderBy('a.id', 'DESC')->get()->getResultArray();
        return view('stock/operations', ['title'=>'Opérations de stock', 'transferts'=>$transferts, 'rebuts'=>$rebuts, 'ajustements'=>$ajustements,
            'articles'=>(new ArticleModel())->where('actif', true)->orderBy('code')->findAll(), 'entrepots'=>(new EntrepotModel())->where('actif', true)->orderBy('code')->findAll()]);
    }

    private function userId(): int { return (int) (service('auth')->utilisateur()['id'] ?? 0); }
    private function user(): array { return service('auth')->utilisateur() ?? []; }

    public function creerTransfert(): RedirectResponse { try { $id=service('stockOperations')->creerTransfert((int)$this->request->getPost('source_id'),(int)$this->request->getPost('destination_id'),(int)$this->request->getPost('article_id'),(float)$this->request->getPost('quantite'),$this->userId()); return $this->retour("Transfert #$id créé en brouillon."); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function expedier(int $id): RedirectResponse { try { service('stockOperations')->expedier($id,$this->userId()); return $this->retour('Transfert expédié : stock source diminué, quantité en transit.'); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function recevoir(int $id): RedirectResponse { try { service('stockOperations')->recevoir($id,$this->userId()); return $this->retour('Transfert réceptionné : stock destination augmenté.'); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function creerRebut(): RedirectResponse { try { $id=service('stockOperations')->creerRebut((int)$this->request->getPost('article_id'),(int)$this->request->getPost('entrepot_id'),(float)$this->request->getPost('quantite'),(string)$this->request->getPost('motif'),$this->userId()); return $this->retour("Rebut #$id enregistré en attente d'approbation."); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function approuverRebut(int $id): RedirectResponse { try { service('stockOperations')->approuverRebut($id,$this->userId(),$this->user()); return $this->retour('Rebut approuvé et sortie de stock tracée.'); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function creerAjustement(): RedirectResponse { try { $id=service('stockOperations')->creerAjustement((int)$this->request->getPost('article_id'),(int)$this->request->getPost('entrepot_id'),(float)$this->request->getPost('ecart'),(string)$this->request->getPost('motif'),$this->userId()); return $this->retour("Ajustement #$id enregistré en attente d'approbation."); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function approuverAjustement(int $id): RedirectResponse { try { service('stockOperations')->approuverAjustement($id,$this->userId(),$this->user()); return $this->retour('Ajustement approuvé et mouvement correctif tracé.'); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
    public function quarantaine(): RedirectResponse { try { service('stockOperations')->quarantaine((int)$this->request->getPost('article_id'),(int)$this->request->getPost('entrepot_id'),(float)$this->request->getPost('quantite'),(string)$this->request->getPost('action'),$this->userId()); return $this->retour('Opération de quarantaine enregistrée.'); } catch (\Throwable $e) { return $this->retour($e->getMessage(),'error'); } }
}
