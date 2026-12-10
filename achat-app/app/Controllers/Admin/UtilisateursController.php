<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DirectionModel;
use App\Models\RoleModel;
use App\Models\UtilisateurModel;

class UtilisateursController extends BaseController
{
    protected UtilisateurModel $utilisateurs;
    protected RoleModel $roles;
    protected DirectionModel $directions;

    public function __construct()
    {
        $this->utilisateurs = new UtilisateurModel();
        $this->roles        = new RoleModel();
        $this->directions   = new DirectionModel();
    }

    public function index(): string
    {
        return view('admin/utilisateurs/index', [
            'title'        => 'Utilisateurs',
            'utilisateurs' => $this->utilisateurs->listeAvecRoles(),
        ]);
    }

    public function nouveau(): string
    {
        return view('admin/utilisateurs/form', [
            'title'        => 'Nouvel utilisateur',
            'utilisateur'  => null,
            'roles'        => $this->roles->orderBy('libelle')->findAll(),
            'directions'   => $this->directions->orderBy('nom')->findAll(),
        ]);
    }

    public function creer(): \CodeIgniter\HTTP\RedirectResponse
    {
        $regles = [
            'nom'      => 'required|min_length[2]|max_length[150]',
            'courriel' => 'required|valid_email|max_length[180]|is_unique[utilisateurs.courriel]',
            'roles'    => 'required',
        ];

        if (! $this->validate($regles)) {
            return redirect()->back()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $motDePasse = (string) $this->request->getPost('mot_de_passe');
        $erreurs    = service('auth')->verifierPolitique($motDePasse);

        if ($erreurs !== []) {
            return redirect()->back()
                ->with('error', implode(' ', $erreurs));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->utilisateurs->insert([
            'nom'               => trim((string) $this->request->getPost('nom')),
            'courriel'          => mb_strtolower(trim((string) $this->request->getPost('courriel'))),
            'mot_de_passe_hash' => service('auth')->hacher($motDePasse),
            'direction_id'      => $this->directionOuNull(),
            'actif'             => true,
            'mot_de_passe_modifie_le' => date('Y-m-d H:i:s'),
            'cree_le'           => date('Y-m-d H:i:s'),
            'cree_par'          => (int) (service('auth')->utilisateur()['id'] ?? 0) ?: null,
        ]);

        $id = (int) $this->utilisateurs->getInsertID();
        $this->utilisateurs->definirRoles($id, (array) $this->request->getPost('roles'));

        $db->transComplete();

        return redirect()->to(site_url('admin/utilisateurs'))
            ->with('success', 'Utilisateur créé.');
    }

    public function modifier(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $utilisateur = $this->utilisateurs->avecRelations($id);

        if ($utilisateur === null) {
            return redirect()->to(site_url('admin/utilisateurs'))
                ->with('error', 'Utilisateur introuvable.');
        }

        return view('admin/utilisateurs/form', [
            'title'       => 'Modifier un utilisateur',
            'utilisateur' => $utilisateur,
            'roles'       => $this->roles->orderBy('libelle')->findAll(),
            'directions'  => $this->directions->orderBy('nom')->findAll(),
        ]);
    }

    public function enregistrer(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $utilisateur = $this->utilisateurs->find($id);

        if ($utilisateur === null) {
            return redirect()->to(site_url('admin/utilisateurs'))
                ->with('error', 'Utilisateur introuvable.');
        }

        $regles = [
            'nom'      => 'required|min_length[2]|max_length[150]',
            'courriel' => 'required|valid_email|max_length[180]|is_unique[utilisateurs.courriel,id,' . $id . ']',
            'roles'    => 'required',
        ];

        if (! $this->validate($regles)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->utilisateurs->update($id, [
            'nom'          => trim((string) $this->request->getPost('nom')),
            'courriel'     => mb_strtolower(trim((string) $this->request->getPost('courriel'))),
            'direction_id' => $this->directionOuNull(),
            'modifie_le'   => date('Y-m-d H:i:s'),
        ]);

        $this->utilisateurs->definirRoles($id, (array) $this->request->getPost('roles'));

        $db->transComplete();

        return redirect()->to(site_url('admin/utilisateurs'))
            ->with('success', 'Utilisateur mis à jour.');
    }

    public function basculer(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $utilisateur = $this->utilisateurs->find($id);

        if ($utilisateur === null) {
            return redirect()->to(site_url('admin/utilisateurs'))
                ->with('error', 'Utilisateur introuvable.');
        }

        $courant = service('auth')->utilisateur();

        if ($courant !== null && (int) $courant['id'] === $id) {
            return redirect()->to(site_url('admin/utilisateurs'))
                ->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        $devientInactif = UtilisateurModel::versBool($utilisateur['actif']);

        if ($devientInactif && $this->estAdministrateurActif($id)
            && $this->utilisateurs->compterAdministrateursActifs() <= 1) {
            return redirect()->to(site_url('admin/utilisateurs'))
                ->with('error', 'Impossible de désactiver le dernier administrateur actif.');
        }

        $this->utilisateurs->update($id, [
            'actif'      => ! $devientInactif,
            'modifie_le' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/utilisateurs'))
            ->with('success', $devientInactif ? 'Utilisateur désactivé.' : 'Utilisateur réactivé.');
    }

    private function directionOuNull(): ?int
    {
        $direction = (int) $this->request->getPost('direction_id');

        return $direction > 0 ? $direction : null;
    }

    private function estAdministrateurActif(int $id): bool
    {
        foreach ($this->utilisateurs->rolesDe($id) as $role) {
            if ($role['code'] === 'ADMINISTRATEUR') {
                return true;
            }
        }

        return false;
    }
}
