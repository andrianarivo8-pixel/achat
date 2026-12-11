<?php

use CodeIgniter\Test\CIUnitTestCase;

final class StockOperationsConfigurationTest extends CIUnitTestCase
{
    public function testM17FilesRoutesAndRulesExist(): void
    {
        $migration = file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000022_CompleteOperationsStock.php');
        $service = file_get_contents(APPPATH.'Services/StockOperationsService.php');
        $routes = file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('expedie_le', $migration);
        $this->assertStringContainsString('recevoir', $service);
        $this->assertStringContainsString('Quantité et motif obligatoires', $service);
        $this->assertStringContainsString("'operations/transfert'", $routes);
    }
}
