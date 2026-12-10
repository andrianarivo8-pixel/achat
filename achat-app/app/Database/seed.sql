-- ============================================================
-- Données initiales Achat · Vente · Stock
-- CodeIgniter 4 + PostgreSQL
-- À exécuter après init.sql
-- ============================================================

-- Valeurs de référence approuvées pour la V1. Les bornes de tolérance
-- prix/délai restent des plages configurables et exigent une valeur active.
INSERT INTO parametres (cle, valeur) VALUES
    ('devise_unique', 'MGA'),
    ('seuil_approbation_achat_1_ht_ar', '500000'),
    ('seuil_approbation_achat_2_ht_ar', '2000000'),
    ('tolerance_quantite_facture_pct_min', '0'),
    ('tolerance_quantite_facture_pct_max', '2'),
    ('tolerance_prix_facture_pct_min', '-5'),
    ('tolerance_prix_facture_pct_max', '5'),
    ('tolerance_delai_jours_min', '7'),
    ('tolerance_delai_jours_max', '15'),
    ('tolerance_surlivraison_pct', '0'),
    ('quarantaine_active', 'true'),
    ('valorisation_stock', 'CMUP'),
    ('fifo_actif', 'false'),
    ('lots_peremption_actifs', 'false'),
    ('multi_societes_actif', 'false'),
    ('multi_entrepots_actif', 'true'),
    ('tva_taux_defaut_pct', '20'),
    ('tva_taux_autorises_pct', '0,5,10,20')
ON CONFLICT (cle) DO NOTHING;
