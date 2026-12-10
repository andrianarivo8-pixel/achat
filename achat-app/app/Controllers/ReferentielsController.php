<?php
namespace App\Controllers;

use App\Models\{ArticleModel, CentreCoutModel, ClientModel, EntrepotModel, FournisseurModel, ReferentielModel, TauxTvaModel, UniteModel};
use CodeIgniter\HTTP\RedirectResponse;

class ReferentielsController extends BaseController
{
    private const CONFIG = [
        'unites'=>[UniteModel::class,'Unités',['code','libelle','actif']], 'taux-tva'=>[TauxTvaModel::class,'Taux de TVA',['taux','date_debut','date_fin','actif']],
        'centres-cout'=>[CentreCoutModel::class,'Centres de coût',['code','nom','actif']], 'entrepots'=>[EntrepotModel::class,'Entrepôts',['code','nom','actif']],
        'articles'=>[ArticleModel::class,'Articles',['code','libelle','unite_stock_id','taux_tva_id','type','stock_minimum','actif']],
        'fournisseurs'=>[FournisseurModel::class,'Fournisseurs',['code','nom','courriel','telephone','adresse','condition_paiement_id','actif']],
        'clients'=>[ClientModel::class,'Clients',['code','nom','courriel','telephone','adresse','condition_paiement_id','plafond_credit','actif']],
    ];

    private function config(string $type): array { if (! isset(self::CONFIG[$type])) throw new \CodeIgniter\Exceptions\PageNotFoundException($type); return self::CONFIG[$type]; }
    private function model(string $type): ReferentielModel { $class = $this->config($type)[0]; return new $class(); }
    public function index(string $type): string { [$class,$titre] = $this->config($type); $model = new $class(); $q = trim((string) $this->request->getGet('q')); return view('referentiels/index', ['titre'=>$titre,'type'=>$type,'lignes'=>$model->rechercher($q)->orderBy('id','DESC')->paginate(20),'pager'=>$model->pager]); }
    public function nouveau(string $type): string { return view('referentiels/form', ['titre'=>'Nouveau '.$this->config($type)[1],'type'=>$type,'ligne'=>null,'champs'=>$this->config($type)[2]]); }
    public function creer(string $type): RedirectResponse { $model=$this->model($type); $data=$this->donnees($type); try { service('referentiels')->creer($model,$data); return redirect()->to(site_url('referentiels/'.$type))->with('success','Création effectuée.'); } catch (\Throwable $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); } }
    public function modifier(string $type,int $id): string { $model=$this->model($type); return view('referentiels/form',['titre'=>'Modifier '.$this->config($type)[1],'type'=>$type,'ligne'=>$model->find($id),'champs'=>$this->config($type)[2]]); }
    public function enregistrer(string $type,int $id): RedirectResponse { $model=$this->model($type); try { service('referentiels')->modifier($model,$id,$this->donnees($type)); return redirect()->to(site_url('referentiels/'.$type))->with('success','Modification effectuée.'); } catch (\Throwable $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); } }
    public function basculer(string $type,int $id): RedirectResponse { try { service('referentiels')->basculer($this->model($type),$id); return redirect()->back()->with('success','Statut modifié.'); } catch (\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    public function supprimer(string $type,int $id): RedirectResponse { try { service('referentiels')->supprimer($this->model($type),$id); return redirect()->back()->with('success','Suppression effectuée.'); } catch (\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    public function importer(string $type): RedirectResponse { if (! in_array($type,['articles','fournisseurs'],true)) return redirect()->back()->with('error','Import non disponible pour ce référentiel.'); $f=$this->request->getFile('fichier'); if (! $f || ! $f->isValid()) return redirect()->back()->with('error','Fichier CSV invalide.'); $map=$type==='articles'?['code'=>'code','libelle'=>'libelle','type'=>'type','stock_minimum'=>'stock_minimum']:['code'=>'code','nom'=>'nom','courriel'=>'courriel','telephone'=>'telephone','adresse'=>'adresse']; try { $r=service('referentiels')->importerCsv($this->model($type),$f->getTempName(),$map); $msg=$r['importes'].' ligne(s) importée(s).'; if ($r['erreurs']) $msg.=' Erreurs : '.implode(' | ',array_map(static fn($e)=>'ligne '.$e['ligne'].': '.$e['erreur'],$r['erreurs'])); return redirect()->back()->with($r['erreurs']?'error':'success',$msg); } catch (\Throwable $e) { return redirect()->back()->with('error',$e->getMessage()); } }
    private function donnees(string $type): array { $data=$this->request->getPost(); unset($data['csrf_test_name']); if (array_key_exists('actif',$data)) $data['actif']=(bool)$data['actif']; return array_intersect_key($data,array_flip($this->config($type)[2])); }
}
