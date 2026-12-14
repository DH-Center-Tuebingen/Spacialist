<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\PermissionService;
use Tests\Support\Plugin\Template;

class ApiPluginPermissionDefaultsTest extends ApiPluginPermissionTest {

    protected string $filePath = PermissionService::DEFAULT_PERMISSIONS_FILE;

    protected function createDefaultTemplate(): Template {
        return parent::createDefaultTemplate()
            ->removeXmlByTag(PermissionService::XML_TAG)
            ->addXml(PermissionService::XML_TAG, null, [[]])
            ->constructManifest();
    }
}