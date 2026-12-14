<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\PermissionService;
use Tests\Support\Plugin\Template;

class ApiPluginPermissionLegacyTest extends ApiPluginPermissionTest {

    protected string $filePath = PermissionService::LEGACY_PERMISSIONS_FILE;

    protected function createDefaultTemplate(): Template {
        return parent::createDefaultTemplate()
            ->removeXmlByTag(PermissionService::XML_TAG)
            ->setLegacyManifest()
            ->constructManifest();
    }
    
    function testInstallWithMissingFileFails() {
        $this->markTestSkipped("Not applicable for Legacy tests.");
    }
}