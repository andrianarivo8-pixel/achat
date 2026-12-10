<?php

namespace App\Models;

class SupplierQuoteLineModel extends BaseAuditModel
{
    protected $table = 'lignes_offre';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['offre_id','ligne_da_id','quantite','prix_unitaire','modifie_le','cree_par'];
    protected bool $auditActif = false;
}
