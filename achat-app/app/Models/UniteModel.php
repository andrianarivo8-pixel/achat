<?php
namespace App\Models;
class UniteModel extends ReferentielModel { protected $table='unites'; protected string $entiteAudit='unite'; protected $allowedFields=['code','libelle','actif']; protected $validationRules=['code'=>'required|max_length[20]','libelle'=>'required|max_length[80]']; }
