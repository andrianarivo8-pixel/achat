<?php

use CodeIgniter\Test\CIUnitTestCase;

final class InventoryConfigurationTest extends CIUnitTestCase
{
    public function testM18FilesRoutesAndBlindCountingExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000023_CompleteInventaire.php');
        $service=file_get_contents(APPPATH.'Services/InventoryService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('uq_comptage_inventaire_session_article',$migration);
        $this->assertStringContainsString('quantite_theorique',$service);
        $this->assertStringContainsString('inventaires/(:num)/approuver',$routes);
    }
}
