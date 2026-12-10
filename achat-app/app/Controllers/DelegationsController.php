<?php

namespace App\Controllers;

use App\Models\UtilisateurModel;

class DelegationsController extends BaseController
{
    public function index(): string
    {
        $courant = service('auth')->utilisateur();
        $service = service('delegation');

        return view('delegations/index', [
            'title'      => 'Mes délégations',
            'recues'     => $service->activesPour((int) $courant['id']),
            'accordees'  => $service->accordeesPar((int) $courant['id']),
        ]);
    }

    public function nouveau(): string
    {
        $courant = service('auth')->utilisateur();
        $autres  = (new UtilisateurModel())
            ->where('actif', true)
            ->where('id !=', (int) $courant['id'])
            ->orderBy('nom')
            ->findAll();

        return view('delegations/form', [
            'title'    => 'Nouvelle délégation',
            'autres'   => $autres,
            'aujourdhui' => date('Y-m-d'),
        ]);
    }

    public function creer(): \CodeIgniter\HTTP\RedirectResponse
    {
        $courant = service('auth')->utilisateur();

        $regles = [
            'a_utilisateur_id' => 'required|is_natural_no_zero',
            'date_debut'       => 'required|valid_date[Y-m-d]',
            'date_fin'         => 'permit_empty|valid_date[Y-m-d]',
        ];

        if (! $this->validate($regles)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $erreurs = service('delegation')->creer(
            (int) $courant['id'],
            (int) $this->request->getPost('a_utilisateur_id'),
            (string) $this->request->getPost('date_debut'),
            (string) ($this->request->getPost('date_fin') ?: ''),
            (int) $courant['id'],
        );

        if ($erreurs !== []) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $erreurs));
        }

        return redirect()->to(site_url('delegations'))
            ->with('success', 'Délégation enregistrée.');
    }

    public function supprimer(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $courant = service('auth')->utilisateur();
        $admin   = service('authorization')->can($courant, 'delegation.gerer');

        if (! service('delegation')->supprimer($id, (int) $courant['id'], $admin)) {
            return redirect()->to(site_url('delegations'))
                ->with('error', 'Délégation introuvable ou non autorisée.');
        }

        return redirect()->to(site_url('delegations'))
            ->with('success', 'Délégation supprimée.');
    }
}
