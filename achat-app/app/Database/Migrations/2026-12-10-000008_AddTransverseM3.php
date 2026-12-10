<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Complète les tables transverses (M3).
 *
 * Les tables journal_audit, historique_statuts, approbations, pieces_jointes,
 * sequences_numerotation et parametres existent déjà depuis la migration
 * CreateTransverse. Cette migration ajoute :
 * - le motif d'audit ;
 * - les métadonnées de pièce jointe nécessaires au contrôle d'upload ;
 * - les triggers PostgreSQL qui rendent le journal d'audit et l'historique
 *   des statuts strictement immuables (M3.5).
 *
 * Correspondance avec le vocabulaire de la todo :
 *   audit_logs          -> journal_audit
 *   status_history      -> historique_statuts
 *   approvals           -> approbations
 *   attachments         -> pieces_jointes
 *   number_sequences    -> sequences_numerotation
 *   settings            -> parametres
 */
class AddTransverseM3 extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
ALTER TABLE journal_audit
    ADD COLUMN motif TEXT
SQL);

        $this->db->query(<<<'SQL'
ALTER TABLE pieces_jointes
    ADD COLUMN nom_original VARCHAR(255),
    ADD COLUMN type_mime VARCHAR(150),
    ADD COLUMN taille_octets INTEGER
SQL);

        $this->db->query('CREATE INDEX idx_journal_audit_date ON journal_audit(cree_le DESC)');
        $this->db->query('CREATE INDEX idx_journal_audit_utilisateur ON journal_audit(utilisateur_id)');
        $this->db->query('CREATE INDEX idx_historique_statuts_date ON historique_statuts(cree_le DESC)');
        $this->db->query('CREATE INDEX idx_pieces_jointes_doc ON pieces_jointes(type_document, document_id)');

        // Les écritures d'audit sont autorisées (INSERT), mais aucune ligne
        // existante ne peut être modifiée ou supprimée, même par l'application.
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION refuser_modification_audit()
RETURNS TRIGGER AS $$
BEGIN
    RAISE EXCEPTION 'La table % est append-only : modification et suppression interdites.', TG_TABLE_NAME
        USING ERRCODE = '42501';
END;
$$ LANGUAGE plpgsql
SQL);

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_journal_audit_immuable
    BEFORE UPDATE OR DELETE ON journal_audit
    FOR EACH ROW EXECUTE FUNCTION refuser_modification_audit()
SQL);

        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_historique_statuts_immuable
    BEFORE UPDATE OR DELETE ON historique_statuts
    FOR EACH ROW EXECUTE FUNCTION refuser_modification_audit()
SQL);
    }

    public function down(): void
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_historique_statuts_immuable ON historique_statuts');
        $this->db->query('DROP TRIGGER IF EXISTS trg_journal_audit_immuable ON journal_audit');
        $this->db->query('DROP FUNCTION IF EXISTS refuser_modification_audit()');

        $this->db->query('DROP INDEX IF EXISTS idx_pieces_jointes_doc');
        $this->db->query('DROP INDEX IF EXISTS idx_historique_statuts_date');
        $this->db->query('DROP INDEX IF EXISTS idx_journal_audit_utilisateur');
        $this->db->query('DROP INDEX IF EXISTS idx_journal_audit_date');

        $this->db->query(<<<'SQL'
ALTER TABLE pieces_jointes
    DROP COLUMN IF EXISTS taille_octets,
    DROP COLUMN IF EXISTS type_mime,
    DROP COLUMN IF EXISTS nom_original
SQL);

        $this->db->query('ALTER TABLE journal_audit DROP COLUMN IF EXISTS motif');
    }
}
