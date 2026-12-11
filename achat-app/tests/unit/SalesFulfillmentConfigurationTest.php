<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SalesFulfillmentConfigurationTest extends CIUnitTestCase
{
    public function testM15FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000020_CompleteReservationsLivraisons.php');
        $service=file_get_contents(APPPATH.'Services/SalesFulfillmentService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('quantite_restante',$migration);
        $this->assertStringContainsString('validerLivraison',$service);
        $this->assertStringContainsString('ventes/livraisons',$routes);
    }
}
