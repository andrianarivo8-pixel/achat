<?php

use CodeIgniter\Test\CIUnitTestCase;

final class PurchaseRequestConfigurationTest extends CIUnitTestCase
{
    public function testM6MigrationSupportsArticleOrFreeLabel(): void
    {
        $migration = file_get_contents(APPPATH.'Database/Migrations/2026-12-10-000011_CompleteDemandesAchat.php');
        $this->assertIsString($migration);
        $this->assertStringContainsString('libelle_libre', $migration);
        $this->assertStringContainsString('ALTER COLUMN article_id DROP NOT NULL', $migration);
    }

    public function testServieIsAClosedDaStatus(): void
    {
        $workflow = config('Workflows');
        $this->assertContains('SERVIE', $workflow->statuts['demande_achat']);
        $this->assertContains('SERVIE', $workflow->transitions['demande_achat']['SOUMIS']);
        $this->assertSame([], $workflow->transitions['demande_achat']['SERVIE']);
    }
}
