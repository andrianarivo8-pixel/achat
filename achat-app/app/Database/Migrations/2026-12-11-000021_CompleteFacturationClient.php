<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteFacturationClient extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE factures_client ADD COLUMN IF NOT EXISTS date_facture DATE');
        $this->db->query('ALTER TABLE factures_client ADD COLUMN IF NOT EXISTS motif_annulation TEXT');
        $this->db->query('ALTER TABLE encaissements ADD COLUMN IF NOT EXISTS reference_encaissement VARCHAR(100)');
        $this->db->query("ALTER TABLE encaissements ADD COLUMN IF NOT EXISTS statut VARCHAR(20) NOT NULL DEFAULT 'VALIDE'");
        $this->db->query('ALTER TABLE encaissements ADD COLUMN IF NOT EXISTS contre_passe_id INTEGER REFERENCES encaissements(id)');
        $this->db->query('ALTER TABLE retours_client ADD COLUMN IF NOT EXISTS livraison_id INTEGER REFERENCES livraisons(id)');
        $this->db->query('ALTER TABLE retours_client ADD COLUMN IF NOT EXISTS motif TEXT');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_factures_client_statut ON factures_client(statut)');
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_factures_client_statut');
        $this->db->query('ALTER TABLE retours_client DROP COLUMN IF EXISTS motif');
        $this->db->query('ALTER TABLE retours_client DROP COLUMN IF EXISTS livraison_id');
        $this->db->query('ALTER TABLE encaissements DROP COLUMN IF EXISTS contre_passe_id');
        $this->db->query('ALTER TABLE encaissements DROP COLUMN IF EXISTS statut');
        $this->db->query('ALTER TABLE encaissements DROP COLUMN IF EXISTS reference_encaissement');
        $this->db->query('ALTER TABLE factures_client DROP COLUMN IF EXISTS motif_annulation');
        $this->db->query('ALTER TABLE factures_client DROP COLUMN IF EXISTS date_facture');
    }
}
