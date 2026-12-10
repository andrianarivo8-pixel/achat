<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

final class ReferentielsConfigurationTest extends CIUnitTestCase
{
    public function testMigrationContainsAllM4TablesAndSafetyConstraints(): void
    {
        $migration = file_get_contents(APPPATH.'Database/Migrations/2026-12-10-000001_CreateReferentiels.php');
        $this->assertIsString($migration);
        foreach (['unites','taux_tva','centres_cout','entrepots','articles','fournisseurs','clients'] as $table) {
            $this->assertStringContainsString('CREATE TABLE '.$table, $migration);
        }
        $this->assertStringContainsString('CHECK (stock_minimum >= 0)', $migration);
        $this->assertStringContainsString('taux_tva_valide', $migration);
    }

    public function testImportAndManagementPermissionsAreDeclared(): void
    {
        $permissions = config('Permissions');
        $this->assertArrayHasKey('referentiel.consulter', $permissions->permissions);
        $this->assertArrayHasKey('referentiel.gerer', $permissions->permissions);
        $this->assertArrayHasKey('referentiel.importer', $permissions->permissions);
        $this->assertContains('referentiel.gerer', $permissions->roles['ADMINISTRATEUR']['permissions']);
    }
}
