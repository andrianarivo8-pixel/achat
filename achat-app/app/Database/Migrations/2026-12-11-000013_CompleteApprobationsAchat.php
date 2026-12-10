<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteApprobationsAchat extends Migration
{
    public function up(): void
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS approval_thresholds (id SERIAL PRIMARY KEY, niveau INTEGER NOT NULL, role_code VARCHAR(40) NOT NULL, montant_min NUMERIC(18,2) NOT NULL DEFAULT 0, montant_max NUMERIC(18,2), actif BOOLEAN NOT NULL DEFAULT TRUE, cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $this->db->query("ALTER TABLE approbations ADD COLUMN IF NOT EXISTS role_requis VARCHAR(40)");
        $this->db->query("ALTER TABLE approbations ADD COLUMN IF NOT EXISTS priorite_finance VARCHAR(20) CHECK (priorite_finance IN ('DISPONIBILITE','PAIEMENT'))");
        $this->db->query("CREATE UNIQUE INDEX IF NOT EXISTS approval_thresholds_niveau_unique ON approval_thresholds (niveau)");
        $this->db->query("INSERT INTO approval_thresholds (niveau, role_code, montant_min, montant_max) VALUES (1, 'SERVICE_ACHAT', 0, 499999.99), (2, 'FINANCE', 500000, 1999999.99), (3, 'DG', 2000000, NULL) ON CONFLICT (niveau) DO NOTHING");
    }

    public function down(): void
    {
        $this->db->query('DROP TABLE IF EXISTS approval_thresholds');
        $this->db->query('ALTER TABLE approbations DROP COLUMN IF EXISTS priorite_finance');
        $this->db->query('ALTER TABLE approbations DROP COLUMN IF EXISTS role_requis');
    }
}
