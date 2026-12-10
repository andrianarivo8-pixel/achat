<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Compléments M6 : lignes article ou libellé libre. */
class CompleteDemandesAchat extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE demandes_achat ADD COLUMN IF NOT EXISTS departement_id INTEGER REFERENCES directions(id)');
        $this->db->query('ALTER TABLE lignes_demande_achat ADD COLUMN IF NOT EXISTS libelle_libre VARCHAR(255)');
        $this->db->query('ALTER TABLE lignes_demande_achat ALTER COLUMN article_id DROP NOT NULL');
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ligne_da_article_ou_libelle') THEN ALTER TABLE lignes_demande_achat ADD CONSTRAINT ligne_da_article_ou_libelle CHECK (article_id IS NOT NULL OR NULLIF(BTRIM(libelle_libre), '') IS NOT NULL); END IF; END $$");
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ligne_da_quantite_positive') THEN ALTER TABLE lignes_demande_achat ADD CONSTRAINT ligne_da_quantite_positive CHECK (quantite > 0); END IF; END $$");
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'dispatch_da_quantite_positive') THEN ALTER TABLE dispatchs_internes ADD CONSTRAINT dispatch_da_quantite_positive CHECK (quantite > 0); END IF; END $$");
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE dispatchs_internes DROP CONSTRAINT IF EXISTS dispatch_da_quantite_positive');
        $this->db->query('ALTER TABLE lignes_demande_achat DROP CONSTRAINT IF EXISTS ligne_da_quantite_positive');
        $this->db->query('ALTER TABLE lignes_demande_achat DROP CONSTRAINT IF EXISTS ligne_da_article_ou_libelle');
        $this->db->query('ALTER TABLE lignes_demande_achat ALTER COLUMN article_id SET NOT NULL');
        $this->db->query('ALTER TABLE lignes_demande_achat DROP COLUMN IF EXISTS libelle_libre');
        $this->db->query('ALTER TABLE demandes_achat DROP COLUMN IF EXISTS departement_id');
    }
}
