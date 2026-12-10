<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteFacturesFournisseur extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE factures_fournisseur ADD COLUMN IF NOT EXISTS date_facture DATE');
        $this->db->query('ALTER TABLE factures_fournisseur ADD COLUMN IF NOT EXISTS motif_blocage TEXT');
        $this->db->query('ALTER TABLE factures_fournisseur ADD COLUMN IF NOT EXISTS debloquee_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE factures_fournisseur ADD COLUMN IF NOT EXISTS validee_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_factures_fournisseur_statut ON factures_fournisseur(statut)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_factures_fournisseur_statut');
        $this->db->query('ALTER TABLE factures_fournisseur DROP COLUMN IF EXISTS validee_par');
        $this->db->query('ALTER TABLE factures_fournisseur DROP COLUMN IF EXISTS debloquee_par');
        $this->db->query('ALTER TABLE factures_fournisseur DROP COLUMN IF EXISTS motif_blocage');
        $this->db->query('ALTER TABLE factures_fournisseur DROP COLUMN IF EXISTS date_facture');
    }
}
