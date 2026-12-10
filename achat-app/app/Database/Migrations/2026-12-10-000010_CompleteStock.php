<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Compléments M5 applicables aux bases ayant déjà exécuté la migration stock. */
class CompleteStock extends Migration
{
    public function up(): void
    {
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'mouvements_stock_quantite_non_nulle') THEN ALTER TABLE mouvements_stock ADD CONSTRAINT mouvements_stock_quantite_non_nulle CHECK (quantite <> 0); END IF; END $$");
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'mouvements_stock_cout_positif') THEN ALTER TABLE mouvements_stock ADD CONSTRAINT mouvements_stock_cout_positif CHECK (cout_unitaire IS NULL OR cout_unitaire >= 0); END IF; END $$");
        foreach ([
            ['soldes_stock', 'soldes_stock_reserve_positif', 'quantite_reservee >= 0'],
            ['soldes_stock', 'soldes_stock_quarantaine_positive', 'quantite_quarantaine >= 0'],
            ['soldes_stock', 'soldes_stock_cout_positif', 'cout_moyen >= 0'],
        ] as [$table, $nom, $condition]) {
            $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$nom}') THEN ALTER TABLE {$table} ADD CONSTRAINT {$nom} CHECK ({$condition}); END IF; END $$");
        }
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION interdire_modification_mouvements_stock() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'Les mouvements de stock sont immuables : utiliser une contre-passation';
END;
$$ LANGUAGE plpgsql;
SQL);
        $this->db->query('DROP TRIGGER IF EXISTS mouvements_stock_immuables ON mouvements_stock');
        $this->db->query('CREATE TRIGGER mouvements_stock_immuables BEFORE UPDATE OR DELETE ON mouvements_stock FOR EACH ROW EXECUTE FUNCTION interdire_modification_mouvements_stock()');
    }

    public function down(): void
    {
        $this->db->query('DROP TRIGGER IF EXISTS mouvements_stock_immuables ON mouvements_stock');
        $this->db->query('DROP FUNCTION IF EXISTS interdire_modification_mouvements_stock()');
        foreach (['mouvements_stock_quantite_non_nulle','mouvements_stock_cout_positif'] as $constraint) $this->db->query('ALTER TABLE mouvements_stock DROP CONSTRAINT IF EXISTS '.$constraint);
        foreach (['soldes_stock_reserve_positif','soldes_stock_quarantaine_positive','soldes_stock_cout_positif'] as $constraint) $this->db->query('ALTER TABLE soldes_stock DROP CONSTRAINT IF EXISTS '.$constraint);
    }
}
