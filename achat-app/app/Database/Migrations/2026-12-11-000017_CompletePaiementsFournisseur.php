<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompletePaiementsFournisseur extends Migration
{
    public function up(): void
    {
        $this->db->query("ALTER TABLE paiements_fournisseur ADD COLUMN IF NOT EXISTS reference_paiement VARCHAR(100)");
        $this->db->query("ALTER TABLE paiements_fournisseur ADD COLUMN IF NOT EXISTS statut VARCHAR(20) NOT NULL DEFAULT 'VALIDE'");
        $this->db->query("ALTER TABLE paiements_fournisseur ADD COLUMN IF NOT EXISTS contre_passe_id INTEGER REFERENCES paiements_fournisseur(id)");
        $this->db->query("ALTER TABLE paiements_fournisseur ADD COLUMN IF NOT EXISTS motif TEXT");
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_paiements_fournisseur_statut ON paiements_fournisseur(statut)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_paiements_fournisseur_statut');
        $this->db->query('ALTER TABLE paiements_fournisseur DROP COLUMN IF EXISTS motif');
        $this->db->query('ALTER TABLE paiements_fournisseur DROP COLUMN IF EXISTS contre_passe_id');
        $this->db->query('ALTER TABLE paiements_fournisseur DROP COLUMN IF EXISTS statut');
        $this->db->query('ALTER TABLE paiements_fournisseur DROP COLUMN IF EXISTS reference_paiement');
    }
}
