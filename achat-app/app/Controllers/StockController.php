<?php

namespace App\Controllers;

use App\Models\{ArticleModel, EntrepotModel};
use CodeIgniter\HTTP\RedirectResponse;

class StockController extends BaseController
{
    public function index(): string
    {
        $article = (int) $this->request->getGet('article_id');
        $entrepot = (int) $this->request->getGet('entrepot_id');
        $query = db_connect()->table('soldes_stock s')
            ->select('s.*, a.code AS article_code, a.libelle AS article_libelle, e.code AS entrepot_code, e.nom AS entrepot_nom')
            ->join('articles a', 'a.id = s.article_id')->join('entrepots e', 'e.id = s.entrepot_id')
            ->orderBy('a.code', 'ASC');
        if ($article > 0) $query->where('s.article_id', $article);
        if ($entrepot > 0) $query->where('s.entrepot_id', $entrepot);
        return view('stock/index', ['title' => 'Soldes de stock', 'soldes' => $query->get()->getResultArray(), 'articles' => (new ArticleModel())->where('actif', true)->orderBy('code')->findAll(), 'entrepots' => (new EntrepotModel())->where('actif', true)->orderBy('code')->findAll()]);
    }

    public function mouvements(): string
    {
        $query = db_connect()->table('mouvements_stock m')
            ->select('m.*, a.code AS article_code, a.libelle AS article_libelle, e.code AS entrepot_code')
            ->join('articles a', 'a.id = m.article_id')->join('entrepots e', 'e.id = m.entrepot_id')
            ->orderBy('m.id', 'DESC');
        $type = trim((string) $this->request->getGet('type_mouvement'));
        if ($type !== '') $query->where('m.type_mouvement', strtoupper($type));
        return view('stock/mouvements', ['title' => 'Historique des mouvements', 'mouvements' => $query->get()->getResultArray()]);
    }

    public function nouveau(): string
    {
        return view('stock/form', ['title' => 'Nouveau mouvement', 'articles' => (new ArticleModel())->where('actif', true)->orderBy('code')->findAll(), 'entrepots' => (new EntrepotModel())->where('actif', true)->orderBy('code')->findAll()]);
    }

    public function enregistrer(): RedirectResponse
    {
        $quantite = (float) $this->request->getPost('quantite');
        $type = strtoupper((string) $this->request->getPost('type_mouvement'));
        if ($type === 'SORTIE') $quantite = -abs($quantite);
        try {
            $id = service('stock')->enregistrerMouvement([
                'article_id' => (int) $this->request->getPost('article_id'),
                'entrepot_id' => (int) $this->request->getPost('entrepot_id'),
                'type_mouvement' => $type,
                'quantite' => $quantite,
                'cout_unitaire' => $this->request->getPost('cout_unitaire') === '' ? null : (float) $this->request->getPost('cout_unitaire'),
                'type_document_origine' => trim((string) $this->request->getPost('type_document_origine')) ?: null,
                'document_origine_id' => $this->request->getPost('document_origine_id') ?: null,
                'utilisateur_id' => service('auth')->utilisateur()['id'] ?? null,
            ]);
            return redirect()->to(site_url('stock'))->with('success', 'Mouvement #'.$id.' enregistré.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function contrepasser(int $id): RedirectResponse
    {
        try {
            service('stock')->contrePasser($id, (int) (service('auth')->utilisateur()['id'] ?? 0), (string) $this->request->getPost('motif'));
            return redirect()->back()->with('success', 'Contre-passation enregistrée.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
