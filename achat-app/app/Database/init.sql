-- ============================================================
-- Base de données Achat · Vente · Stock
-- CodeIgniter 4 + PostgreSQL
-- Schéma uniquement : les données initiales sont dans seed.sql
-- ============================================================

-- ============================================================
-- 1. RÉFÉRENTIELS
-- ============================================================

CREATE TABLE directions (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(150) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE roles (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(50) NOT NULL UNIQUE,
    libelle         VARCHAR(100) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE permissions (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(100) NOT NULL UNIQUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

CREATE TABLE utilisateur_roles (
    utilisateur_id  INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
    role_id         INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    PRIMARY KEY (utilisateur_id, role_id)
);

CREATE TABLE role_permissions (
    role_id         INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    permission_id   INTEGER NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    PRIMARY KEY (role_id, permission_id)
);

CREATE TABLE centres_cout (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(30) NOT NULL UNIQUE,
    nom             VARCHAR(150) NOT NULL,
    direction_id    INTEGER REFERENCES directions(id),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

CREATE TABLE unites (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(20) NOT NULL UNIQUE,
    libelle         VARCHAR(80) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE taux_tva (
    id              SERIAL PRIMARY KEY,
    taux            NUMERIC(5,2) NOT NULL,
    date_debut      DATE NOT NULL,
    date_fin        DATE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE articles (
    id              SERIAL PRIMARY KEY,
    code            VARCHAR(50) NOT NULL UNIQUE,
    libelle         VARCHAR(255) NOT NULL,
    unite_stock_id  INTEGER NOT NULL REFERENCES unites(id),
    taux_tva_id     INTEGER REFERENCES taux_tva(id),
    type            VARCHAR(20) NOT NULL CHECK (type IN ('MP', 'HORS_MP')),
    stock_minimum   NUMERIC(18,3) DEFAULT 0,
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

CREATE TABLE conditions_paiement (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(100) NOT NULL,
    delai_jours     INTEGER NOT NULL DEFAULT 0,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE fournisseurs (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(200) NOT NULL,
    condition_paiement_id INTEGER REFERENCES conditions_paiement(id),
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE clients (
    id              SERIAL PRIMARY KEY,
    nom             VARCHAR(200) NOT NULL,
    condition_paiement_id INTEGER REFERENCES conditions_paiement(id),
    plafond_credit  NUMERIC(18,2) DEFAULT 0,
    actif           BOOLEAN NOT NULL DEFAULT TRUE,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE modes_paiement (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(80) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE comptes_financiers (
    id              SERIAL PRIMARY KEY,
    libelle         VARCHAR(100) NOT NULL,
    type            VARCHAR(20) NOT NULL CHECK (type IN ('BANQUE', 'CAISSE')),
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

-- ============================================================
-- 2. ACHATS
-- ============================================================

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

CREATE TABLE affectations_paiement_fournisseur (
    id              SERIAL PRIMARY KEY,
    paiement_id     INTEGER NOT NULL REFERENCES paiements_fournisseur(id) ON DELETE CASCADE,
    facture_id      INTEGER NOT NULL REFERENCES factures_fournisseur(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE retours_fournisseur (
    id              SERIAL PRIMARY KEY,
    reception_id    INTEGER NOT NULL REFERENCES receptions(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE lignes_retour_fournisseur (
    id                  SERIAL PRIMARY KEY,
    retour_id           INTEGER NOT NULL REFERENCES retours_fournisseur(id) ON DELETE CASCADE,
    ligne_reception_id  INTEGER NOT NULL REFERENCES lignes_reception(id),
    quantite            NUMERIC(18,3) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);

CREATE TABLE avoirs_fournisseur (
    id              SERIAL PRIMARY KEY,
    fournisseur_id  INTEGER NOT NULL REFERENCES fournisseurs(id),
    facture_id      INTEGER REFERENCES factures_fournisseur(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

-- ============================================================
-- 3. STOCK
-- ============================================================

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
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (type_document_origine, document_origine_id, ligne_origine_id, type_mouvement)
);

CREATE TABLE soldes_stock (
    article_id          INTEGER NOT NULL REFERENCES articles(id),
    entrepot_id         INTEGER NOT NULL REFERENCES entrepots(id),
    quantite_physique   NUMERIC(18,3) NOT NULL DEFAULT 0 CHECK (quantite_physique >= 0),
    quantite_reservee   NUMERIC(18,3) NOT NULL DEFAULT 0,
    quantite_quarantaine NUMERIC(18,3) NOT NULL DEFAULT 0,
    cout_moyen          NUMERIC(18,4) DEFAULT 0,            -- CMUP
    version             INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (article_id, entrepot_id)
);

CREATE TABLE transferts_stock (
    id                      SERIAL PRIMARY KEY,
    entrepot_source_id      INTEGER NOT NULL REFERENCES entrepots(id),
    entrepot_destination_id INTEGER NOT NULL REFERENCES entrepots(id),
    statut                  VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le                 TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le              TIMESTAMP,
    cree_par                INTEGER
);

CREATE TABLE lignes_transfert_stock (
    id              SERIAL PRIMARY KEY,
    transfert_id    INTEGER NOT NULL REFERENCES transferts_stock(id) ON DELETE CASCADE,
    article_id      INTEGER NOT NULL REFERENCES articles(id),
    quantite        NUMERIC(18,3) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

-- ============================================================
-- 4. INVENTAIRE
-- ============================================================

CREATE TABLE sessions_inventaire (
    id              SERIAL PRIMARY KEY,
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'OUVERT',
    ouverte_le      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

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

-- ============================================================
-- 5. VENTES
-- ============================================================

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

CREATE TABLE livraisons (
    id              SERIAL PRIMARY KEY,
    commande_id     INTEGER NOT NULL REFERENCES commandes_client(id),
    entrepot_id     INTEGER NOT NULL REFERENCES entrepots(id),
    statut          VARCHAR(30) NOT NULL DEFAULT 'BROUILLON',
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

CREATE TABLE lignes_livraison (
    id                  SERIAL PRIMARY KEY,
    livraison_id        INTEGER NOT NULL REFERENCES livraisons(id) ON DELETE CASCADE,
    ligne_commande_id   INTEGER NOT NULL REFERENCES lignes_commande_client(id),
    quantite            NUMERIC(18,3) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);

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

CREATE TABLE affectations_encaissement (
    id                  SERIAL PRIMARY KEY,
    encaissement_id     INTEGER NOT NULL REFERENCES encaissements(id) ON DELETE CASCADE,
    facture_id          INTEGER NOT NULL REFERENCES factures_client(id),
    montant             NUMERIC(18,2) NOT NULL,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le          TIMESTAMP,
    cree_par            INTEGER
);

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

CREATE TABLE avoirs_client (
    id              SERIAL PRIMARY KEY,
    facture_id      INTEGER REFERENCES factures_client(id),
    montant         NUMERIC(18,2) NOT NULL,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP,
    cree_par        INTEGER
);

-- ============================================================
-- 6. TRANSVERSE (audit, circuits, paramètres)
-- ============================================================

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

CREATE TABLE sequences_numerotation (
    id              SERIAL PRIMARY KEY,
    type_document   VARCHAR(40) NOT NULL,
    annee           INTEGER NOT NULL,
    dernier_numero  INTEGER NOT NULL DEFAULT 0,
    UNIQUE (type_document, annee)
);

CREATE TABLE parametres (
    cle             VARCHAR(80) PRIMARY KEY,
    valeur          TEXT,
    cree_le         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le      TIMESTAMP
);

CREATE TABLE notifications (
    id                  SERIAL PRIMARY KEY,
    destinataire_id     INTEGER NOT NULL REFERENCES utilisateurs(id),
    type_document       VARCHAR(40),
    document_id         INTEGER,
    message             TEXT NOT NULL,
    lue                 BOOLEAN NOT NULL DEFAULT FALSE,
    cree_le             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Index utiles (simples)
-- ============================================================

CREATE INDEX idx_mouvements_stock_article ON mouvements_stock(article_id);
CREATE INDEX idx_mouvements_stock_entrepot ON mouvements_stock(entrepot_id);
CREATE INDEX idx_mouvements_stock_origine ON mouvements_stock(type_document_origine, document_origine_id);
CREATE INDEX idx_soldes_stock_article ON soldes_stock(article_id);
CREATE INDEX idx_demandes_achat_statut ON demandes_achat(statut);
CREATE INDEX idx_bons_commande_statut ON bons_commande(statut);
CREATE INDEX idx_factures_fournisseur_statut ON factures_fournisseur(statut);
CREATE INDEX idx_commandes_client_statut ON commandes_client(statut);
CREATE INDEX idx_factures_client_statut ON factures_client(statut);
CREATE INDEX idx_historique_statuts_doc ON historique_statuts(type_document, document_id);
CREATE INDEX idx_journal_audit_entite ON journal_audit(entite, entite_id);
