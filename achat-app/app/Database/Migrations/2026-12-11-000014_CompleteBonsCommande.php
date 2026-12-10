<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteBonsCommande extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE bons_commande ADD COLUMN IF NOT EXISTS motif_cloture TEXT');
        $this->db->query('ALTER TABLE bons_commande ADD COLUMN IF NOT EXISTS annule_le TIMESTAMP');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_bons_commande_demande ON bons_commande(demande_achat_id)');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE bons_commande DROP COLUMN IF EXISTS annule_le');
        $this->db->query('ALTER TABLE bons_commande DROP COLUMN IF EXISTS motif_cloture');
    }
}
