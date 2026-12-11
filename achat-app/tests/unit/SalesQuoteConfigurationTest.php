<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SalesQuoteConfigurationTest extends CIUnitTestCase
{
    public function testM14FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000019_CompleteDevisVentes.php');
        $service=file_get_contents(APPPATH.'Services/SalesQuoteService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('credit_bloque',$migration);
        $this->assertStringContainsString('verifierCredit',$service);
        $this->assertStringContainsString('ventes/devis',$routes);
    }
}
