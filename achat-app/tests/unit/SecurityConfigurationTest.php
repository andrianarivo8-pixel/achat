<?php

use CodeIgniter\Test\CIUnitTestCase;

final class SecurityConfigurationTest extends CIUnitTestCase
{
    public function testM21SensitiveRoutesUsePermissionFilters(): void
    {
        $routes=file_get_contents(APPPATH.'Config/Routes.php');
        $permissions=file_get_contents(APPPATH.'Config/Permissions.php');
        $this->assertStringContainsString("permission:rapport.consulter",$routes);
        $this->assertStringContainsString("permission:stock.ajustement.approuver",$routes);
        $this->assertStringContainsString("permission:inventaire.approuver",$routes);
        $this->assertStringContainsString("'rapport.consulter'",$permissions);
    }

    public function testImmutableTablesAreProtectedByTriggers(): void
    {
        $stock=file_get_contents(APPPATH.'Database/Migrations/2026-12-10-000003_CreateStock.php');
        $transverse=file_get_contents(APPPATH.'Database/Migrations/2026-12-10-000006_CreateTransverse.php');
        $this->assertStringContainsString('mouvements_stock_immuables',$stock);
        $this->assertStringContainsString('journal_audit',$transverse);
        $this->assertStringContainsString('historique_statuts',$transverse);
    }
}
