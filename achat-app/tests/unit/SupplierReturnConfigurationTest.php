<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SupplierReturnConfigurationTest extends CIUnitTestCase
{
    public function testM13FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000018_CompleteRetoursFournisseur.php');
        $service=file_get_contents(APPPATH.'Services/SupplierReturnService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('facture_id',$migration);
        $this->assertStringContainsString('quantité retournée dépasse',$service);
        $this->assertStringContainsString('achats/retours-fournisseur',$routes);
    }
}
