<?php

namespace App\Models;

class StockBalanceModel extends BaseAuditModel
{
    protected $table = 'soldes_stock';
    protected $primaryKey = 'article_id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['article_id', 'entrepot_id', 'quantite_physique', 'quantite_reservee', 'quantite_quarantaine', 'cout_moyen', 'version'];
    protected bool $auditActif = false;
}
