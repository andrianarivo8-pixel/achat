<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Délégations temporaires d'approbation (M2.9).
 */
class DelegationModel extends Model
{
    protected $table          = 'delegations';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'de_utilisateur_id',
        'a_utilisateur_id',
        'date_debut',
        'date_fin',
        'modifie_le',
        'cree_par',
    ];

    /**
     * Délégations reçues par un utilisateur et actives à la date donnée.
     */
    public function activesPourDelegataire(int $utilisateurId, ?string $date = null): array
    {
        $date = $date ?? date('Y-m-d');

        return $this->db->table('delegations d')
            ->select('d.*, u.nom AS delegant_nom, u.courriel AS delegant_courriel')
            ->join('utilisateurs u', 'u.id = d.de_utilisateur_id')
            ->where('d.a_utilisateur_id', $utilisateurId)
            ->where('d.date_debut <=', $date)
            ->groupStart()
                ->where('d.date_fin', null)
                ->orWhere('d.date_fin >=', $date)
            ->groupEnd()
            ->orderBy('d.date_debut', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Délégations accordées par un utilisateur.
     */
    public function accordeesPar(int $utilisateurId): array
    {
        return $this->db->table('delegations d')
            ->select('d.*, u.nom AS delegataire_nom, u.courriel AS delegataire_courriel')
            ->join('utilisateurs u', 'u.id = d.a_utilisateur_id')
            ->where('d.de_utilisateur_id', $utilisateurId)
            ->orderBy('d.date_debut', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function estActive(int $delegantId, int $delegataireId, ?string $date = null): bool
    {
        $date = $date ?? date('Y-m-d');

        return $this->db->table('delegations')
            ->where('de_utilisateur_id', $delegantId)
            ->where('a_utilisateur_id', $delegataireId)
            ->where('date_debut <=', $date)
            ->groupStart()
                ->where('date_fin', null)
                ->orWhere('date_fin >=', $date)
            ->groupEnd()
            ->countAllResults() > 0;
    }
}
