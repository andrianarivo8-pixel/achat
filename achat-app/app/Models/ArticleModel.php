<?php
namespace App\Models;
class ArticleModel extends ReferentielModel { protected $table='articles'; protected string $entiteAudit='article'; protected $allowedFields=['code','libelle','unite_stock_id','taux_tva_id','type','stock_minimum','actif']; protected $validationRules=['code'=>'required|max_length[50]','libelle'=>'required|max_length[255]','unite_stock_id'=>'required|is_natural_no_zero','type'=>'required|in_list[MP,HORS_MP]','stock_minimum'=>'required|decimal|greater_than_equal_to[0]']; }
