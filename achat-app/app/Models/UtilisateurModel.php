<?php

namespace App\Models;

/**
 * Modèle utilisateur (table française `utilisateurs`).
 *
 * Hérite de BaseAuditModel : créations et modifications sont journalisées.
 */
class UtilisateurModel extends BaseAuditModel
{
    protected bool $auditActif      = true;
    protected string $entiteAudit   = 'utilisateurs';
    protected $table            = 'utilisateurs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'nom',
        'courriel',
        'mot_de_passe_hash',
        'direction_id',
        'actif',
        'mot_de_passe_modifie_le',
        'derniere_connexion_le',
        'tentatives_echec',
        'verrouille_jusqua',
        'modifie_le',
        'cree_par',
    ];

    public function parCourriel(string $courriel): ?array
    {
        $utilisateur = $this->where('LOWER(courriel)', mb_strtolower(trim($courriel)))->first();

        return $utilisateur === null ? null : $this->normaliser($utilisateur);
    }

    /**
     * Retourne l'utilisateur avec ses rôles, permissions et direction.
     */
    public function avecRelations(int $id): ?array
    {
        $utilisateur = $this->find($id);

        if ($utilisateur === null) {
            return null;
        }

        $utilisateur = $this->normaliser($utilisateur);

        $utilisateur['roles']       = $this->rolesDe($id);
        $utilisateur['permissions'] = $this->permissionsDe($id);
        $utilisateur['direction']   = null;

        if (! empty($utilisateur['direction_id'])) {
            $utilisateur['direction'] = $this->db->table('directions')
                ->select('id, nom')
                ->where('id', $utilisateur['direction_id'])
                ->get()
                ->getRowArray();
        }

        return $utilisateur;
    }

    /**
     * @return list<array{id: int, code: string, libelle: string}>
     */
    public function rolesDe(int $id): array
    {
        return $this->db->table('roles r')
            ->select('r.id, r.code, r.libelle')
            ->join('utilisateur_roles ur', 'ur.role_id = r.id')
            ->where('ur.utilisateur_id', $id)
            ->orderBy('r.libelle', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<string>
     */
    public function permissionsDe(int $id): array
    {
        $lignes = $this->db->table('permissions p')
            ->select('p.code')
            ->join('role_permissions rp', 'rp.permission_id = p.id')
            ->join('utilisateur_roles ur', 'ur.role_id = rp.role_id')
            ->where('ur.utilisateur_id', $id)
            ->distinct()
            ->orderBy('p.code', 'ASC')
            ->get()
            ->getResultArray();

        return array_column($lignes, 'code');
    }

    /**
     * @param list<int> $roleIds
     */
    public function definirRoles(int $id, array $roleIds): void
    {
        $avant = array_column($this->rolesDe($id), 'code');
        sort($avant);

        $this->db->transStart();
        $this->db->table('utilisateur_roles')->where('utilisateur_id', $id)->delete();

        foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
            if ($roleId > 0) {
                $this->db->table('utilisateur_roles')->insert([
                    'utilisateur_id' => $id,
                    'role_id'        => $roleId,
                ]);
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return;
        }

        $apres = array_column($this->rolesDe($id), 'code');
        sort($apres);

        if ($avant !== $apres) {
            service('audit')->log(
                'roles.modification',
                'utilisateurs',
                $id,
                ['roles' => $avant],
                ['roles' => $apres],
            );
        }
    }

    public function listeAvecRoles(): array
    {
        $utilisateurs = $this->db->table('utilisateurs u')
            ->select('u.id, u.nom, u.courriel, u.actif, u.direction_id, u.derniere_connexion_le, d.nom AS direction_nom')
            ->join('directions d', 'd.id = u.direction_id', 'left')
            ->orderBy('u.nom', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($utilisateurs as &$utilisateur) {
            $utilisateur['actif'] = self::versBool($utilisateur['actif']);
            $utilisateur['roles'] = $this->rolesDe((int) $utilisateur['id']);
        }

        return $utilisateurs;
    }

    public function marquerConnexion(int $id): void
    {
        $this->update($id, [
            'derniere_connexion_le' => date('Y-m-d H:i:s'),
            'tentatives_echec'      => 0,
            'verrouille_jusqua'     => null,
            'modifie_le'            => date('Y-m-d H:i:s'),
        ]);
    }

    public function enregistrerEchec(int $id, int $tentatives, ?string $verrouilleJusqua): void
    {
        $this->update($id, [
            'tentatives_echec'  => $tentatives,
            'verrouille_jusqua' => $verrouilleJusqua,
            'modifie_le'        => date('Y-m-d H:i:s'),
        ]);
    }

    public function reinitialiserEchecs(int $id): void
    {
        $this->update($id, [
            'tentatives_echec'  => 0,
            'verrouille_jusqua' => null,
            'modifie_le'        => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Nombre d'administrateurs actifs (pour éviter de se verrouiller dehors).
     */
    public function compterAdministrateursActifs(): int
    {
        return $this->db->table('utilisateurs u')
            ->join('utilisateur_roles ur', 'ur.utilisateur_id = u.id')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('r.code', 'ADMINISTRATEUR')
            ->where('u.actif', true)
            ->countAllResults();
    }

    /**
     * PostgreSQL renvoie parfois les booléens sous forme 't'/'f'.
     */
    public static function versBool(mixed $valeur): bool
    {
        return in_array($valeur, [true, 1, '1', 't', 'true'], true);
    }

    /**
     * @param array<string, mixed> $utilisateur
     *
     * @return array<string, mixed>
     */
    private function normaliser(array $utilisateur): array
    {
        $utilisateur['actif'] = self::versBool($utilisateur['actif'] ?? false);

        return $utilisateur;
    }
}
