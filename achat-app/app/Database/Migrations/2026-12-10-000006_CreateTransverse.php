<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Transverse : tables issues de init.sql (section 6).
 */
class CreateTransverse extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE historique_statuts (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    document_id     INTEGER NOT NULL,
    ancien_statut   VARCHAR(30),
    nouveau_statut  VARCHAR(30) NOT NULL,
    utilisateur_id  INTEGER REFERENCES utilisateurs(id),
    motif           TEXT,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE journal_audit (
    id              SERIAL PRIMARY KEY,
    utilisateur_id  INTEGER REFERENCES utilisateurs(id),
    action          VARCHAR(50) NOT NULL,
    entite          VARCHAR(60) NOT NULL,
    entite_id       INTEGER,
    valeur_avant    JSONB,
    valeur_apres    JSONB,
    adresse_ip      VARCHAR(45),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE approbations (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    document_id     INTEGER NOT NULL,
    etape           INTEGER NOT NULL,
    utilisateur_id  INTEGER REFERENCES utilisateurs(id),
    decision        VARCHAR(20),
    motif           TEXT,
    decide_le       TIMESTAMP,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE circuits_approbation (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    ordre           INTEGER NOT NULL,
    role_id         INTEGER NOT NULL REFERENCES roles(id),
    montant_min     NUMERIC(18,2) DEFAULT 0,
    montant_max     NUMERIC(18,2),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE transitions_statut (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    statut_depart   VARCHAR(30) NOT NULL,
    statut_arrivee  VARCHAR(30) NOT NULL,
    role_requis_id  INTEGER REFERENCES roles(id),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE delegations (
    id                  SERIAL PRIMARY KEY,
    de_utilisateur_id   INTEGER NOT NULL REFERENCES utilisateurs(id),
    a_utilisateur_id    INTEGER NOT NULL REFERENCES utilisateurs(id),
    date_debut          DATE NOT NULL,
    date_fin            DATE,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE derogations (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    document_id     INTEGER NOT NULL,
    nature          VARCHAR(80),
    motif           TEXT,
    demandee_par    INTEGER REFERENCES utilisateurs(id),
    approuvee_par   INTEGER REFERENCES utilisateurs(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'DEMANDEE',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE pieces_jointes (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    document_id     INTEGER NOT NULL,
    nom_fichier     VARCHAR(255) NOT NULL,
    chemin          VARCHAR(500) NOT NULL,
    ajoutee_par     INTEGER REFERENCES utilisateurs(id),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE sequences_numerotation (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    annee           INTEGER NOT NULL,
    dernier_numero  INTEGER NOT NULL DEFAULT 0,
    UNIQUE (type_document, annee)
);
SQL,
        <<<'SQL'
CREATE TABLE parametres (
    cle             VARCHAR(80) PRIMARY KEY,
    valeur          TEXT,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE TABLE notifications (
    id                  SERIAL PRIMARY KEY,
    destinataire_id     INTEGER NOT NULL REFERENCES utilisateurs(id),
    type_document       VARCHAR(40),
    document_id         INTEGER,
    message             TEXT NOT NULL,
    lue                 BOOLEAN NOT NULL DEFAULT FALSE,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL,
        <<<'SQL'
CREATE INDEX idx_historique_statuts_doc ON historique_statuts(type_document, document_id);
SQL,
        <<<'SQL'
CREATE INDEX idx_journal_audit_entite ON journal_audit(entite, entite_id);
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
            'notifications',
            'parametres',
            'sequences_numerotation',
            'pieces_jointes',
            'derogations',
            'delegations',
            'transitions_statut',
            'circuits_approbation',
            'approbations',
            'journal_audit',
            'historique_statuts',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
    }
}
