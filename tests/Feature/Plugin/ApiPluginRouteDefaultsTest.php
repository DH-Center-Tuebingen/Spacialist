<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\RouteService;
use Tests\Support\Plugin\Template;

/**
 *  Use the ApiPluginRouteTest and just override the filepath and legacy option.
 */
class ApiPluginRouteDefaultsTest extends ApiPluginRouteTest {
    protected string $filePath = RouteService::DEFAULT_ROUTE_FILE;
    protected function getRouteTemplate(): Template{
        return parent::getRouteTemplate()
            ->removeXmlByTag(RouteService::XML_TAG)
            ->addXml(RouteService::XML_TAG, null, [[]])
            ->constructManifest();
    }
}

