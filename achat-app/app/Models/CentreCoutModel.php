<?php
namespace App\Models;
class CentreCoutModel extends ReferentielModel { protected $table='centres_cout'; protected string $entiteAudit='centre_cout'; protected $allowedFields=['code','nom','direction_id','actif']; protected $validationRules=['code'=>'required|max_length[30]','nom'=>'required|max_length[150]']; }
