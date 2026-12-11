<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteDevisVentes extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS total_ht NUMERIC(18,2) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS total_tva NUMERIC(18,2) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS total_ttc NUMERIC(18,2) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS remise_approuvee_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS motif_remise TEXT');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS credit_bloque BOOLEAN NOT NULL DEFAULT FALSE');
        $this->db->query('ALTER TABLE devis ADD COLUMN IF NOT EXISTS credit_debloque_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE commandes_client ADD COLUMN IF NOT EXISTS total_ht NUMERIC(18,2) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE commandes_client ADD COLUMN IF NOT EXISTS total_tva NUMERIC(18,2) NOT NULL DEFAULT 0');
        $this->db->query('ALTER TABLE commandes_client ADD COLUMN IF NOT EXISTS total_ttc NUMERIC(18,2) NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        foreach(['total_ttc','total_tva','total_ht'] as $column)$this->db->query('ALTER TABLE commandes_client DROP COLUMN IF EXISTS '.$column);
        foreach(['credit_debloque_par','credit_bloque','motif_remise','remise_approuvee_par','total_ttc','total_tva','total_ht'] as $column)$this->db->query('ALTER TABLE devis DROP COLUMN IF EXISTS '.$column);
    }
}
