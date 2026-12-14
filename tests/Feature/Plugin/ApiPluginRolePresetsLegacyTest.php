<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\RolePresetService;
use Tests\Support\Plugin\Template;

class ApiPluginRolePresetsLegacyTest extends ApiPluginRolePresetsTest {

    protected string $filePath = RolePresetService::LEGACY_ROLE_FILE;

    protected function createDefaultTemplate(): Template {
        return parent::createDefaultTemplate()
            ->setLegacyManifest()
            ->removeXmlByTag(RolePresetService::XML_TAG)
            ->constructManifest();
    }
}