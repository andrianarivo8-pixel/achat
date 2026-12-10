<?php

namespace App\Models;

class StockMovementModel extends BaseAuditModel
{
    protected $table = 'mouvements_stock';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['article_id', 'entrepot_id', 'type_mouvement', 'quantite', 'cout_unitaire', 'type_document_origine', 'document_origine_id', 'ligne_origine_id', 'utilisateur_id'];
    protected bool $auditActif = false;
}
