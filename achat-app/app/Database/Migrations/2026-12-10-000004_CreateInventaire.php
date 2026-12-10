<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Inventaire : tables issues de init.sql (section 4).
 */
class CreateInventaire extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE sessions_inventaire (
    id              SERIAL PRIMARY KEY,
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'OUVERT',
    ouverte_le      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE comptages_inventaire (
    id                  SERIAL PRIMARY KEY,
    session_id          INTEGER NOT NULL REFERENCES sessions_inventaire(id) ON DELETE CASCADE,
    article_id          INTEGER NOT NULL REFERENCES articles(id),
    quantite_theorique  NUMERIC(18,3),
    quantite_comptee    NUMERIC(18,3),
    compteur_id         INTEGER REFERENCES utilisateurs(id),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE ecarts_inventaire (
    id              SERIAL PRIMARY KEY,
    session_id      INTEGER NOT NULL REFERENCES sessions_inventaire(id),
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    ecart_quantite  NUMERIC(18,3),
    ecart_valeur    NUMERIC(18,2),
    statut          VARCHAR(30) NOT NULL DEFAULT 'A_TRAITER',
    mouvement_id    INTEGER REFERENCES mouvements_stock(id),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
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
            'ecarts_inventaire',
            'comptages_inventaire',
            'sessions_inventaire',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
    }
}
