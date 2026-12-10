<?php
namespace App\Models;
abstract class ReferentielModel extends BaseAuditModel
{
    protected $primaryKey = 'id'; protected $returnType = 'array'; protected $useTimestamps = false; protected $allowedFields = [];
    public function rechercher(string $terme = '', bool $actifsSeulement = false): self
    {
        if ($terme !== '') $this->groupStart()->like('code', $terme)->orLike('nom', $terme)->orLike('libelle', $terme)->groupEnd();
        if ($actifsSeulement && in_array('actif', $this->allowedFields, true)) $this->where('actif', true);
        return $this;
    }

    /** Référentiels disponibles pour les nouveaux documents. */
    public function actifs(): array
    {
        return $this->where('actif', true)->orderBy('id', 'DESC')->findAll();
    }
}
