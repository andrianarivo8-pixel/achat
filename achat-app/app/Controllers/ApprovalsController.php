<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class ApprovalsController extends BaseController
{
    private function user(): array { return service('auth')->utilisateur() ?? []; }

    public function index(): string
    {
        $user=$this->user();
        $approbations=service('approvals')->aTraiter($user); foreach($approbations as &$approval)$approval['historique']=service('approvals')->historique((int)$approval['offre_id']);
        return view('achats/approbations/index',['title'=>'Approbations à traiter','approbations'=>$approbations,'seuils'=>service('approvals')->seuils()]);
    }

    public function decider(int $id): RedirectResponse
    {
        try { service('approvals')->decider($id,(int)$this->user()['id'],$this->user(),(string)$this->request->getPost('decision'),$this->request->getPost('motif'),$this->request->getPost('priorite_finance')); return redirect()->back()->with('success','Décision enregistrée.'); }
        catch (\Throwable $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); }
    }

    public function demarrer(): RedirectResponse
    {
        try { service('authorization')->exiger($this->user(),'offre.gerer'); service('approvals')->demarrer((int)$this->request->getPost('demande_achat_id'),(int)$this->request->getPost('offre_id'),(int)$this->user()['id']); return redirect()->back()->with('success','Circuit d’approbation lancé.'); }
        catch (\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); }
    }
}
