<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Compléments M7 : unicité et dérogation documentée. */
class CompleteOffresFournisseur extends Migration
{
    public function up(): void
    {
        $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS offres_da_fournisseur_unique ON offres_fournisseur (demande_achat_id, fournisseur_id)');
        $this->db->query('ALTER TABLE decisions_choix_offre ADD COLUMN IF NOT EXISTS derogation_motif TEXT');
        $this->db->query('ALTER TABLE decisions_choix_offre ADD COLUMN IF NOT EXISTS derogation_approuvee_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE decisions_choix_offre ADD COLUMN IF NOT EXISTS disponibilite_confirmee_par INTEGER REFERENCES utilisateurs(id)');
        $this->db->query('ALTER TABLE lignes_offre ADD CONSTRAINT lignes_offre_quantite_positive CHECK (quantite > 0)');
        $this->db->query('ALTER TABLE lignes_offre ADD CONSTRAINT lignes_offre_prix_positif CHECK (prix_unitaire >= 0)');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE lignes_offre DROP CONSTRAINT IF EXISTS lignes_offre_prix_positif');
        $this->db->query('ALTER TABLE lignes_offre DROP CONSTRAINT IF EXISTS lignes_offre_quantite_positive');
        $this->db->query('ALTER TABLE decisions_choix_offre DROP COLUMN IF EXISTS disponibilite_confirmee_par');
        $this->db->query('ALTER TABLE decisions_choix_offre DROP COLUMN IF EXISTS derogation_approuvee_par');
        $this->db->query('ALTER TABLE decisions_choix_offre DROP COLUMN IF EXISTS derogation_motif');
        $this->db->query('DROP INDEX IF EXISTS offres_da_fournisseur_unique');
    }
}
