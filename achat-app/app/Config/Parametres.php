<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Paramètres applicatifs modifiables (M3.7).
 *
 * Source de vérité de l'écran d'administration : type de valeur, bornes et
 * libellé de chaque réglage. Les valeurs sont stockées dans `parametres`.
 */
class Parametres extends BaseConfig
{
    /**
     * Groupes affichés dans l'écran de paramétrage.
     *
     * @var array<string, array{libelle: string, description: string, parametres: array<string, array<string, mixed>>}>
     */
    public array $groupes = [
        'approbations' => [
            'libelle'     => 'Seuils d\'approbation',
            'description' => 'Montants HT en ariary déclenchant les circuits d\'approbation.',
            'parametres'  => [
                'seuil_approbation_achat_1_ht_ar' => [
                    'libelle' => 'Seuil d\'approbation niveau 1 (Ar HT)',
                    'type'    => 'entier',
                    'min'     => 0,
                    'defaut'  => '500000',
                ],
                'seuil_approbation_achat_2_ht_ar' => [
                    'libelle' => 'Seuil d\'approbation niveau 2 (Ar HT)',
                    'type'    => 'entier',
                    'min'     => 0,
                    'defaut'  => '2000000',
                ],
            ],
        ],
        'consultation_fournisseurs' => [
            'libelle' => 'Consultation fournisseurs',
            'description' => 'Écarts déclenchant un arbitrage DG.',
            'parametres' => [
                'ecart_offre_prix_pct_dg' => ['libelle' => 'Écart de prix arbitrage DG (%)', 'type' => 'decimal', 'min' => 0, 'max' => 100, 'defaut' => '10'],
                'ecart_offre_delai_jours_dg' => ['libelle' => 'Écart de délai arbitrage DG (jours)', 'type' => 'entier', 'min' => 0, 'max' => 365, 'defaut' => '15'],
            ],
        ],
        'ventes' => [
            'libelle' => 'Ventes',
            'description' => 'Seuil de remise commerciale sans approbation.',
            'parametres' => [
                'remise_max_sans_approbation_pct' => ['libelle' => 'Remise maximale sans approbation (%)', 'type' => 'decimal', 'min' => 0, 'max' => 100, 'defaut' => '5'],
            ],
        ],
        'facturation' => [
            'libelle'     => 'Tolérances de facture',
            'description' => 'Écarts acceptés entre la commande, la réception et la facture fournisseur.',
            'parametres'  => [
                'tolerance_quantite_facture_pct_min' => [
                    'libelle' => 'Tolérance quantité minimum (%)',
                    'type'    => 'decimal',
                    'min'     => -100,
                    'max'     => 100,
                    'defaut'  => '0',
                ],
                'tolerance_quantite_facture_pct_max' => [
                    'libelle' => 'Tolérance quantité maximum (%)',
                    'type'    => 'decimal',
                    'min'     => -100,
                    'max'     => 100,
                    'defaut'  => '2',
                ],
                'tolerance_prix_facture_pct_min' => [
                    'libelle' => 'Tolérance prix minimum (%)',
                    'type'    => 'decimal',
                    'min'     => -100,
                    'max'     => 100,
                    'defaut'  => '-5',
                ],
                'tolerance_prix_facture_pct_max' => [
                    'libelle' => 'Tolérance prix maximum (%)',
                    'type'    => 'decimal',
                    'min'     => -100,
                    'max'     => 100,
                    'defaut'  => '5',
                ],
                'tolerance_delai_jours_min' => [
                    'libelle' => 'Tolérance délai minimum (jours)',
                    'type'    => 'entier',
                    'min'     => 0,
                    'max'     => 365,
                    'defaut'  => '7',
                ],
                'tolerance_delai_jours_max' => [
                    'libelle' => 'Tolérance délai maximum (jours)',
                    'type'    => 'entier',
                    'min'     => 0,
                    'max'     => 365,
                    'defaut'  => '15',
                ],
                'tolerance_surlivraison_pct' => [
                    'libelle' => 'Surlivraison acceptée (%)',
                    'type'    => 'decimal',
                    'min'     => 0,
                    'max'     => 100,
                    'defaut'  => '0',
                    'aide'    => 'Valeur 0 % par défaut : aucune surlivraison acceptée.',
                ],
            ],
        ],
        'tva' => [
            'libelle'     => 'TVA et devise',
            'description' => 'Taux appliqués aux documents et devise unique de l\'application.',
            'parametres'  => [
                'devise_unique' => [
                    'libelle' => 'Devise unique',
                    'type'    => 'texte',
                    'defaut'  => 'MGA',
                    'aide'    => 'Ariary (MGA) pour la V1.',
                ],
                'tva_taux_defaut_pct' => [
                    'libelle' => 'Taux de TVA par défaut (%)',
                    'type'    => 'decimal',
                    'min'     => 0,
                    'max'     => 100,
                    'defaut'  => '20',
                ],
                'tva_taux_autorises_pct' => [
                    'libelle' => 'Taux de TVA autorisés (%)',
                    'type'    => 'liste',
                    'defaut'  => '0,5,10,20',
                    'aide'    => 'Liste séparée par des virgules.',
                ],
            ],
        ],
        'stock' => [
            'libelle'     => 'Options de stock',
            'description' => 'Valorisation, quarantaine et fonctionnalités optionnelles.',
            'parametres'  => [
                'quarantaine_active' => [
                    'libelle' => 'Quarantaine active',
                    'type'    => 'booleen',
                    'defaut'  => 'true',
                ],
                'valorisation_stock' => [
                    'libelle' => 'Méthode de valorisation',
                    'type'    => 'texte',
                    'defaut'  => 'CMUP',
                ],
                'fifo_actif' => [
                    'libelle' => 'FIFO actif',
                    'type'    => 'booleen',
                    'defaut'  => 'false',
                ],
                'lots_peremption_actifs' => [
                    'libelle' => 'Lots et péremption actifs',
                    'type'    => 'booleen',
                    'defaut'  => 'false',
                ],
                'multi_societes_actif' => [
                    'libelle' => 'Multi-sociétés actif',
                    'type'    => 'booleen',
                    'defaut'  => 'false',
                ],
                'multi_entrepots_actif' => [
                    'libelle' => 'Multi-entrepôts actif',
                    'type'    => 'booleen',
                    'defaut'  => 'true',
                ],
            ],
        ],
    ];

    /**
     * Retourne la définition d'un paramètre, ou null s'il est inconnu.
     *
     * @return array<string, mixed>|null
     */
    public function definition(string $cle): ?array
    {
        foreach ($this->groupes as $groupe) {
            if (isset($groupe['parametres'][$cle])) {
                return $groupe['parametres'][$cle];
            }
        }

        return null;
    }

    /**
     * Liste à plat des paramètres connus.
     *
     * @return array<string, array<string, mixed>>
     */
    public function parametres(): array
    {
        $parametres = [];

        foreach ($this->groupes as $groupe) {
            $parametres += $groupe['parametres'];
        }

        return $parametres;
    }
}
