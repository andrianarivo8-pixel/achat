<?php
namespace App\Models;
class FournisseurModel extends ReferentielModel { protected $table='fournisseurs'; protected string $entiteAudit='fournisseur'; protected $allowedFields=['code','nom','courriel','telephone','adresse','condition_paiement_id','actif']; protected $validationRules=['nom'=>'required|max_length[200]','courriel'=>'permit_empty|valid_email|max_length[180]']; }
