<?php

use CodeIgniter\Test\CIUnitTestCase;

final class NotificationConfigurationTest extends CIUnitTestCase
{
    public function testM19NotificationAndDashboardRoutesExist(): void
    {
        $service=file_get_contents(APPPATH.'Services/NotificationService.php');
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $view=file_get_contents(APPPATH.'Views/dashboard/index.php');
        $this->assertStringContainsString('lue', $service);
        $this->assertStringContainsString("'notifications'", $routes);
        $this->assertStringContainsString('stock_minimum', $view);
    }
}
