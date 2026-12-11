<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteOperationsStock extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE transferts_stock ADD COLUMN IF NOT EXISTS expedie_le TIMESTAMP');
        $this->db->query('ALTER TABLE transferts_stock ADD COLUMN IF NOT EXISTS recu_le TIMESTAMP');
        $this->db->query('ALTER TABLE ajustements_stock ADD COLUMN IF NOT EXISTS approuve_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE ajustements_stock ADD COLUMN IF NOT EXISTS approuve_le TIMESTAMP');
        $this->db->query('ALTER TABLE rebuts_stock ADD COLUMN IF NOT EXISTS approuve_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE rebuts_stock ADD COLUMN IF NOT EXISTS approuve_le TIMESTAMP');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE rebuts_stock DROP COLUMN IF EXISTS approuve_le');
        $this->db->query('ALTER TABLE rebuts_stock DROP COLUMN IF EXISTS approuve_par');
        $this->db->query('ALTER TABLE ajustements_stock DROP COLUMN IF EXISTS approuve_le');
        $this->db->query('ALTER TABLE ajustements_stock DROP COLUMN IF EXISTS approuve_par');
        $this->db->query('ALTER TABLE transferts_stock DROP COLUMN IF EXISTS recu_le');
        $this->db->query('ALTER TABLE transferts_stock DROP COLUMN IF EXISTS expedie_le');
    }
}
