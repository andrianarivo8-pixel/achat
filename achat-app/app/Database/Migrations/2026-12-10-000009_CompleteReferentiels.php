<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Compléments M4 applicables également aux bases ayant déjà exécuté M4. */
class CompleteReferentiels extends Migration
{
    public function up(): void
    {
        foreach ([
            'ALTER TABLE centres_cout ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE',
            'ALTER TABLE unites ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE',
            'ALTER TABLE taux_tva ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE',
            'ALTER TABLE fournisseurs ADD COLUMN IF NOT EXISTS code VARCHAR(50)',
            'ALTER TABLE fournisseurs ADD COLUMN IF NOT EXISTS courriel VARCHAR(180)',
            'ALTER TABLE fournisseurs ADD COLUMN IF NOT EXISTS telephone VARCHAR(40)',
            'ALTER TABLE fournisseurs ADD COLUMN IF NOT EXISTS adresse TEXT',
            'ALTER TABLE clients ADD COLUMN IF NOT EXISTS code VARCHAR(50)',
            'ALTER TABLE clients ADD COLUMN IF NOT EXISTS courriel VARCHAR(180)',
            'ALTER TABLE clients ADD COLUMN IF NOT EXISTS telephone VARCHAR(40)',
            'ALTER TABLE clients ADD COLUMN IF NOT EXISTS adresse TEXT',
        ] as $query) $this->db->query($query);

        foreach ([
            'fournisseurs_code_unique' => 'CREATE UNIQUE INDEX fournisseurs_code_unique ON fournisseurs (LOWER(code)) WHERE code IS NOT NULL',
            'clients_code_unique' => 'CREATE UNIQUE INDEX clients_code_unique ON clients (LOWER(code)) WHERE code IS NOT NULL',
            'articles_code_unique' => 'CREATE UNIQUE INDEX articles_code_unique ON articles (LOWER(code))',
        ] as $nom => $query) $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS '.$nom.' ON '.str_replace(['fournisseurs_code_unique','clients_code_unique','articles_code_unique'], ['fournisseurs','clients','articles'], $nom).' (LOWER(code))'.(str_starts_with($nom, 'articles') ? '' : ' WHERE code IS NOT NULL'));

        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'taux_tva_valide') THEN ALTER TABLE taux_tva ADD CONSTRAINT taux_tva_valide CHECK (taux >= 0 AND taux <= 100 AND (date_fin IS NULL OR date_fin >= date_debut)); END IF; END $$");
        $this->db->query("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'articles_stock_minimum_positif') THEN ALTER TABLE articles ADD CONSTRAINT articles_stock_minimum_positif CHECK (stock_minimum >= 0); END IF; END $$");
    }

    public function down(): void
    {
        $this->db->query("ALTER TABLE taux_tva DROP CONSTRAINT IF EXISTS taux_tva_valide");
        $this->db->query("ALTER TABLE articles DROP CONSTRAINT IF EXISTS articles_stock_minimum_positif");
        foreach (['fournisseurs_code_unique','clients_code_unique','articles_code_unique'] as $index) $this->db->query('DROP INDEX IF EXISTS '.$index);
        foreach (['fournisseurs' => ['code','courriel','telephone','adresse'], 'clients' => ['code','courriel','telephone','adresse'], 'centres_cout' => ['actif'], 'unites' => ['actif'], 'taux_tva' => ['actif']] as $table => $columns) foreach ($columns as $column) $this->db->query('ALTER TABLE '.$table.' DROP COLUMN IF EXISTS '.$column);
    }
}
