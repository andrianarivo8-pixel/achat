<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;

class ReferentielsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([[0,'TVA exonérée'],[5,'TVA 5 %'],[10,'TVA 10 %'],[20,'TVA 20 %']] as [$taux,$libelle]) {
            $this->db->query('INSERT INTO taux_tva (taux,date_debut,actif) SELECT ?, CURRENT_DATE, TRUE WHERE NOT EXISTS (SELECT 1 FROM taux_tva WHERE taux = ?)', [$taux,$taux]);
        }
        foreach ([['PCS','Pièce'],['KG','Kilogramme'],['L','Litre'],['M','Mètre']] as [$code,$libelle]) $this->db->query('INSERT INTO unites (code,libelle) VALUES (?,?) ON CONFLICT (code) DO NOTHING',[$code,$libelle]);
        foreach ([['DEP','Dépôt principal'],['SEC','Dépôt secondaire'],['QUA','Zone quarantaine']] as [$code,$nom]) $this->db->query('INSERT INTO entrepots (code,nom) VALUES (?,?) ON CONFLICT (code) DO NOTHING',[$code,$nom]);
        for ($i=1; $i<=20; $i++) $this->db->query('INSERT INTO articles (code,libelle,unite_stock_id,taux_tva_id,type,stock_minimum) SELECT ?,?,u.id,t.id,?,0 FROM unites u,taux_tva t WHERE u.code=? AND t.taux=20 AND NOT EXISTS (SELECT 1 FROM articles WHERE code=?)', ['ART-'.str_pad((string)$i,3,'0',STR_PAD_LEFT),'Article démonstration '.$i,$i%3===0?'MP':'HORS_MP','PCS','ART-'.str_pad((string)$i,3,'0',STR_PAD_LEFT)]);
        foreach (['Fournisseur Alpha','Fournisseur Beta','Fournisseur Gamma','Fournisseur Delta','Fournisseur Epsilon'] as $i=>$nom) $this->db->query('INSERT INTO fournisseurs (code,nom,actif) VALUES (?, ?, TRUE) ON CONFLICT DO NOTHING',['FOU-'.($i+1),$nom]);
        foreach (['Client Alpha','Client Beta','Client Gamma','Client Delta','Client Epsilon'] as $i=>$nom) $this->db->query('INSERT INTO clients (code,nom,plafond_credit,actif) VALUES (?, ?, 0, TRUE) ON CONFLICT DO NOTHING',['CLI-'.($i+1),$nom]);
    }
}
