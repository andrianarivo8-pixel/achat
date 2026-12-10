<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ApprovalConfigurationTest extends CIUnitTestCase
{
    public function testM8MigrationServiceAndRoutesExist(): void
    {
        $migration=file_get_contents(APPPATH.'Database/Migrations/2026-12-11-000013_CompleteApprobationsAchat.php');
        $service=file_get_contents(APPPATH.'Services/ApprovalService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('approval_thresholds',$migration);
        $this->assertStringContainsString('verifierSeparationDesTaches',$service);
        $this->assertStringContainsString('achats/approbations',$routes);
    }
}
