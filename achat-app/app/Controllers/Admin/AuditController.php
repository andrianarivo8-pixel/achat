<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UtilisateurModel;

class AuditController extends BaseController
{
    public function index(): string
    {
        $filtres = [
            'utilisateur_id' => $this->request->getGet('utilisateur_id'),
            'entite'         => $this->request->getGet('entite'),
            'action'         => $this->request->getGet('action'),
            'date_debut'     => $this->dateOuNull($this->request->getGet('date_debut')),
            'date_fin'       => $this->dateOuNull($this->request->getGet('date_fin')),
            'q'              => $this->request->getGet('q'),
            'page'           => $this->request->getGet('page'),
        ];

        $audit        = service('audit');
        $resultat     = $audit->rechercher($filtres);
        $utilisateurs = (new UtilisateurModel())->orderBy('nom', 'ASC')->findAll();

        return view('admin/audit/index', [
            'title'        => 'Journal d\'audit',
            'filtres'      => $filtres,
            'resultat'     => $resultat,
            'utilisateurs' => $utilisateurs,
            'entites'      => $audit->entites(),
            'actions'      => $audit->actions(),
        ]);
    }

    private function dateOuNull(mixed $date): ?string
    {
        $date = trim((string) $date);

        if ($date === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        return $date;
    }
}
