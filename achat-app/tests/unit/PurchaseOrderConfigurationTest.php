<?php

use CodeIgniter\Test\CIUnitTestCase;

final class PurchaseOrderConfigurationTest extends CIUnitTestCase
{
    public function testM9FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000014_CompleteBonsCommande.php');
        $service=file_get_contents(APPPATH.'Services/PurchaseOrderService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('motif_cloture',$migration);
        $this->assertStringContainsString('APPROUVE',$service);
        $this->assertStringContainsString('achats/bons-commande',$routes);
    }
}
