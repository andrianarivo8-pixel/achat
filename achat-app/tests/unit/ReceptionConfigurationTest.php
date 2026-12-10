<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ReceptionConfigurationTest extends CIUnitTestCase
{
    public function testM10FilesAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000015_CompleteReceptions.php');
        $service=file_get_contents(APPPATH.'Services/ReceptionService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('quality_rejections',$migration);
        $this->assertStringContainsString('quantite_acceptee',$service);
        $this->assertStringContainsString('achats/receptions',$routes);
    }
}
