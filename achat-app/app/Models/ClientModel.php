<?php
namespace App\Models;
class ClientModel extends ReferentielModel { protected $table='clients'; protected string $entiteAudit='client'; protected $allowedFields=['code','nom','courriel','telephone','adresse','condition_paiement_id','plafond_credit','actif']; protected $validationRules=['nom'=>'required|max_length[200]','courriel'=>'permit_empty|valid_email|max_length[180]','plafond_credit'=>'permit_empty|decimal|greater_than_equal_to[0]']; }
