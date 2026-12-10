<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Permissions as PermissionsConfig;

/**
 * Seeder des rôles, permissions et du compte administrateur (M2.3).
 * Idempotent : peut être rejoué sans doublon.
 */
class AuthentificationSeeder extends Seeder
{
    public function run(): void
    {
        $config = config(PermissionsConfig::class);

        foreach ($config->permissions as $code => $libelle) {
            $this->db->query(
                'INSERT INTO permissions (code) VALUES (?) ON CONFLICT (code) DO NOTHING',
                [$code],
            );
        }

        foreach ($config->roles as $code => $role) {
            $this->db->query(
                'INSERT INTO roles (code, libelle) VALUES (?, ?) ON CONFLICT (code) DO NOTHING',
                [$code, $role['libelle']],
            );

            foreach ($role['permissions'] as $permission) {
                $this->db->query(
                    <<<'SQL'
                    INSERT INTO role_permissions (role_id, permission_id)
                    SELECT r.id, p.id
                    FROM roles r, permissions p
                    WHERE r.code = ? AND p.code = ?
                    ON CONFLICT DO NOTHING
                    SQL,
                    [$code, $permission],
                );
            }
        }

        $directionId = $this->assurerDirection('Direction Générale');
        $this->assurerAdministrateur($directionId);
    }

    private function assurerDirection(string $nom): int
    {
        $existante = $this->db->table('directions')->where('nom', $nom)->get()->getRowArray();

        if ($existante !== null) {
            return (int) $existante['id'];
        }

        $this->db->table('directions')->insert(['nom' => $nom]);

        return (int) $this->db->insertID();
    }

    private function assurerAdministrateur(int $directionId): void
    {
        $courriel = 'admin@achat.local';
        $existant = $this->db->table('utilisateurs')->where('courriel', $courriel)->get()->getRowArray();

        if ($existant === null) {
            $this->db->table('utilisateurs')->insert([
                'nom'               => 'Administrateur',
                'courriel'          => $courriel,
                'mot_de_passe_hash' => password_hash('Admin@Achat2026!', PASSWORD_DEFAULT),
                'direction_id'      => $directionId,
                'actif'             => true,
                'cree_le'           => date('Y-m-d H:i:s'),
            ]);

            $utilisateurId = (int) $this->db->insertID();
        } else {
            $utilisateurId = (int) $existant['id'];
        }

        $this->db->query(
            <<<'SQL'
            INSERT INTO utilisateur_roles (utilisateur_id, role_id)
            SELECT ?, r.id FROM roles r WHERE r.code = 'ADMINISTRATEUR'
            ON CONFLICT DO NOTHING
            SQL,
            [$utilisateurId],
        );
    }
}
