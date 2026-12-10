<?php

namespace App\Models;

class PurchaseRequestLineModel extends BaseAuditModel
{
    protected $table = 'lignes_demande_achat';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['demande_achat_id', 'article_id', 'libelle_libre', 'quantite', 'unite_id', 'modifie_le', 'cree_par'];
    protected bool $auditActif = false;
}
