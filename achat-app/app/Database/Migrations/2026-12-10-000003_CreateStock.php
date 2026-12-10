<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Stock : tables issues de init.sql (section 3).
 */
class CreateStock extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE mouvements_stock (
    id                      SERIAL PRIMARY KEY,
    article_id              INTEGER NOT NULL REFERENCES articles(id),
    entrepot_id             INTEGER NOT NULL REFERENCES entrepots(id),
    type_mouvement          VARCHAR(40) NOT NULL,
    quantite                NUMERIC(18,3) NOT NULL,          -- signée
    cout_unitaire           NUMERIC(18,4),
    type_document_origine   VARCHAR(40),
    document_origine_id     INTEGER,
    ligne_origine_id        INTEGER,
    utilisateur_id          INTEGER REFERENCES utilisateurs(id),
    CHECK (quantite <> 0),
    CHECK (cout_unitaire IS NULL OR cout_unitaire >= 0),
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (type_document_origine, document_origine_id, ligne_origine_id, type_mouvement)
);
SQL,
        <<<'SQL'
CREATE TABLE soldes_stock (
    article_id          INTEGER NOT NULL REFERENCES articles(id),
    entrepot_id         INTEGER NOT NULL REFERENCES entrepots(id),
    quantite_physique   NUMERIC(18,3) NOT NULL DEFAULT 0 CHECK (quantite_physique >= 0),
    quantite_reservee   NUMERIC(18,3) NOT NULL DEFAULT 0 CHECK (quantite_reservee >= 0),
    quantite_quarantaine NUMERIC(18,3) NOT NULL DEFAULT 0 CHECK (quantite_quarantaine >= 0),
    cout_moyen          NUMERIC(18,4) NOT NULL DEFAULT 0 CHECK (cout_moyen >= 0),            -- CMUP
    version             INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (article_id, entrepot_id)
);
SQL,
        <<<'SQL'
CREATE TABLE transferts_stock (
    id                      SERIAL PRIMARY KEY,
    entrepot_source_id      INTEGER NOT NULL REFERENCES entrepots(id),
    entrepot_destination_id INTEGER NOT NULL REFERENCES entrepots(id),
    statut                  VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_transfert_stock (
    id              SERIAL PRIMARY KEY,
    transfert_id    INTEGER NOT NULL REFERENCES transferts_stock(id) ON DELETE CASCADE,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    quantite        NUMERIC(18,3) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE rebuts_stock (
    id              SERIAL PRIMARY KEY,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    quantite        NUMERIC(18,3) NOT NULL,
    motif           TEXT,
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE ajustements_stock (
    id              SERIAL PRIMARY KEY,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    quantite_ecart  NUMERIC(18,3) NOT NULL,
    motif           TEXT,
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE INDEX idx_mouvements_stock_article ON mouvements_stock(article_id);
SQL,
        <<<'SQL'
CREATE INDEX idx_mouvements_stock_entrepot ON mouvements_stock(entrepot_id);
SQL,
        <<<'SQL'
CREATE INDEX idx_mouvements_stock_origine ON mouvements_stock(type_document_origine, document_origine_id);
SQL,
        <<<'SQL'
CREATE INDEX idx_soldes_stock_article ON soldes_stock(article_id);
SQL,
        <<<'SQL'
CREATE OR REPLACE FUNCTION interdire_modification_mouvements_stock() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'Les mouvements de stock sont immuables : utiliser une contre-passation';
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER mouvements_stock_immuables
BEFORE UPDATE OR DELETE ON mouvements_stock
FOR EACH ROW EXECUTE FUNCTION interdire_modification_mouvements_stock();
SQL,
    ];

    public function up(): void
    {
        foreach ($this->queries as $query) {
            $this->db->query($query);
        }
    }

    public function down(): void
    {
        // Ordre inverse pour respecter les dépendances.
        $tables = [
            'ajustements_stock',
            'rebuts_stock',
            'lignes_transfert_stock',
            'transferts_stock',
            'soldes_stock',
            'mouvements_stock',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
        $this->db->query('DROP FUNCTION IF EXISTS interdire_modification_mouvements_stock() CASCADE');
    }
}
