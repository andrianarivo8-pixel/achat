<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SupplierInvoiceConfigurationTest extends CIUnitTestCase
{
    public function testM11FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000016_CompleteFacturesFournisseur.php');
        $service=file_get_contents(APPPATH.'Services/SupplierInvoiceService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('motif_blocage',$migration);
        $this->assertStringContainsString('rapprochements_3_pieces',$service);
        $this->assertStringContainsString('achats/factures-fournisseur',$routes);
    }
}
