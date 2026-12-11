<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteInventaire extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE comptages_inventaire ADD COLUMN IF NOT EXISTS cout_theorique NUMERIC(18,4) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE ecarts_inventaire ADD COLUMN IF NOT EXISTS approuve_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE ecarts_inventaire ADD COLUMN IF NOT EXISTS approuve_le TIMESTAMP');
        $this->db->query('ALTER TABLE sessions_inventaire ADD COLUMN IF NOT EXISTS approuve_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE sessions_inventaire ADD COLUMN IF NOT EXISTS cloturee_le TIMESTAMP');
        $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS uq_comptage_inventaire_session_article ON comptages_inventaire(session_id, article_id)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS uq_comptage_inventaire_session_article');
        $this->db->query('ALTER TABLE sessions_inventaire DROP COLUMN IF EXISTS cloturee_le');
        $this->db->query('ALTER TABLE sessions_inventaire DROP COLUMN IF EXISTS approuve_par');
        $this->db->query('ALTER TABLE ecarts_inventaire DROP COLUMN IF EXISTS approuve_le');
        $this->db->query('ALTER TABLE ecarts_inventaire DROP COLUMN IF EXISTS approuve_par');
        $this->db->query('ALTER TABLE comptages_inventaire DROP COLUMN IF EXISTS cout_theorique');
    }
}
