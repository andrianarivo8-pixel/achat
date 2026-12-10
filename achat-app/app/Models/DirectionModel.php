<?php

namespace App\Models;

use CodeIgniter\Model;

class DirectionModel extends Model
{
    protected $table          = 'directions';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = ['nom', 'modifie_le', 'cree_par'];
}
