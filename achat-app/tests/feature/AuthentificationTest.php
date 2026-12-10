<?php

use App\Database\Seeds\AuthentificationSeeder;
use App\Exceptions\DroitRefuse;
use App\Models\RoleModel;
use App\Models\UtilisateurModel;
use App\Services\AuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthentificationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace    = 'App';
    protected $refresh      = true;
    protected $migrateOnce  = false;
    protected $seed         = AuthentificationSeeder::class;
    protected $DBGroup      = 'tests';

    private const MOT_DE_PASSE = 'MotDePasse@2026!';

    protected function setUp(): void
    {
        parent::setUp();

        // Évite que les services partagés (et leur cache) fuient entre tests.
        \Config\Services::resetSingle('auth');
        \Config\Services::resetSingle('authorization');
        \Config\Services::resetSingle('delegation');
    }

    /**
     * @return array<string, mixed>
     */
    private function creerUtilisateur(string $roleCode, bool $actif = true): array
    {
        $role = (new RoleModel())->where('code', $roleCode)->first();

        $this->db->table('utilisateurs')->insert([
            'nom'               => 'Utilisateur ' . $roleCode,
            'courriel'          => mb_strtolower($roleCode) . '@test.local',
            'mot_de_passe_hash' => password_hash(self::MOT_DE_PASSE, PASSWORD_DEFAULT),
            'actif'             => $actif,
            'cree_le'           => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insertID();

        $this->db->table('utilisateur_roles')->insert([
            'utilisateur_id' => $id,
            'role_id'        => (int) $role['id'],
        ]);

        return (new UtilisateurModel())->avecRelations($id);
    }

    public function testCompteDesactiveNePeutPasSeConnecter(): void
    {
        $utilisateur = $this->creerUtilisateur('DEMANDEUR', false);

        $resultat = service('auth')->tenterConnexion($utilisateur['courriel'], self::MOT_DE_PASSE);

        $this->assertFalse($resultat['succes']);
        $this->assertNull(session(AuthService::SESSION_ID));
    }

    public function testCompteActifPeutSeConnecter(): void
    {
        $utilisateur = $this->creerUtilisateur('DEMANDEUR');

        $resultat = service('auth')->tenterConnexion($utilisateur['courriel'], self::MOT_DE_PASSE);

        $this->assertTrue($resultat['succes']);
        $this->assertSame((int) $utilisateur['id'], (int) session(AuthService::SESSION_ID));
    }

    public function testRoleSansDroitRecoitUnRefusSurRouteSensible(): void
    {
        $utilisateur = $this->creerUtilisateur('DEMANDEUR');

        $this->expectException(DroitRefuse::class);

        $this->withSession([AuthService::SESSION_ID => $utilisateur['id']])
            ->call('get', 'admin/utilisateurs');
    }

    public function testAdministrateurAccedeALaRouteSensible(): void
    {
        $admin = $this->creerUtilisateur('ADMINISTRATEUR');

        $resultat = $this->withSession([AuthService::SESSION_ID => $admin['id']])
            ->call('get', 'admin/utilisateurs');

        $resultat->assertStatus(200);
    }

    public function testVisiteurRedirigeVersLaConnexion(): void
    {
        $resultat = $this->call('get', 'admin/utilisateurs');

        $resultat->assertRedirectTo(site_url('connexion'));
    }

    public function testSeparationDesTaches(): void
    {
        $utilisateur = $this->creerUtilisateur('SERVICE_ACHAT');
        $document    = ['id' => 10, 'cree_par' => $utilisateur['id']];

        $autorisation = service('authorization');

        $this->assertFalse($autorisation->peutApprouver($utilisateur, $document, 'demande_achat.valider'));

        $this->expectException(DroitRefuse::class);
        $autorisation->exigerApprobation($utilisateur, $document, 'demande_achat.valider');
    }

    public function testDelegationActivePermetAgirPourLeDelegant(): void
    {
        $delegant    = $this->creerUtilisateur('FINANCE');
        $delegataire = $this->creerUtilisateur('DG');

        $this->db->table('delegations')->insert([
            'de_utilisateur_id' => $delegant['id'],
            'a_utilisateur_id'  => $delegataire['id'],
            'date_debut'        => date('Y-m-d', strtotime('-1 day')),
            'date_fin'          => date('Y-m-d', strtotime('+1 day')),
            'cree_le'           => date('Y-m-d H:i:s'),
        ]);

        $this->assertTrue(service('authorization')->peutAgirPour(
            $delegataire,
            (int) $delegant['id'],
            'paiement.fournisseur.executer',
        ));
    }

    public function testDelegationExpireeNePermetPasAgir(): void
    {
        $delegant    = $this->creerUtilisateur('FINANCE');
        $delegataire = $this->creerUtilisateur('DG');

        $this->db->table('delegations')->insert([
            'de_utilisateur_id' => $delegant['id'],
            'a_utilisateur_id'  => $delegataire['id'],
            'date_debut'        => date('Y-m-d', strtotime('-10 days')),
            'date_fin'          => date('Y-m-d', strtotime('-5 days')),
            'cree_le'           => date('Y-m-d H:i:s'),
        ]);

        $this->assertFalse(service('authorization')->peutAgirPour(
            $delegataire,
            (int) $delegant['id'],
            'paiement.fournisseur.executer',
        ));
    }
}
