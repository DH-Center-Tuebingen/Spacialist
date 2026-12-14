<?php

namespace Tests\Feature\Plugin;

use Illuminate\Support\Collection;
use Illuminate\Testing\Fluent\AssertableJson;

use Tests\PluginWithDefaultsTestCase;
use Tests\Support\Plugin\Template as PluginTemplate;
use Tests\Support\RoleExtension;

use Tests\Support\Plugin\Generator as PluginGenerator;
use Tests\Support\RoleExtensionFile;

class ApiPluginRolePresetsTest extends PluginWithDefaultsTestCase {
    protected string $filePath = 'custom/dir/roles.json';

    protected function createDefaultTemplate(): PluginTemplate {
        $template = new PluginTemplate(
            name: "RolePlugin",
            uuid: "123e4567-e89b-12d3-a456-426614174000",
            version: "1.0.0"
        );

        $extFile = new RoleExtensionFile(
            $this->filePath,
            [
                new RoleExtension("administrator", 'simple', 'crwds'),
                new RoleExtension("guest", 'simple', 'r')
            ]
        );

        return $template->addBasic()
            ->addXml("role-presets", null, [["src" => $extFile->src]])
            ->addFile(
                $extFile->src,
                $extFile->toJson(),
            )
            ->constructManifest();
    }

    function testSimpleRoles() {
        $template = $this->createDefaultTemplate();
        PluginGenerator::with([$template], function() {
            $response = $this->userRequest()->get('/api/v1/pre');

            $this->assertStatus($response, 200);

            $response->assertJson(value: fn(AssertableJson $json) =>
                $json->has('presets')
                ->where('presets.0.name', 'administrator')
                ->has('presets.0.fullSet')
                ->whereContains('presets.0.fullSet', [
                    'simple_create',
                    'simple_read',
                    'simple_write',
                    'simple_delete',
                    'simple_share',
                ])
                ->etc()
            );
        });
    }

    function testRolesNotPresentWhenUninstalled() {
        PluginGenerator::with([$this->createDefaultTemplate()->uninstalled()], function() {
            $response = $this->userRequest()->get('/api/v1/pre');

            $this->assertStatus($response, 200);
            $response->assertJson(value: fn(AssertableJson $json) =>
                $json->has('presets')
                ->where('presets.0.name', 'administrator')
                ->has('presets.0.fullSet')
                ->where('presets.0.fullSet', function(Collection $fullSet) {
                    $roles = [
                        'complex_create',
                        'complex_read',
                        'complex_write',
                        'complex_delete',
                        'complex_share',
                        'simple_create',
                        'simple_read',
                        'simple_write',
                        'simple_delete',
                        'simple_share',
                    ];
                    return !array_intersect($roles, $fullSet->toArray());
                })
                ->where('presets.1.name', 'guest')
                ->has('presets.1.fullSet')
                ->where('presets.1.fullSet', function(Collection $fullSet) {
                    $roles = [
                        'complex_read',
                        'simple_read',
                    ];
                    return !array_intersect($roles, $fullSet->toArray());
                })
                ->etc()
            );
        });
    }

    function testRolesNotPresentWhenRemoved() {
        PluginGenerator::with([$this->createDefaultTemplate()->removed()], function() {
            $response = $this->userRequest()->get('/api/v1/pre');

            $this->assertStatus($response, 200);
            $response->assertJson(value: fn(AssertableJson $json) =>
                $json->has('presets')
                ->where('presets.0.name', 'administrator')
                ->has('presets.0.fullSet')
                ->where('presets.0.fullSet', function(Collection $fullSet) {
                    $roles = [
                        'complex_create',
                        'complex_read',
                        'complex_write',
                        'complex_delete',
                        'complex_share',
                        'simple_create',
                        'simple_read',
                        'simple_write',
                        'simple_delete',
                        'simple_share',
                    ];
                    return !array_intersect($roles, $fullSet->toArray());
                })
                ->where('presets.1.name', 'guest')
                ->has('presets.1.fullSet')
                ->where('presets.1.fullSet', function(Collection $fullSet) {
                    $roles = [
                        'complex_read',
                        'simple_read',
                    ];
                    return !array_intersect($roles, $fullSet->toArray());
                })
                ->etc()
            );
        });
    }
}