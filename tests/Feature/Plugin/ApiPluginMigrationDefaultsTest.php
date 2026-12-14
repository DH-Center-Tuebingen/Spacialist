<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\MigrationService;
use Tests\Support\Plugin\Templates\MigrationTemplate;

/**
 * Tests the same functionalty as ApiPluginMigrationTest, but using the default option by excluding the 'src' tag.
 */
class ApiPluginMigrationDefaultsTest extends ApiPluginMigrationTest {

    protected string $filePath = MigrationService::DEFAULT_MIGRATION_DIRECTORY;

    protected function createDefaultTemplate(): MigrationTemplate {
        return parent::createDefaultTemplate()
            ->removeXmlByTag(MigrationService::XML_TAG)
            ->addXml(MigrationService::XML_TAG, null, [[]])
            ->constructManifest();
    }
}