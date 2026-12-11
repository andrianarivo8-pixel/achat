<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SupplierPaymentConfigurationTest extends CIUnitTestCase
{
    public function testM12FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000017_CompletePaiementsFournisseur.php');
        $service=file_get_contents(APPPATH.'Services/SupplierPaymentService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('contre_passe_id',$migration);
        $this->assertStringContainsString('actualiserFacture',$service);
        $this->assertStringContainsString('achats/paiements-fournisseurs',$routes);
    }
}
