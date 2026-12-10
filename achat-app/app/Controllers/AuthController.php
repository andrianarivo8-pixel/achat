<?php

namespace App\Controllers;

class AuthController extends BaseController
{
    public function connexion(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (service('auth')->estConnecte()) {
            return redirect()->to(site_url('/'));
        }

        return view('auth/connexion', ['title' => 'Connexion']);
    }

    public function tenterConnexion(): \CodeIgniter\HTTP\RedirectResponse
    {
        $regles = [
            'courriel'     => 'required|valid_email',
            'mot_de_passe' => 'required',
        ];

        if (! $this->validate($regles)) {
            return redirect()->back()
                ->with('error', 'Veuillez saisir un courriel valide et votre mot de passe.');
        }

        $resultat = service('auth')->tenterConnexion(
            (string) $this->request->getPost('courriel'),
            (string) $this->request->getPost('mot_de_passe'),
        );

        if (! $resultat['succes']) {
            return redirect()->back()->with('error', $resultat['message']);
        }

        return redirect()->to(site_url('/'))
            ->with('success', 'Connexion réussie.');
    }

    public function deconnexion(): \CodeIgniter\HTTP\RedirectResponse
    {
        service('auth')->deconnecter();

        return redirect()->to(site_url('connexion'))
            ->with('success', 'Vous êtes déconnecté.');
    }

    public function motDePasse(): string
    {
        return view('auth/mot_de_passe', ['title' => 'Changer mon mot de passe']);
    }

    public function profil(): string
    {
        return view('auth/profil', ['title' => 'Mon profil', 'utilisateur' => service('auth')->utilisateur()]);
    }

    public function changerMotDePasse(): \CodeIgniter\HTTP\RedirectResponse
    {
        $utilisateur = service('auth')->utilisateur();

        if ($utilisateur === null) {
            return redirect()->to(site_url('connexion'));
        }

        $regles = [
            'mot_de_passe_actuel' => 'required',
            'nouveau_mot_de_passe' => 'required',
            'confirmation'         => 'required|matches[nouveau_mot_de_passe]',
        ];

        if (! $this->validate($regles)) {
            return redirect()->back()
                ->with('error', 'Veuillez remplir correctement les trois champs. La confirmation doit correspondre.');
        }

        $erreurs = service('auth')->changerMotDePasse(
            (int) $utilisateur['id'],
            (string) $this->request->getPost('mot_de_passe_actuel'),
            (string) $this->request->getPost('nouveau_mot_de_passe'),
            (string) $this->request->getPost('confirmation'),
        );

        if ($erreurs !== []) {
            return redirect()->back()->with('error', implode(' ', $erreurs));
        }

        return redirect()->to(site_url('/'))
            ->with('success', 'Votre mot de passe a été modifié.');
    }
}
