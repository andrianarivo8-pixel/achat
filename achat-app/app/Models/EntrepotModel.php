<?php
namespace App\Models;
class EntrepotModel extends ReferentielModel { protected $table='entrepots'; protected string $entiteAudit='entrepot'; protected $allowedFields=['code','nom','direction_id','actif']; protected $validationRules=['code'=>'required|max_length[30]','nom'=>'required|max_length[150]']; }
