<?php

namespace App\Controllers;

class ReportsController extends BaseController
{
    private array $types=['stock'=>'Stock valorisé','mouvements'=>'Mouvements','demandes'=>'Demandes d’achat','commandes'=>'Bons de commande','factures'=>'Factures fournisseurs','ventes'=>'Ventes clients','journal'=>'Journal comptable'];
    public function index(): string { $type=(string)$this->request->getGet('type');if(!isset($this->types[$type]))$type='stock';return view('rapports/index',['title'=>'États et exports','types'=>$this->types,'type'=>$type,'rows'=>service('reports')->data($type),'valeurStock'=>service('reports')->stockValorise()]); }
    public function csv(): \CodeIgniter\HTTP\ResponseInterface
    {
        $type=(string)$this->request->getGet('type');
        if(!isset($this->types[$type])) $type='stock';
        $rows=service('reports')->data($type);$fields=[];
        foreach($rows as $row) $fields=array_values(array_unique(array_merge($fields,array_keys($row))));
        $h=fopen('php://temp','r+');fputcsv($h,$fields,';');
        foreach($rows as $row) fputcsv($h,array_map(static fn($f)=>$row[$f]??'',$fields),';');
        rewind($h);$csv=stream_get_contents($h);fclose($h);
        return $this->response->setHeader('Content-Type','text/csv; charset=UTF-8')->setHeader('Content-Disposition','attachment; filename="'.$type.'.csv"')->setBody("\xEF\xBB\xBF".$csv);
    }
}
