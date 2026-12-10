<?php

use App\Database\Seeds\AuthentificationSeeder;
use App\Database\Seeds\ParametresSeeder;
use App\Database\Seeds\ReferentielsSeeder;
use App\Exceptions\StockInsuffisant;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

final class StockTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh = true;
    protected $migrateOnce = false;
    protected $seed = [ReferentielsSeeder::class, AuthentificationSeeder::class, ParametresSeeder::class];
    protected $DBGroup = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('stock');
    }

    private function articleId(): int
    {
        return (int) $this->db->table('articles')->where('code', 'ART-001')->get()->getRow('id');
    }

    private function entrepotId(): int
    {
        return (int) $this->db->table('entrepots')->where('code', 'DEP')->get()->getRow('id');
    }

    public function testEntreesSortieEtCmup(): void
    {
        $article = $this->articleId(); $entrepot = $this->entrepotId(); $stock = service('stock');
        $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'ENTREE','quantite'=>10,'cout_unitaire'=>1000]);
        $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'ENTREE','quantite'=>5,'cout_unitaire'=>2000]);
        $solde = $this->db->table('soldes_stock')->where(['article_id'=>$article,'entrepot_id'=>$entrepot])->get()->getRowArray();
        $this->assertSame(15.0, (float) $solde['quantite_physique']);
        $this->assertEqualsWithDelta(1333.3333, (float) $solde['cout_moyen'], 0.0001);
        $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'SORTIE','quantite'=>-4]);
        $this->assertSame(11.0, (float) $this->db->table('soldes_stock')->where(['article_id'=>$article,'entrepot_id'=>$entrepot])->get()->getRow('quantite_physique'));
        $this->assertSame(11.0, $stock->disponible($article, $entrepot));
    }

    public function testStockInsuffisantEtQuarantaine(): void
    {
        $article = $this->articleId(); $entrepot = $this->entrepotId(); $stock = service('stock');
        $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'ENTREE','quantite'=>10,'cout_unitaire'=>1000]);
        $this->expectException(StockInsuffisant::class);
        $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'SORTIE','quantite'=>-11]);
    }

    public function testMouvementImmuableEtContrePassation(): void
    {
        $article = $this->articleId(); $entrepot = $this->entrepotId(); $stock = service('stock');
        $id = $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'ENTREE','quantite'=>10,'cout_unitaire'=>1000]);
        $this->expectException(DatabaseException::class);
        $this->db->table('mouvements_stock')->where('id', $id)->update(['quantite'=>99]);
    }

    public function testContrePassationInverseLeMouvement(): void
    {
        $article = $this->articleId(); $entrepot = $this->entrepotId(); $stock = service('stock');
        $id = $stock->enregistrerMouvement(['article_id'=>$article,'entrepot_id'=>$entrepot,'type_mouvement'=>'ENTREE','quantite'=>10,'cout_unitaire'=>1000]);
        $stock->contrePasser($id);
        $this->assertSame(0.0, (float) $this->db->table('soldes_stock')->where(['article_id'=>$article,'entrepot_id'=>$entrepot])->get()->getRow('quantite_physique'));
        $this->assertSame(2, $this->db->table('mouvements_stock')->where(['article_id'=>$article,'entrepot_id'=>$entrepot])->countAllResults());
    }
}
