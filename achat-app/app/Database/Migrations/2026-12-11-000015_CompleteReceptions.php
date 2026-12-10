<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteReceptions extends Migration
{
    public function up(): void
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS quality_rejections (id SERIAL PRIMARY KEY, ligne_reception_id INTEGER NOT NULL REFERENCES lignes_reception(id), quantite NUMERIC(18,3) NOT NULL, motif TEXT NOT NULL, cree_par INTEGER REFERENCES utilisateurs(id), cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $this->db->query("ALTER TABLE receptions ADD COLUMN IF NOT EXISTS date_reception DATE");
        $this->db->query("ALTER TABLE receptions ADD COLUMN IF NOT EXISTS corrigee_le TIMESTAMP");
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS quality_rejections');
        $this->db->query('ALTER TABLE receptions DROP COLUMN IF EXISTS corrigee_le');
        $this->db->query('ALTER TABLE receptions DROP COLUMN IF EXISTS date_reception');
    }
}
