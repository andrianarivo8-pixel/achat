<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteRetoursFournisseur extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE retours_fournisseur ADD COLUMN IF NOT EXISTS motif TEXT');
        $this->db->query('ALTER TABLE retours_fournisseur ADD COLUMN IF NOT EXISTS facture_id INTEGER REFERENCES factures_fournisseur(id)');
        $this->db->query('ALTER TABLE retours_fournisseur ADD COLUMN IF NOT EXISTS valide_le TIMESTAMP');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_retours_fournisseur_statut ON retours_fournisseur(statut)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_retours_fournisseur_statut');
        $this->db->query('ALTER TABLE retours_fournisseur DROP COLUMN IF EXISTS valide_le');
        $this->db->query('ALTER TABLE retours_fournisseur DROP COLUMN IF EXISTS facture_id');
        $this->db->query('ALTER TABLE retours_fournisseur DROP COLUMN IF EXISTS motif');
    }
}
