<?php

namespace App\Filters;

use App\Exceptions\DroitRefuse;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exige une session valide, puis éventuellement une permission (M2.4).
 *
 * Usages :
 *   ['filter' => 'auth']                                  // connexion requise
 *   ['filter' => 'permission:utilisateurs.gerer']         // permission requise
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('url');

        $utilisateur = service('auth')->utilisateur();

        if ($utilisateur === null) {
            if ($this->attendDuJson($request)) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['erreur' => 'Authentification requise.']);
            }

            return redirect()
                ->to(site_url('connexion'))
                ->with('error', 'Veuillez vous connecter pour continuer.');
        }

        $permission = $arguments[0] ?? null;

        if (is_string($permission) && $permission !== ''
            && ! service('authorization')->can($utilisateur, $permission)) {
            if ($this->attendDuJson($request)) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['erreur' => 'Accès refusé.']);
            }

            throw DroitRefuse::pour($permission);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function attendDuJson(RequestInterface $request): bool
    {
        return $request->isAJAX()
            || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json');
    }
}
