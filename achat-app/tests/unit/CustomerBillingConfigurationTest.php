<?php

use CodeIgniter\Test\CIUnitTestCase;

final class CustomerBillingConfigurationTest extends CIUnitTestCase
{
    public function testM16FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000021_CompleteFacturationClient.php');
        $service=file_get_contents(APPPATH.'Services/CustomerBillingService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('reference_encaissement',$migration);
        $this->assertStringContainsString('creerFacture',$service);
        $this->assertStringContainsString('ventes/facturation',$routes);
    }
}
