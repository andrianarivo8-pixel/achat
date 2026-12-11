<?php

use CodeIgniter\Test\CIUnitTestCase;

final class ReleaseConfigurationTest extends CIUnitTestCase
{
    public function testM22DocumentationAndProductionChecksExist(): void
    {
        $technical=file_get_contents(dirname(APPPATH).'/../docs/Documentation technique – M22.md');
        $user=file_get_contents(dirname(APPPATH).'/../docs/Guide utilisateur – M22.md');
        $this->assertStringContainsString('CI_ENVIRONMENT=production',$technical);
        $this->assertStringContainsString('achat-app/public',$technical);
        $this->assertStringContainsString('Nouvelle DA',$user);
    }
}
