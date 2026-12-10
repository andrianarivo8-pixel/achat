<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Complète le socle d'authentification (M2).
 *
 * Les tables utilisateurs / roles / permissions / utilisateur_roles /
 * role_permissions / directions existent depuis la migration Référentiels.
 * « directions » tient lieu de « departments » conformément à la convention
 * de nommage française du projet (M0.4).
 */
class AddAuthentificationFields extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
ALTER TABLE utilisateurs
    ADD COLUMN mot_de_passe_modifie_le TIMESTAMP,
    ADD COLUMN derniere_connexion_le TIMESTAMP,
    ADD COLUMN tentatives_echec INTEGER NOT NULL DEFAULT 0,
    ADD COLUMN verrouille_jusqua TIMESTAMP
SQL);

        $this->db->query('CREATE INDEX idx_utilisateurs_actif ON utilisateurs(actif)');
        $this->db->query('CREATE INDEX idx_delegations_dates ON delegations(date_debut, date_fin)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_delegations_dates');
        $this->db->query('DROP INDEX IF EXISTS idx_utilisateurs_actif');
        $this->db->query(<<<'SQL'
ALTER TABLE utilisateurs
    DROP COLUMN IF EXISTS verrouille_jusqua,
    DROP COLUMN IF EXISTS tentatives_echec,
    DROP COLUMN IF EXISTS derniere_connexion_le,
    DROP COLUMN IF EXISTS mot_de_passe_modifie_le
SQL);
    }
}
