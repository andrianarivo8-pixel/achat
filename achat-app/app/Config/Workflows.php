<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Dictionnaire des statuts et des transitions autorisées.
 *
 * Source : cahier des charges, section 6 « Cycles de vie (états autorisés) ».
 * Règle générale : toute transition absente de ce dictionnaire est refusée,
 * même si l'appel vient d'un utilisateur autorisé.
 */
class Workflows extends BaseConfig
{
    public const REGLE_GENERALE = 'Toute transition non listée est refusée par le Service, même si l\'appel vient d\'un utilisateur autorisé.';

    /**
     * Statuts autorisés par type de document, dans l'ordre du cycle de vie.
     *
     * @var array<string, list<string>>
     */
    public array $statuts = [
        'demande_achat' => [
            'BROUILLON',
            'SOUMIS',
            'EN_CONSULTATION',
            'APPROUVE',
            'REJETEE',
            'COMMANDE',
            'ANNULEE',
            'SERVIE',
        ],
        'offre_fournisseur' => [
            'SAISIE',
            'RETENUE',
            'ECARTEE',
        ],
        'bon_commande' => [
            'BROUILLON',
            'ENVOYE',
            'PARTIELLEMENT_RECU',
            'RECU',
            'CLOTURE',
            'ANNULE',
        ],
        'reception' => [
            'BROUILLON',
            'VALIDEE',
        ],
        'facture_fournisseur' => [
            'SAISIE',
            'BLOQUEE',
            'VALIDEE',
            'A_PAYER',
            'PARTIELLEMENT_PAYEE',
            'SOLDEE',
        ],
        'devis' => [
            'BROUILLON',
            'ENVOYE',
            'ACCEPTE',
            'REFUSE',
            'EXPIRE',
        ],
        'commande_client' => [
            'CONFIRMEE',
            'RESERVEE',
            'PARTIELLEMENT_LIVREE',
            'LIVREE',
            'FACTUREE',
            'SOLDEE',
            'ANNULEE',
        ],
        'session_inventaire' => [
            'OUVERT',
            'EN_COMPTAGE',
            'RAPPROCHE',
            'APPROUVE',
            'CLOTURE',
        ],
    ];

    /**
     * Statut attribué à la création d'un document.
     *
     * @var array<string, string>
     */
    public array $statutsInitiaux = [
        'demande_achat'      => 'BROUILLON',
        'offre_fournisseur'  => 'SAISIE',
        'bon_commande'       => 'BROUILLON',
        'reception'          => 'BROUILLON',
        'facture_fournisseur'=> 'SAISIE',
        'devis'              => 'BROUILLON',
        'commande_client'    => 'CONFIRMEE',
        'session_inventaire' => 'OUVERT',
    ];

    /**
     * Transitions autorisées : document => statut de départ => statuts d'arrivée.
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $transitions = [
        'demande_achat' => [
            'BROUILLON'       => ['SOUMIS', 'ANNULEE'],
            // Retour pour correction : motif obligatoire (RG-A8).
            'SOUMIS'          => ['EN_CONSULTATION', 'APPROUVE', 'REJETEE', 'BROUILLON', 'ANNULEE', 'SERVIE'],
            'EN_CONSULTATION' => ['APPROUVE', 'REJETEE', 'BROUILLON', 'ANNULEE', 'SERVIE'],
            'APPROUVE'        => ['COMMANDE', 'ANNULEE'],
            'REJETEE'         => [],
            'COMMANDE'        => [],
            'ANNULEE'         => [],
            'SERVIE'          => [],
        ],
        'offre_fournisseur' => [
            'SAISIE'  => ['RETENUE', 'ECARTEE'],
            'RETENUE' => [],
            'ECARTEE' => [],
        ],
        'bon_commande' => [
            'BROUILLON'         => ['ENVOYE', 'ANNULE'],
            'ENVOYE'            => ['PARTIELLEMENT_RECU', 'RECU', 'CLOTURE', 'ANNULE'],
            'PARTIELLEMENT_RECU'=> ['PARTIELLEMENT_RECU', 'RECU', 'CLOTURE'],
            'RECU'              => ['CLOTURE'],
            'CLOTURE'           => [],
            'ANNULE'            => [],
        ],
        'reception' => [
            'BROUILLON' => ['VALIDEE'],
            'VALIDEE'   => [],
        ],
        'facture_fournisseur' => [
            'SAISIE'             => ['BLOQUEE', 'VALIDEE'],
            'BLOQUEE'            => ['VALIDEE'],
            'VALIDEE'            => ['A_PAYER'],
            'A_PAYER'            => ['PARTIELLEMENT_PAYEE', 'SOLDEE'],
            'PARTIELLEMENT_PAYEE'=> ['PARTIELLEMENT_PAYEE', 'SOLDEE'],
            'SOLDEE'             => [],
        ],
        'devis' => [
            'BROUILLON' => ['ENVOYE'],
            'ENVOYE'    => ['ACCEPTE', 'REFUSE', 'EXPIRE'],
            'ACCEPTE'   => [],
            'REFUSE'    => [],
            'EXPIRE'    => [],
        ],
        'commande_client' => [
            'CONFIRMEE'          => ['RESERVEE', 'ANNULEE'],
            'RESERVEE'           => ['PARTIELLEMENT_LIVREE', 'LIVREE', 'ANNULEE'],
            'PARTIELLEMENT_LIVREE'=> ['PARTIELLEMENT_LIVREE', 'LIVREE', 'ANNULEE'],
            'LIVREE'             => ['FACTUREE'],
            'FACTUREE'           => ['SOLDEE'],
            'SOLDEE'             => [],
            'ANNULEE'            => [],
        ],
        'session_inventaire' => [
            'OUVERT'      => ['EN_COMPTAGE'],
            // Recomptage possible si écart au-delà du seuil (RG-S6).
            'EN_COMPTAGE' => ['RAPPROCHE', 'EN_COMPTAGE'],
            'RAPPROCHE'   => ['APPROUVE', 'EN_COMPTAGE'],
            'APPROUVE'    => ['CLOTURE'],
            'CLOTURE'     => [],
        ],
    ];

    /**
     * Table métier associée à chaque type de document.
     *
     * @var array<string, string>
     */
    public array $tables = [
        'demande_achat'       => 'demandes_achat',
        'offre_fournisseur'   => 'offres_fournisseur',
        'bon_commande'        => 'bons_commande',
        'reception'           => 'receptions',
        'facture_fournisseur' => 'factures_fournisseur',
        'devis'               => 'devis',
        'commande_client'     => 'commandes_client',
        'session_inventaire'  => 'sessions_inventaire',
    ];

