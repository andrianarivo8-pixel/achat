<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SupplierQuoteConfigurationTest extends CIUnitTestCase
{
    public function testM7MigrationAddsOfferUniquenessAndDerogation(): void
    {
        $migration = file_get_contents(APPPATH.'Database/Migrations/2026-12-10-000012_CompleteOffresFournisseur.php');
        $this->assertIsString($migration);
        $this->assertStringContainsString('offres_da_fournisseur_unique', $migration);
        $this->assertStringContainsString('derogation_motif', $migration);
        $this->assertStringContainsString('ecart_offre_prix_pct_dg', file_get_contents(APPPATH.'Config/Parametres.php'));
    }

    public function testOfferRoutesAndPermissionExist(): void
    {
        $permissions = config('Permissions');
        $this->assertArrayHasKey('offre.consulter', $permissions->permissions);
        $this->assertArrayHasKey('offre.gerer', $permissions->permissions);
        $this->assertContains('offre.gerer', $permissions->roles['SERVICE_ACHAT']['permissions']);
    }
}
