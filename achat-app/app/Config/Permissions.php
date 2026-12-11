<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Catalogue des rôles et permissions métier (M2.3).
 *
 * Ce fichier est la source de vérité utilisée par le seeder.
 * Les permissions sont ensuite stockées en base et vérifiées par
 * AuthorizationService / PermissionFilter.
 */
class Permissions extends BaseConfig
{
    /**
     * Liste des permissions connues : code => libellé lisible.
     *
     * @var array<string, string>
     */
    public array $permissions = [
        // Socle / administration
        'tableau_bord.consulter'        => 'Consulter le tableau de bord',
        'utilisateurs.consulter'        => 'Consulter les utilisateurs',
        'utilisateurs.gerer'            => 'Créer, modifier et désactiver les utilisateurs',
        'roles.gerer'                   => 'Gérer les rôles et permissions',
        'parametres.gerer'              => 'Gérer les paramètres de l\'application',
        'audit.consulter'               => 'Consulter le journal d\'audit',
        'rapport.consulter'             => 'Consulter les états et exports',
        'delegation.gerer'              => 'Gérer toutes les délégations',

        // Achats
        'demande_achat.creer'           => 'Créer une demande d\'achat',
        'demande_achat.consulter'       => 'Consulter les demandes d\'achat',
        'demande_achat.soumettre'       => 'Soumettre une demande d\'achat',
        'demande_achat.valider'         => 'Valider une demande d\'achat',
        'demande_achat.dispatcher'      => 'Dispatcher une demande d\'achat en stock',
        'offre.consulter'               => 'Consulter les offres fournisseurs',
        'offre.gerer'                   => 'Saisir et gérer les offres fournisseurs',
        'bon_commande.consulter'        => 'Consulter les bons de commande',
        'bon_commande.creer'            => 'Créer un bon de commande',
        'bon_commande.envoyer'          => 'Envoyer un bon de commande',
        'reception.consulter'           => 'Consulter les réceptions',
        'reception.gerer'               => 'Réceptionner et contrôler la qualité',
        'reception.valider'             => 'Valider une réception',
        'fournisseur.consulter'         => 'Consulter les fournisseurs',
        'article.consulter'             => 'Consulter les articles',
        'referentiel.consulter'         => 'Consulter les référentiels',
        'referentiel.gerer'             => 'Gérer les référentiels',
        'referentiel.importer'          => 'Importer les articles et fournisseurs',

        // Budget / factures fournisseurs / paiements
        'budget.consulter'              => 'Consulter les budgets',
        'budget.confirmer'              => 'Confirmer la disponibilité budgétaire',
        'facture_fournisseur.consulter' => 'Consulter les factures fournisseurs',
        'facture_fournisseur.saisir'    => 'Saisir une facture fournisseur',
        'facture_fournisseur.valider'   => 'Valider une facture fournisseur',
        'facture_fournisseur.debloquer' => 'Débloquer une facture en litige',
        'paiement.fournisseur.executer' => 'Exécuter un paiement fournisseur',

        // Stock / inventaire
        'stock.consulter'               => 'Consulter le stock',
        'stock.sortie'                  => 'Enregistrer une sortie de stock',
        'stock.transfert'               => 'Enregistrer un transfert de stock',
        'stock.ajustement.demander'     => 'Demander un ajustement de stock',
        'stock.ajustement.approuver'    => 'Approuver un ajustement de stock',
        'stock.rebut.demander'          => 'Demander un rebut',
        'stock.rebut.approuver'         => 'Approuver un rebut',
        'dispatch.gerer'                => 'Dispatcher un article vers un utilisateur',
        'inventaire.realiser'           => 'Réaliser un comptage d\'inventaire',
        'inventaire.approuver'          => 'Approuver un écart d\'inventaire',

        // Ventes
        'devis.creer'                   => 'Créer un devis',
        'devis.consulter'               => 'Consulter les devis',
        'commande_client.creer'         => 'Créer une commande client',
        'commande_client.consulter'     => 'Consulter les commandes clients',
        'livraison.gerer'               => 'Gérer les livraisons clients',
        'facture_client.creer'          => 'Créer une facture client',
        'encaissement.executer'         => 'Enregistrer un encaissement',
        'remise.demander'               => 'Demander une remise commerciale',
        'remise.approuver'              => 'Approuver une remise commerciale',

        // Arbitrage / exceptions
        'document.arbitrer'             => 'Arbitrer un cas exceptionnel ou hors seuil',
    ];

