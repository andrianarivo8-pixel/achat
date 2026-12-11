<?php

namespace App\Services;

use App\Models\DelegationModel;
use App\Models\UtilisateurModel;

/**
 * Gestion des délégations temporaires d'approbation (M2.9).
 */
class DelegationService
{
    protected DelegationModel $delegations;
    protected UtilisateurModel $utilisateurs;

    public function __construct()
    {
        $this->delegations  = new DelegationModel();
        $this->utilisateurs = new UtilisateurModel();
    }

    /**
     * @return list<string> Erreurs (vide si création réussie).
     */
    public function creer(int $delegantId, int $delegataireId, string $debut, ?string $fin, int $creePar): array
    {
        if ($delegantId === $delegataireId) {
            return ['Vous ne pouvez pas vous déléguer une approbation à vous-même.'];
        }

        $delegataire = $this->utilisateurs->find($delegataireId);

        if ($delegataire === null || ! UtilisateurModel::versBool($delegataire['actif'] ?? false)) {
            return ['Le délégataire choisi est introuvable ou désactivé.'];
        }

        if (! $this->dateValide($debut)) {
            return ['La date de début est invalide.'];
        }

        if ($fin !== null && $fin !== '' && ! $this->dateValide($fin)) {
            return ['La date de fin est invalide.'];
        }

        if ($fin !== null && $fin !== '' && $fin < $debut) {
            return ['La date de fin doit être postérieure à la date de début.'];
        }

        $this->delegations->insert([
            'de_utilisateur_id' => $delegantId,
            'a_utilisateur_id'  => $delegataireId,
            'date_debut'        => $debut,
            'date_fin'          => $fin !== '' ? $fin : null,
            'cree_le'           => date('Y-m-d H:i:s'),
            'cree_par'          => $creePar,
        ]);

        return [];
    }

    public function supprimer(int $id, int $utilisateurId, bool $administrateur = false): bool
    {
        $delegation = $this->delegations->find($id);

        if ($delegation === null) {
            return false;
        }

        if (! $administrateur && (int) $delegation['de_utilisateur_id'] !== $utilisateurId) {
            return false;
        }

        return (bool) $this->delegations->delete($id);
    }

    public function activesPour(int $utilisateurId): array
    {
        return $this->delegations->activesPourDelegataire($utilisateurId);
    }

    public function accordeesPar(int $utilisateurId): array
    {
        return $this->delegations->accordeesPar($utilisateurId);
    }

    public function estActive(int $delegantId, int $delegataireId): bool
    {
        return $this->delegations->estActive($delegantId, $delegataireId);
    }

    private function dateValide(string $date): bool
    {
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
