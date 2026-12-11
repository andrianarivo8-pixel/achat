<?php

namespace App\Services;

class ReportService extends BaseService
{
    public function data(string $type): array
    {
        return match($type){
            'stock'=> $this->db->query('SELECT a.code article,e.code entrepot,s.quantite_physique,s.cout_moyen,ROUND(s.quantite_physique*s.cout_moyen,2) valeur FROM soldes_stock s JOIN articles a ON a.id=s.article_id JOIN entrepots e ON e.id=s.entrepot_id ORDER BY a.code,e.code')->getResultArray(),
            'mouvements'=> $this->db->query('SELECT m.id,a.code article,e.code entrepot,m.type_mouvement,m.quantite,m.cout_unitaire,m.type_document_origine,m.cree_le FROM mouvements_stock m JOIN articles a ON a.id=m.article_id JOIN entrepots e ON e.id=m.entrepot_id ORDER BY m.id DESC')->getResultArray(),
            'demandes'=> $this->db->query('SELECT d.numero,d.statut,u.nom demandeur,d.cree_le FROM demandes_achat d JOIN utilisateurs u ON u.id=d.demandeur_id ORDER BY d.id DESC')->getResultArray(),
            'commandes'=> $this->db->query('SELECT b.numero,f.nom fournisseur,b.statut,COALESCE((SELECT SUM(l.quantite_commandee*l.prix_unitaire*(1+l.taux_tva/100)) FROM lignes_bon_commande l WHERE l.bon_commande_id=b.id),0) total_ttc,b.cree_le FROM bons_commande b JOIN fournisseurs f ON f.id=b.fournisseur_id ORDER BY b.id DESC')->getResultArray(),
            'factures'=> $this->db->query('SELECT f.numero_facture,fo.nom fournisseur,f.statut,f.total_ttc,f.motif_blocage,f.date_facture FROM factures_fournisseur f JOIN fournisseurs fo ON fo.id=f.fournisseur_id ORDER BY f.id DESC')->getResultArray(),
            'ventes'=> $this->db->query('SELECT f.numero,c.nom client,f.statut,f.total_ttc,f.date_facture FROM factures_client f JOIN clients c ON c.id=f.client_id ORDER BY f.id DESC')->getResultArray(),
            'journal'=> $this->db->query("SELECT 'ACHAT' source,f.numero_facture reference,f.date_facture date,f.total_ht debit,f.total_ttc credit FROM factures_fournisseur f UNION ALL SELECT 'VENTE',f.numero,f.date_facture,f.total_ht,f.total_ttc FROM factures_client f ORDER BY date")->getResultArray(),
            default=>[],
        };
    }
    public function stockValorise(): float { return (float)$this->db->query('SELECT COALESCE(SUM(quantite_physique*cout_moyen),0) total FROM soldes_stock')->getRow('total'); }
}
