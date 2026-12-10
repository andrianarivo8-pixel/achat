<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Ventes : tables issues de init.sql (section 5).
 */
class CreateVentes extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE devis (
    id              SERIAL PRIMARY KEY,
    numero          VARCHAR(40) NOT NULL UNIQUE,
    client_id       INTEGER NOT NULL REFERENCES clients(id),
    valide_jusqu_au DATE,
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_devis (
    id              SERIAL PRIMARY KEY,
    devis_id        INTEGER NOT NULL REFERENCES devis(id) ON DELETE CASCADE,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    quantite        NUMERIC(18,3) NOT NULL,
    prix_unitaire   NUMERIC(18,2) NOT NULL,
    remise          NUMERIC(5,2) DEFAULT 0,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE commandes_client (
    id              SERIAL PRIMARY KEY,
    numero          VARCHAR(40) NOT NULL UNIQUE,
    devis_id        INTEGER REFERENCES devis(id),
    client_id       INTEGER NOT NULL REFERENCES clients(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'CONFIRMEE',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_commande_client (
    id              SERIAL PRIMARY KEY,
    commande_id     INTEGER NOT NULL REFERENCES commandes_client(id) ON DELETE CASCADE,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    quantite        NUMERIC(18,3) NOT NULL,
    prix_unitaire   NUMERIC(18,2) NOT NULL,
    taux_tva        NUMERIC(5,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE reservations_stock (
    id                  SERIAL PRIMARY KEY,
    ligne_commande_id   INTEGER NOT NULL REFERENCES lignes_commande_client(id),
    entrepot_id         INTEGER NOT NULL REFERENCES entrepots(id),
    quantite            NUMERIC(18,3) NOT NULL,
    expire_le           TIMESTAMP,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE livraisons (
    id              SERIAL PRIMARY KEY,
    commande_id     INTEGER NOT NULL REFERENCES commandes_client(id),
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_livraison (
    id                  SERIAL PRIMARY KEY,
    livraison_id        INTEGER NOT NULL REFERENCES livraisons(id) ON DELETE CASCADE,
    ligne_commande_id   INTEGER NOT NULL REFERENCES lignes_commande_client(id),
    quantite            NUMERIC(18,3) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE factures_client (
    id              SERIAL PRIMARY KEY,
    numero          VARCHAR(40) NOT NULL UNIQUE,
    client_id       INTEGER NOT NULL REFERENCES clients(id),
    commande_id     INTEGER REFERENCES commandes_client(id),
    total_ht        NUMERIC(18,2) NOT NULL DEFAULT 0,
    total_tva       NUMERIC(18,2) NOT NULL DEFAULT 0,
    total_ttc       NUMERIC(18,2) NOT NULL DEFAULT 0,
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_facture_client (
    id                  SERIAL PRIMARY KEY,
    facture_id          INTEGER NOT NULL REFERENCES factures_client(id) ON DELETE CASCADE,
    ligne_livraison_id  INTEGER REFERENCES lignes_livraison(id),
    quantite            NUMERIC(18,3) NOT NULL,
    prix_unitaire       NUMERIC(18,2) NOT NULL,
    taux_tva            NUMERIC(5,2) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE encaissements (
    id                      SERIAL PRIMARY KEY,
    client_id               INTEGER NOT NULL REFERENCES clients(id),
    montant                 NUMERIC(18,2) NOT NULL,
    montant_non_affecte     NUMERIC(18,2) NOT NULL DEFAULT 0,
    mode_paiement_id        INTEGER REFERENCES modes_paiement(id),
    compte_financier_id     INTEGER REFERENCES comptes_financiers(id),
    encaisse_le             DATE,
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE affectations_encaissement (
    id                  SERIAL PRIMARY KEY,
    encaissement_id     INTEGER NOT NULL REFERENCES encaissements(id) ON DELETE CASCADE,
    facture_id          INTEGER NOT NULL REFERENCES factures_client(id),
    montant             NUMERIC(18,2) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE retours_client (
    id              SERIAL PRIMARY KEY,
    facture_id      INTEGER REFERENCES factures_client(id),
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    quantite        NUMERIC(18,3) NOT NULL,
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE avoirs_client (
    id              SERIAL PRIMARY KEY,
    facture_id      INTEGER REFERENCES factures_client(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE INDEX idx_commandes_client_statut ON commandes_client(statut);
SQL,
        <<<'SQL'
CREATE INDEX idx_factures_client_statut ON factures_client(statut);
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
            'avoirs_client',
            'retours_client',
            'affectations_encaissement',
            'encaissements',
            'lignes_facture_client',
            'factures_client',
            'lignes_livraison',
            'livraisons',
            'reservations_stock',
            'lignes_commande_client',
            'commandes_client',
            'lignes_devis',
            'devis',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
    }
}