    /**
     * Rôles et permissions associées.
     *
     * L'administrateur ne reçoit volontairement aucune permission de
     * validation métier (séparation des tâches).
     *
     * @var array<string, array{libelle: string, permissions: list<string>}>
     */
    public array $roles = [
        'DEMANDEUR' => [
            'libelle'     => 'Demandeur',
            'permissions' => [
                'tableau_bord.consulter',
                'demande_achat.creer',
                'demande_achat.consulter',
                'demande_achat.soumettre',
                'stock.consulter',
                'article.consulter',
                'referentiel.consulter',
            ],
        ],
        'MAGASINIER' => [
            'libelle'     => 'Magasinier',
            'permissions' => [
                'tableau_bord.consulter',
                'stock.consulter',
                'stock.sortie',
                'demande_achat.consulter',
                'stock.transfert',
                'dispatch.gerer',
                'demande_achat.dispatcher',
                'reception.consulter',
                'reception.gerer',
                'reception.valider',
                'inventaire.realiser',
                'article.consulter',
                'referentiel.consulter',
            ],
        ],
        'SERVICE_ACHAT' => [
            'libelle'     => 'Service Achat',
            'permissions' => [
                'tableau_bord.consulter',
                'demande_achat.consulter',
                'demande_achat.valider',
                'offre.consulter',
                'offre.gerer',
                'bon_commande.consulter',
                'bon_commande.creer',
                'bon_commande.envoyer',
                'reception.consulter',
                'fournisseur.consulter',
                'article.consulter',
                'stock.consulter',
                'facture_fournisseur.consulter',
                'facture_fournisseur.saisir',
                'referentiel.consulter',
                'referentiel.gerer',
                'referentiel.importer',
                'rapport.consulter',
            ],
        ],
        'FINANCE' => [
            'libelle'     => 'Finance',
            'permissions' => [
                'tableau_bord.consulter',
                'budget.consulter',
                'budget.confirmer',
                'demande_achat.consulter',
                'offre.consulter',
                'facture_fournisseur.consulter',
                'facture_fournisseur.valider',
                'facture_fournisseur.debloquer',
                'paiement.fournisseur.executer',
                'encaissement.executer',
                'document.arbitrer',
                'rapport.consulter',
            ],
        ],
        'DG' => [
            'libelle'     => 'Direction Générale',
            'permissions' => [
                'tableau_bord.consulter',
                'document.arbitrer',
                'demande_achat.consulter',
                'offre.consulter',
                'demande_achat.valider',
                'bon_commande.consulter',
                'budget.consulter',
                'facture_fournisseur.consulter',
                'facture_fournisseur.debloquer',
                'audit.consulter',
                'rapport.consulter',
            ],
        ],
        'COMMERCIAL' => [
            'libelle'     => 'Commercial',
            'permissions' => [
                'tableau_bord.consulter',
                'devis.creer',
                'devis.consulter',
                'commande_client.creer',
                'commande_client.consulter',
                'livraison.gerer',
                'facture_client.creer',
                'remise.demander',
                'remise.approuver',
                'stock.consulter',
                'article.consulter',
                'referentiel.consulter',
                'rapport.consulter',
            ],
        ],
        'RESPONSABLE_STOCK' => [
            'libelle'     => 'Responsable stock',
            'permissions' => [
                'tableau_bord.consulter',
                'stock.consulter',
                'stock.sortie',
                'stock.transfert',
                'stock.ajustement.demander',
                'demande_achat.consulter',
                'stock.ajustement.approuver',
                'stock.rebut.demander',
                'stock.rebut.approuver',
                'demande_achat.dispatcher',
                'inventaire.realiser',
                'inventaire.approuver',
                'reception.consulter',
                'article.consulter',
                'referentiel.consulter',
                'rapport.consulter',
            ],
        ],
        'ADMINISTRATEUR' => [
            'libelle'     => 'Administrateur',
            'permissions' => [
                'tableau_bord.consulter',
                'utilisateurs.consulter',
                'utilisateurs.gerer',
                'roles.gerer',
                'parametres.gerer',
                'audit.consulter',
                'delegation.gerer',
                'referentiel.consulter',
                'referentiel.gerer',
                'referentiel.importer',
                'stock.consulter',
                'demande_achat.consulter',
                'rapport.consulter',
            ],
        ],
    ];
}
