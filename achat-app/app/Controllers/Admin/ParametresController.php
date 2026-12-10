<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Parametres as ParametresConfig;

class ParametresController extends BaseController
{
    public function index(): string
    {
        return view('admin/parametres/index', [
            'title'    => 'Paramètres',
            'config'   => config(ParametresConfig::class),
            'valeurs'  => service('settings')->tous(),
        ]);
    }

    public function enregistrer(): \CodeIgniter\HTTP\RedirectResponse
    {
        $config  = config(ParametresConfig::class);
        $connus  = array_keys($config->parametres());
        $saisies = $this->request->getPost('parametres');

        if (! is_array($saisies)) {
            return redirect()->back()->with('error', 'Aucun paramètre reçu.');
        }

        // Seuls les paramètres connus sont acceptés.
        $valeurs = array_intersect_key($saisies, array_flip($connus));
        $erreurs = service('settings')->definirPlusieurs($valeurs);

        if ($erreurs !== []) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $erreurs));
        }

        return redirect()->to(site_url('admin/parametres'))
            ->with('success', 'Les paramètres ont été enregistrés.');
    }
}
