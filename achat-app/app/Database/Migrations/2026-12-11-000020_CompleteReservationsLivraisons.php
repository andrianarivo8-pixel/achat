<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteReservationsLivraisons extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE commandes_client ADD COLUMN IF NOT EXISTS entrepot_id INTEGER REFERENCES entrepots(id)');
        $this->db->query("ALTER TABLE reservations_stock ADD COLUMN IF NOT EXISTS statut VARCHAR(20) NOT NULL DEFAULT 'ACTIVE'");
        $this->db->query('ALTER TABLE reservations_stock ADD COLUMN IF NOT EXISTS quantite_restante NUMERIC(18,3)');
        $this->db->query("UPDATE reservations_stock SET quantite_restante=quantite WHERE quantite_restante IS NULL");
        $this->db->query('ALTER TABLE commandes_client ADD COLUMN IF NOT EXISTS annule_le TIMESTAMP');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE commandes_client DROP COLUMN IF EXISTS annule_le');
        $this->db->query('ALTER TABLE reservations_stock DROP COLUMN IF EXISTS quantite_restante');
        $this->db->query('ALTER TABLE reservations_stock DROP COLUMN IF EXISTS statut');
        $this->db->query('ALTER TABLE commandes_client DROP COLUMN IF EXISTS entrepot_id');
    }
}
