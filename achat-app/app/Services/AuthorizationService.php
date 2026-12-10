<?php

namespace App\Services;

use App\Exceptions\DroitRefuse;
use App\Models\DelegationModel;
use App\Models\UtilisateurModel;

/**
 * Service d'autorisation réutilisable (M2.5) et règle de séparation
 * des tâches (M2.6).
 */
class AuthorizationService
{
    protected UtilisateurModel $utilisateurs;
    protected DelegationModel $delegations;

    public function __construct()
    {
        $this->utilisateurs = new UtilisateurModel();
        $this->delegations  = new DelegationModel();
    }

    /**
     * L'utilisateur possède-t-il la permission demandée ?
     *
     * @param array<string, mixed>|null $utilisateur
     * @param array<string, mixed>|object|null $document
     */
    public function can(?array $utilisateur, string $permission, array|object|null $document = null): bool
    {
        if ($utilisateur === null || empty($utilisateur['actif'])) {
            return false;
        }

        if (! isset($utilisateur['permissions'])) {
            $utilisateur['permissions'] = $this->utilisateurs->permissionsDe((int) $utilisateur['id']);
        }

        return in_array($permission, $utilisateur['permissions'], true);
    }

    /**
     * Lève DroitRefuse si la permission n'est pas accordée.
     *
     * @param array<string, mixed>|null $utilisateur
     * @param array<string, mixed>|object|null $document
     */
    public function exiger(?array $utilisateur, string $permission, array|object|null $document = null): void
    {
        if (! $this->can($utilisateur, $permission, $document)) {
            throw DroitRefuse::pour($permission);
        }
    }

    public function estCreateur(array $utilisateur, array|object|null $document): bool
    {
        if ($document === null) {
            return false;
        }

        $createur = $this->valeur($document, 'cree_par');

        return $createur !== null && (int) $createur === (int) $utilisateur['id'];
    }

    /**
     * Un utilisateur ne peut jamais approuver un document qu'il a lui-même créé.
     *
     * @param array<string, mixed> $utilisateur
     * @param array<string, mixed>|object $document
     */
    public function verifierSeparationDesTaches(array $utilisateur, array|object $document, string $permission = 'approuver'): void
    {
        if ($this->estCreateur($utilisateur, $document)) {
            throw new DroitRefuse(sprintf(
                'Séparation des tâches : vous ne pouvez pas %s un document que vous avez créé.',
                $permission,
            ));
        }
    }

    /**
     * Peut approuver / valider un document : permission + non-créateur.
     *
     * @param array<string, mixed>|null $utilisateur
     * @param array<string, mixed>|object $document
     */
    public function peutApprouver(?array $utilisateur, array|object $document, string $permission): bool
    {
        if (! $this->can($utilisateur, $permission, $document)) {
            return false;
        }

        return ! $this->estCreateur($utilisateur, $document);
    }

    /**
     * Variante levante de peutApprouver().
     *
     * @param array<string, mixed>|null $utilisateur
     * @param array<string, mixed>|object $document
     */
    public function exigerApprobation(?array $utilisateur, array|object $document, string $permission): void
    {
        $this->exiger($utilisateur, $permission, $document);
        $this->verifierSeparationDesTaches($utilisateur, $document, 'approuver');
    }

    /**
     * Peut-on payer une facture ? Celui qui l'a saisie ne peut pas la payer.
     *
     * @param array<string, mixed>|null $utilisateur
     * @param array<string, mixed>|object $facture
     */
    public function peutPayerFacture(?array $utilisateur, array|object $facture): bool
    {
        if (! $this->can($utilisateur, 'paiement.fournisseur.executer')) {
            return false;
        }

        if ($this->estCreateur($utilisateur, $facture)) {
            return false;
        }

        $saisiPar = $this->valeur($facture, 'saisi_par');

        return $saisiPar === null || (int) $saisiPar !== (int) $utilisateur['id'];
    }

    /**
     * Un utilisateur peut-il agir au nom d'un délégant (M2.9) ?
     *
     * @param array<string, mixed>|null $delegataire
     * @param array<string, mixed>|object|null $document
     */
    public function peutAgirPour(?array $delegataire, int $delegantId, string $permission, array|object|null $document = null): bool
    {
        if ($delegataire === null || ! $this->delegations->estActive($delegantId, (int) $delegataire['id'])) {
            return false;
        }

        $delegant = $this->utilisateurs->avecRelations($delegantId);

        if ($delegant === null || ! $this->can($delegant, $permission, $document)) {
            return false;
        }

        // La séparation des tâches s'apprécie aussi au nom du délégant.
        return $document === null || ! $this->estCreateur($delegant, $document);
    }

    /**
     * @return list<string>
     */
    public function permissions(?array $utilisateur): array
    {
        if ($utilisateur === null) {
            return [];
        }

        return $utilisateur['permissions'] ?? $this->utilisateurs->permissionsDe((int) $utilisateur['id']);
    }

    /**
     * @param array<string, mixed>|object $document
     */
    private function valeur(array|object $document, string $cle): mixed
    {
        if (is_array($document)) {
            return $document[$cle] ?? null;
        }

        return $document->{$cle} ?? null;
    }
}