    /**
     * Statuts dont l'atteinte exige un motif explicite.
     *
     * @var list<string>
     */
    public array $motifsObligatoires = [
        'BROUILLON',
        'REJETEE',
        'ANNULEE',
        'ANNULE',
        'REFUSE',
        'BLOQUEE',
        'ECARTEE',
    ];

    /**
     * Libellés français des statuts, pour l'affichage.
     *
     * @var array<string, string>
     */
    public array $libelles = [
        'BROUILLON'            => 'Brouillon',
        'SOUMIS'               => 'Soumis',
        'EN_CONSULTATION'      => 'En consultation',
        'APPROUVE'             => 'Approuvé',
        'REJETEE'              => 'Rejetée',
        'COMMANDE'             => 'Commandée',
        'ANNULEE'              => 'Annulée',
        'SERVIE'               => 'Servie en interne',
        'SAISIE'               => 'Saisie',
        'RETENUE'              => 'Retenue',
        'ECARTEE'              => 'Écartée',
        'ENVOYE'               => 'Envoyé',
        'PARTIELLEMENT_RECU'   => 'Partiellement reçu',
        'RECU'                 => 'Reçu',
        'CLOTURE'              => 'Clôturé',
        'ANNULE'               => 'Annulé',
        'VALIDEE'              => 'Validée',
        'BLOQUEE'              => 'Bloquée',
        'A_PAYER'              => 'À payer',
        'PARTIELLEMENT_PAYEE'  => 'Partiellement payée',
        'SOLDEE'               => 'Soldée',
        'ACCEPTE'              => 'Accepté',
        'REFUSE'               => 'Refusé',
        'EXPIRE'               => 'Expiré',
        'CONFIRMEE'            => 'Confirmée',
        'RESERVEE'             => 'Réservée',
        'PARTIELLEMENT_LIVREE' => 'Partiellement livrée',
        'LIVREE'               => 'Livrée',
        'FACTUREE'             => 'Facturée',
        'OUVERT'               => 'Ouvert',
        'EN_COMPTAGE'          => 'En comptage',
        'RAPPROCHE'            => 'Rapproché',
    ];

    /**
     * Indique si une transition est autorisée pour un type de document.
     */
    public function peutTransitionner(string $document, string $depuis, string $vers): bool
    {
        return in_array($vers, $this->transitions[$document][$depuis] ?? [], true);
    }

    /**
     * Retourne le statut initial d'un type de document.
     */
    public function statutInitial(string $document): ?string
    {
        return $this->statutsInitiaux[$document] ?? null;
    }

    /**
     * Retourne la table métier d'un type de document.
     */
    public function tableDocument(string $document): ?string
    {
        return $this->tables[$document] ?? null;
    }

    /**
     * Ce statut exige-t-il un motif ?
     */
    public function motifObligatoire(string $statut): bool
    {
        return in_array($statut, $this->motifsObligatoires, true);
    }

    /**
     * Libellé français d'un statut, ou le code brut s'il est inconnu.
     */
    public function libelle(string $statut): string
    {
        return $this->libelles[$statut] ?? $statut;
    }
}
