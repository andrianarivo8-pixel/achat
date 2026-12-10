<?php

use App\Database\Seeds\AuthentificationSeeder;
use App\Database\Seeds\ParametresSeeder;
use App\Exceptions\TransitionInterdite;
use App\Models\UtilisateurModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Services;

/**
 * @internal
 */
final class TransverseTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace   = 'App';
    protected $refresh     = true;
    protected $migrateOnce = false;
    protected $seed        = [AuthentificationSeeder::class, ParametresSeeder::class];
    protected $DBGroup     = 'tests';

    protected function setUp(): void
    {
        parent::setUp();

        // Évite qu'un cache d'instance ne fuite entre les tests.
        Services::resetSingle('auth');
        Services::resetSingle('authorization');
        Services::resetSingle('audit');
        Services::resetSingle('status');
        Services::resetSingle('numbering');
        Services::resetSingle('settings');
    }

    public function testTransitionAutoriseeEcritLHistorique(): void
    {
        $document = [
            'id'            => 1,
            'type_document' => 'demande_achat',
            'statut'        => 'BROUILLON',
        ];

        $historiqueId = service('status')->transition($document, 'SOUMIS');

        $ligne = $this->db->table('historique_statuts')->where('id', $historiqueId)->get()->getRowArray();

        $this->assertNotNull($ligne);
        $this->assertSame('BROUILLON', $ligne['ancien_statut']);
        $this->assertSame('SOUMIS', $ligne['nouveau_statut']);
    }

    public function testTransitionInterditeEstRefuseeSansHistorique(): void
    {
        $document = [
            'id'            => 1,
            'type_document' => 'demande_achat',
            'statut'        => 'BROUILLON',
        ];

        try {
            service('status')->transition($document, 'APPROUVE');
            $this->fail('Une transition BROUILLON → APPROUVE aurait dû être refusée.');
        } catch (TransitionInterdite) {
            // Attendu.
        }

        $this->assertSame(0, $this->db->table('historique_statuts')->countAllResults());
    }

    public function testMotifObligatoirePourUnRetourABrouillon(): void
    {
        $document = [
            'id'            => 1,
            'type_document' => 'demande_achat',
            'statut'        => 'SOUMIS',
        ];

        $this->expectException(TransitionInterdite::class);
        service('status')->transition($document, 'BROUILLON');
    }

    public function testAuditMasqueLesDonneesSensiblesEtEstImmuable(): void
    {
        $auditId = service('audit')->log(
            'creation',
            'utilisateurs',
            42,
            null,
            ['courriel' => 'test@local', 'mot_de_passe_hash' => 'secret-hash'],
            'création de test',
        );

        $ligne = $this->db->table('journal_audit')->where('id', $auditId)->get()->getRowArray();

        $this->assertNotNull($ligne);
        $this->assertStringNotContainsString('secret-hash', (string) $ligne['valeur_apres']);
        $this->assertSame('création de test', $ligne['motif']);

        $this->expectException(DatabaseException::class);
        $this->db->table('journal_audit')->where('id', $auditId)->update(['action' => 'falsifiee']);
    }

    public function testEvenementsDeModeleAuditentLaCreation(): void
    {
        $modele = new UtilisateurModel();

        $id = (int) $modele->insert([
            'nom'               => 'Utilisateur Audité',
            'courriel'          => 'audite@test.local',
            'mot_de_passe_hash' => password_hash('MotDePasse@2026!', PASSWORD_DEFAULT),
            'actif'             => true,
        ]);

        $ligne = $this->db->table('journal_audit')
            ->where('action', 'creation')
            ->where('entite', 'utilisateurs')
            ->where('entite_id', $id)
            ->get()
            ->getRowArray();

        $this->assertNotNull($ligne);
        $this->assertStringNotContainsString('mot_de_passe', (string) $ligne['valeur_apres']);
    }

    public function testNumerotationAnnuelleUniqueEtFormatee(): void
    {
        $service = service('numbering');

        $premier = $service->prochain('demande_achat', 2026);
        $second  = $service->prochain('demande_achat', 2026);
        $autreAn = $service->prochain('demande_achat', 2027);

        $this->assertSame('DA-2026-0001', $premier);
        $this->assertSame('DA-2026-0002', $second);
        $this->assertSame('DA-2027-0001', $autreAn);
    }

    public function testDeuxDemandesSimultaneesDeNumeroNeProduisentJamaisLeMemeNumero(): void
    {
        $script    = dirname(__DIR__) . '/_support/scripts/numero_concurrent.php';
        $workers   = 4;
        $parWorker = 15;
        $processus = [];

        for ($i = 0; $i < $workers; $i++) {
            $descripteurs = [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $processus[] = [
                'process' => proc_open(
                    [PHP_BINARY, $script, 'bon_commande', '2026', (string) $parWorker],
                    $descripteurs,
                    $pipes,
                    dirname(__DIR__, 2),
                    null,
                    ['bypass_shell' => true],
                ),
                'pipes' => $pipes,
            ];
        }

        $numeros = [];
        $erreurs = [];
        $codes   = [];

        foreach ($processus as $lancement) {
            $sortie = stream_get_contents($lancement['pipes'][1]);
            $erreur = stream_get_contents($lancement['pipes'][2]);

            fclose($lancement['pipes'][1]);
            fclose($lancement['pipes'][2]);

            $codes[] = proc_close($lancement['process']);

            if (trim($erreur) !== '') {
                $erreurs[] = $erreur;
            }

            $decodes = json_decode((string) $sortie, true);

            if (is_array($decodes)) {
                $numeros = array_merge($numeros, $decodes);
            } else {
                $erreurs[] = 'Sortie invalide : ' . (string) $sortie;
            }
        }

        $this->assertSame([], $erreurs, 'Les processus concurrents ont échoué.');
        $this->assertSame([0], array_values(array_unique($codes)));
        $this->assertCount($workers * $parWorker, $numeros);
        $this->assertCount($workers * $parWorker, array_unique($numeros), 'Deux numéros identiques ont été attribués.');
    }

    public function testParametresLusModifiesEtTraces(): void
    {
        $settings = service('settings');

        $this->assertSame(500000, $settings->entier('seuil_approbation_achat_1_ht_ar'));
        $this->assertSame('MGA', $settings->get('devise_unique'));

        $settings->definir('seuil_approbation_achat_1_ht_ar', '750000');

        $this->assertSame(750000, $settings->entier('seuil_approbation_achat_1_ht_ar'));

        $audit = $this->db->table('journal_audit')
            ->where('action', 'parametre.modification')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $this->assertNotNull($audit);
        $this->assertStringContainsString('750000', (string) $audit['valeur_apres']);
    }

    public function testParametreInvalideRefuse(): void
    {
        $this->expectException(InvalidArgumentException::class);

        service('settings')->definir('tolerance_surlivraison_pct', '-1');
    }
}
