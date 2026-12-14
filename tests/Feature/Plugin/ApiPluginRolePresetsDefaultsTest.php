<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\RolePresetService;
use Tests\Support\Plugin\Template;

class ApiPluginRolePresetsDefaultsTest extends ApiPluginRolePresetsTest {

    protected string $filePath = RolePresetService::DEFAULT_ROLE_FILE;

    protected function createDefaultTemplate(): Template {
        return parent::createDefaultTemplate()
            ->removeXmlByTag(RolePresetService::XML_TAG)
            ->addXml(RolePresetService::XML_TAG, null, [[]])
            ->constructManifest();
    }
}