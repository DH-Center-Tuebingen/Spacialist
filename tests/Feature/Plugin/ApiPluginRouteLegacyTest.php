<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\RouteService;
use Tests\Support\Plugin\Template as PluginTemplate;

/**
 *  Use the ApiPluginRouteTest and just override the filepath and legacy option.
 */
class ApiPluginRouteLegacyTest extends ApiPluginRouteTest {
    protected string $filePath = RouteService::LEGACY_DEFAULT_ROUTES;
    protected function getRouteTemplate(): PluginTemplate{
        return parent::getRouteTemplate()
            ->removeXmlByTag(RouteService::XML_TAG)
            ->constructManifest();
    }
}

