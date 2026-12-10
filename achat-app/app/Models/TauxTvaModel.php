<?php
namespace App\Models;
class TauxTvaModel extends ReferentielModel { protected $table='taux_tva'; protected string $entiteAudit='taux_tva'; protected $allowedFields=['taux','date_debut','date_fin','actif']; protected $validationRules=['taux'=>'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]','date_debut'=>'required|valid_date[Y-m-d]','date_fin'=>'permit_empty|valid_date[Y-m-d]']; }
