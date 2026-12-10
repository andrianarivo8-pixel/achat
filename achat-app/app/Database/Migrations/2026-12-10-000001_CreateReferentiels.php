<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Référentiels : tables issues de init.sql (section 1).
 */
class CreateReferentiels extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE directions (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(150) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE roles (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(50) NOT NULL UNIQUE,
    libelle         VARCHAR(100) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE permissions (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(100) NOT NULL UNIQUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE utilisateurs (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(150) NOT NULL,
    courriel        VARCHAR(180) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    direction_id    INTEGER REFERENCES directions(id),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE utilisateur_roles (
    utilisateur_id  INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
    role_id         INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    PRIMARY KEY (utilisateur_id, role_id)
);
SQL,
        <<<'SQL'
CREATE TABLE role_permissions (
    role_id         INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    permission_id   INTEGER NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    PRIMARY KEY (role_id, permission_id)
);
SQL,
        <<<'SQL'
CREATE TABLE centres_cout (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(30) NOT NULL UNIQUE,
    nom             VARCHAR(150) NOT NULL,
    direction_id    INTEGER REFERENCES directions(id),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE entrepots (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(30) NOT NULL UNIQUE,
    nom             VARCHAR(150) NOT NULL,
    direction_id    INTEGER REFERENCES directions(id),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE unites (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(20) NOT NULL UNIQUE,
    libelle         VARCHAR(80) NOT NULL,
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE taux_tva (
    id              SERIAL PRIMARY KEY,
    taux            NUMERIC(5,2) NOT NULL,
    date_debut      DATE NOT NULL,
    date_fin        DATE,
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE articles (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(50) NOT NULL UNIQUE,
    libelle         VARCHAR(255) NOT NULL,
    unite_stock_id  INTEGER NOT NULL REFERENCES unites(id),
    taux_tva_id     INTEGER REFERENCES taux_tva(id),
    type            VARCHAR(20) NOT NULL CHECK (type IN ('MP', 'HORS_MP')),
    stock_minimum   NUMERIC(18,3) NOT NULL DEFAULT 0 CHECK (stock_minimum >= 0),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE conversions_unite (
    id              SERIAL PRIMARY KEY,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    unite_achat_id  INTEGER NOT NULL REFERENCES unites(id),
    unite_stock_id  INTEGER NOT NULL REFERENCES unites(id),
    facteur         NUMERIC(18,6) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE conditions_paiement (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(100) NOT NULL,
    delai_jours     INTEGER NOT NULL DEFAULT 0,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE fournisseurs (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(200) NOT NULL,
    code            VARCHAR(50),
    courriel        VARCHAR(180),
    telephone       VARCHAR(40),
    adresse         TEXT,
    condition_paiement_id INTEGER REFERENCES conditions_paiement(id),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE clients (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(200) NOT NULL,
    code            VARCHAR(50),
    courriel        VARCHAR(180),
    telephone       VARCHAR(40),
    adresse         TEXT,
    condition_paiement_id INTEGER REFERENCES conditions_paiement(id),
    plafond_credit  NUMERIC(18,2) DEFAULT 0,
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE UNIQUE INDEX fournisseurs_code_unique ON fournisseurs (LOWER(code)) WHERE code IS NOT NULL;
SQL,
        <<<'SQL'
CREATE UNIQUE INDEX clients_code_unique ON clients (LOWER(code)) WHERE code IS NOT NULL;
SQL,
        <<<'SQL'
CREATE UNIQUE INDEX articles_code_unique ON articles (LOWER(code));
SQL,
        <<<'SQL'
ALTER TABLE taux_tva ADD CONSTRAINT taux_tva_valide CHECK (taux >= 0 AND taux <= 100 AND (date_fin IS NULL OR date_fin >= date_debut));
SQL,
        <<<'SQL'
CREATE TABLE modes_paiement (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(80) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE comptes_financiers (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(100) NOT NULL,
    type            VARCHAR(20) NOT NULL CHECK (type IN ('BANQUE', 'CAISSE')),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE budgets (
    id              SERIAL PRIMARY KEY,
    centre_cout_id  INTEGER NOT NULL REFERENCES centres_cout(id),
    periode         VARCHAR(20) NOT NULL,
    montant_alloue  NUMERIC(18,2) NOT NULL DEFAULT 0,
    montant_engage  NUMERIC(18,2) NOT NULL DEFAULT 0,
    montant_consomme NUMERIC(18,2) NOT NULL DEFAULT 0,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE historique_prix_achat (
    id              SERIAL PRIMARY KEY,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    fournisseur_id  INTEGER NOT NULL REFERENCES fournisseurs(id),
    prix_unitaire   NUMERIC(18,2) NOT NULL,
    date_prix       DATE NOT NULL,
    document_source VARCHAR(100),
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
            'historique_prix_achat',
            'budgets',
            'comptes_financiers',
            'modes_paiement',
            'clients',
            'fournisseurs',
            'conditions_paiement',
            'conversions_unite',
            'articles',
            'taux_tva',
            'unites',
            'entrepots',
            'centres_cout',
            'role_permissions',
            'utilisateur_roles',
            'utilisateurs',
            'permissions',
            'roles',
            'directions',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
    }
}
