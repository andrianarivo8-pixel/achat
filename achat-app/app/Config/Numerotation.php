<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Paramétrage de la numérotation des documents (M3.6).
 *
 * Le format par défaut est PREFIX-ANNEE-NUMERO, par exemple DA-2026-0001.
 * La numérotation est remise à zéro chaque année.
 */
class Numerotation extends BaseConfig
{
    /**
     * Nombre de chiffres du compteur annuel.
     */
    public int $nombreChiffres = 4;

    /**
     * Préfixe par type de document.
     *
     * @var array<string, string>
     */
    public array $prefixes = [
        'demande_achat'       => 'DA',
        'offre_fournisseur'   => 'OF',
        'bon_commande'        => 'BC',
        'reception'           => 'RE',
        'facture_fournisseur' => 'FA',
        'paiement_fournisseur'=> 'PF',
        'devis'               => 'DV',
        'commande_client'     => 'CC',
        'facture_client'      => 'FC',
        'session_inventaire'  => 'INV',
        'mouvement_stock'     => 'MS',
    ];

    public function prefixe(string $typeDocument): ?string
    {
        return $this->prefixes[$typeDocument] ?? null;
    }
}
