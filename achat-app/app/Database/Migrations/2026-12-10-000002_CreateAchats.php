<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration Achats : tables issues de init.sql (section 2).
 */
class CreateAchats extends Migration
{
    /**
     * Requêtes exécutées dans l'ordre : tables puis index.
     *
     * @var list<string>
     */
    private array $queries = [
        <<<'SQL'
CREATE TABLE demandes_achat (
    id                      SERIAL PRIMARY KEY,
    numero                  VARCHAR(40) NOT NULL UNIQUE,
    demandeur_id            INTEGER REFERENCES utilisateurs(id),
    centre_cout_id          INTEGER REFERENCES centres_cout(id),
    direction_receptrice_id INTEGER REFERENCES directions(id),
    entrepot_id             INTEGER REFERENCES entrepots(id),
    date_souhaitee          DATE,
    justification           TEXT,
    statut                  VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_demande_achat (
    id                  SERIAL PRIMARY KEY,
    demande_achat_id    INTEGER NOT NULL REFERENCES demandes_achat(id) ON DELETE CASCADE,
    article_id          INTEGER NOT NULL REFERENCES articles(id),
    quantite            NUMERIC(18,3) NOT NULL,
    unite_id            INTEGER NOT NULL REFERENCES unites(id),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE dispatchs_internes (
    id                  SERIAL PRIMARY KEY,
    ligne_da_id         INTEGER NOT NULL REFERENCES lignes_demande_achat(id),
    entrepot_id         INTEGER NOT NULL REFERENCES entrepots(id),
    beneficiaire_id     INTEGER REFERENCES utilisateurs(id),
    quantite            NUMERIC(18,3) NOT NULL,
    magasinier_id       INTEGER REFERENCES utilisateurs(id),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE engagements_budgetaires (
    id                  SERIAL PRIMARY KEY,
    demande_achat_id    INTEGER NOT NULL REFERENCES demandes_achat(id),
    budget_id           INTEGER NOT NULL REFERENCES budgets(id),
    montant             NUMERIC(18,2) NOT NULL,
    statut              VARCHAR(20) NOT NULL CHECK (statut IN ('RESERVE', 'CONSOMME', 'LIBERE')),
    confirme_par        INTEGER REFERENCES utilisateurs(id),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE offres_fournisseur (
    id                      SERIAL PRIMARY KEY,
    demande_achat_id        INTEGER NOT NULL REFERENCES demandes_achat(id),
    fournisseur_id          INTEGER NOT NULL REFERENCES fournisseurs(id),
    delai_livraison_jours   INTEGER,
    condition_paiement_id   INTEGER REFERENCES conditions_paiement(id),
    proforma                VARCHAR(255),
    proposee_par_systeme    BOOLEAN DEFAULT FALSE,
    statut                  VARCHAR(30) NOT NULL DEFAULT 'SAISIE',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_offre (
    id              SERIAL PRIMARY KEY,
    offre_id        INTEGER NOT NULL REFERENCES offres_fournisseur(id) ON DELETE CASCADE,
    ligne_da_id     INTEGER NOT NULL REFERENCES lignes_demande_achat(id),
    quantite        NUMERIC(18,3) NOT NULL,
    prix_unitaire   NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE decisions_choix_offre (
    id                  SERIAL PRIMARY KEY,
    demande_achat_id    INTEGER NOT NULL REFERENCES demandes_achat(id),
    offre_proposee_id   INTEGER REFERENCES offres_fournisseur(id),
    offre_retenue_id    INTEGER REFERENCES offres_fournisseur(id),
    motif_ecart         TEXT,
    priorite_finance    VARCHAR(20) CHECK (priorite_finance IN ('DISPONIBILITE', 'PAIEMENT')),
    arbitrage_dg_requis BOOLEAN DEFAULT FALSE,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE bons_commande (
    id                      SERIAL PRIMARY KEY,
    numero                  VARCHAR(40) NOT NULL UNIQUE,
    fournisseur_id          INTEGER NOT NULL REFERENCES fournisseurs(id),
    demande_achat_id        INTEGER REFERENCES demandes_achat(id),
    offre_id                INTEGER REFERENCES offres_fournisseur(id),
    direction_receptrice_id INTEGER REFERENCES directions(id),
    entrepot_id             INTEGER REFERENCES entrepots(id),
    statut                  VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_bon_commande (
    id                      SERIAL PRIMARY KEY,
    bon_commande_id         INTEGER NOT NULL REFERENCES bons_commande(id) ON DELETE CASCADE,
    article_id              INTEGER NOT NULL REFERENCES articles(id),
    quantite_commandee      NUMERIC(18,3) NOT NULL,
    prix_unitaire           NUMERIC(18,2) NOT NULL,
    taux_tva                NUMERIC(5,2) NOT NULL,
    quantite_acceptee_cumulee NUMERIC(18,3) DEFAULT 0,
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE receptions (
    id                      SERIAL PRIMARY KEY,
    bon_commande_id         INTEGER NOT NULL REFERENCES bons_commande(id),
    numero_bl_fournisseur   VARCHAR(80),
    recu_par                INTEGER REFERENCES utilisateurs(id),
    statut                  VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_reception (
    id                  SERIAL PRIMARY KEY,
    reception_id        INTEGER NOT NULL REFERENCES receptions(id) ON DELETE CASCADE,
    ligne_bc_id         INTEGER NOT NULL REFERENCES lignes_bon_commande(id),
    quantite_recue      NUMERIC(18,3) NOT NULL,
    quantite_acceptee   NUMERIC(18,3) NOT NULL DEFAULT 0,
    quantite_refusee    NUMERIC(18,3) NOT NULL DEFAULT 0,
    motif_refus         TEXT,
    CHECK (quantite_acceptee + quantite_refusee = quantite_recue),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE factures_fournisseur (
    id                  SERIAL PRIMARY KEY,
    fournisseur_id      INTEGER NOT NULL REFERENCES fournisseurs(id),
    numero_facture      VARCHAR(80) NOT NULL,
    bon_commande_id     INTEGER REFERENCES bons_commande(id),
    total_ht            NUMERIC(18,2) NOT NULL DEFAULT 0,
    total_tva           NUMERIC(18,2) NOT NULL DEFAULT 0,
    total_ttc           NUMERIC(18,2) NOT NULL DEFAULT 0,
    statut              VARCHAR(30) NOT NULL DEFAULT 'SAISIE',
    UNIQUE (fournisseur_id, numero_facture),
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_facture_fournisseur (
    id              SERIAL PRIMARY KEY,
    facture_id      INTEGER NOT NULL REFERENCES factures_fournisseur(id) ON DELETE CASCADE,
    ligne_bc_id     INTEGER REFERENCES lignes_bon_commande(id),
    quantite        NUMERIC(18,3) NOT NULL,
    prix_unitaire   NUMERIC(18,2) NOT NULL,
    taux_tva        NUMERIC(5,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE rapprochements_3_pieces (
    id                          SERIAL PRIMARY KEY,
    ligne_facture_id            INTEGER NOT NULL REFERENCES lignes_facture_fournisseur(id),
    quantite_acceptee           NUMERIC(18,3),
    quantite_facturee_cumulee   NUMERIC(18,3),
    ecart_prix                  NUMERIC(18,2),
    resultat                    VARCHAR(20) CHECK (resultat IN ('CONFORME', 'BLOQUEE')),
    cree_le                     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le                  TIMESTAMP,
    cree_par                    INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE paiements_fournisseur (
    id                      SERIAL PRIMARY KEY,
    fournisseur_id          INTEGER NOT NULL REFERENCES fournisseurs(id),
    montant                 NUMERIC(18,2) NOT NULL,
    montant_non_affecte     NUMERIC(18,2) NOT NULL DEFAULT 0,
    mode_paiement_id        INTEGER REFERENCES modes_paiement(id),
    compte_financier_id     INTEGER REFERENCES comptes_financiers(id),
    paye_le                 DATE,
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE affectations_paiement_fournisseur (
    id              SERIAL PRIMARY KEY,
    paiement_id     INTEGER NOT NULL REFERENCES paiements_fournisseur(id) ON DELETE CASCADE,
    facture_id      INTEGER NOT NULL REFERENCES factures_fournisseur(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE retours_fournisseur (
    id              SERIAL PRIMARY KEY,
    reception_id    INTEGER NOT NULL REFERENCES receptions(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE lignes_retour_fournisseur (
    id                  SERIAL PRIMARY KEY,
    retour_id           INTEGER NOT NULL REFERENCES retours_fournisseur(id) ON DELETE CASCADE,
    ligne_reception_id  INTEGER NOT NULL REFERENCES lignes_reception(id),
    quantite            NUMERIC(18,3) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);
SQL,
        <<<'SQL'
CREATE TABLE avoirs_fournisseur (
    id              SERIAL PRIMARY KEY,
    fournisseur_id  INTEGER NOT NULL REFERENCES fournisseurs(id),
    facture_id      INTEGER REFERENCES factures_fournisseur(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);
SQL,
        <<<'SQL'
CREATE INDEX idx_demandes_achat_statut ON demandes_achat(statut);
SQL,
        <<<'SQL'
CREATE INDEX idx_bons_commande_statut ON bons_commande(statut);
SQL,
        <<<'SQL'
CREATE INDEX idx_factures_fournisseur_statut ON factures_fournisseur(statut);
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
            'avoirs_fournisseur',
            'lignes_retour_fournisseur',
            'retours_fournisseur',
            'affectations_paiement_fournisseur',
            'paiements_fournisseur',
            'rapprochements_3_pieces',
            'lignes_facture_fournisseur',
            'factures_fournisseur',
            'lignes_reception',
            'receptions',
            'lignes_bon_commande',
            'bons_commande',
            'decisions_choix_offre',
            'lignes_offre',
            'offres_fournisseur',
            'engagements_budgetaires',
            'dispatchs_internes',
            'lignes_demande_achat',
            'demandes_achat',
        ];

        foreach ($tables as $table) {
            $this->db->query(sprintf('DROP TABLE IF EXISTS "%s" CASCADE', $table));
        }
    }
}
