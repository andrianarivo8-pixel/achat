<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ReportsConfigurationTest extends CIUnitTestCase
{
    public function testM20ReportsRoutesAndCsvExist(): void
    {
        $service=file_get_contents(APPPATH.'Services/ReportService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $this->assertStringContainsString('stockValorise',$service);
        $this->assertStringContainsString("'rapports'",$routes);
        $this->assertStringContainsString('$routes->get(\'csv\'', $routes);
    }
}
