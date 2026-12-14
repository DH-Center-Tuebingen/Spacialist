<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\MigrationService;
use Tests\Support\Plugin\Templates\MigrationTemplate;

/**
 * Tests the same functionalty as ApiPluginMigrationTest, but using the legacy path that is not explicitly defined in the manifest.
 */
class ApiPluginMigrationLegacyTest extends ApiPluginMigrationTest {
    protected string $filePath = MigrationService::LEGACY_MIGRATION_DIRECTORY;    

    protected function createDefaultTemplate(): MigrationTemplate {
        return parent::createDefaultTemplate()
            ->removeXmlByTag(MigrationService::XML_TAG)
            ->setLegacyManifest()
            ->constructManifest();
    }
}