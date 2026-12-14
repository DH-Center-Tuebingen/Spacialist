<?php

namespace Tests\Feature\Plugin;

use Tests\PluginTestCase;
use Tests\Support\Plugin\Templates\HookTemplate;
use Tests\Support\Plugin\Generator as PluginGenerator;

class ApiPluginHookTest extends PluginTestCase {
    function testHookInteraction() {
        PluginGenerator::with(
            [HookTemplate::getBasic()->constructManifest()],
            function () {
                $response = $this->userRequest()->get('/api/v1/version');

                $this->assertStatus($response, 200);

                $response->assertJson([
                    'hook-plugin-message' => 'Executed'
                ]);
            });
    }

    function testMultipleHooks() {
        PluginGenerator::with(
            [
                HookTemplate::getBasic()
                ->addFooHook()
                ->addBooHook()
                ->constructManifest(),
            ],
            function () {
                $response = $this->userRequest()->get('/api/v1/version');

                $this->assertStatus($response, 200);

                $response->assertJson([
                    'foo' => 'bar',
                    'boo' => 'far'
                ]);
            }
        );
    }

    function testHooksOnDifferentEndpoints() {
        PluginGenerator::with(
            [
                HookTemplate::getBasic()
                    ->addBooHook(on: "api/v1/version")
                    ->addFooHook(on: "api/v1/pre")
                    ->constructManifest(),
            ],
            function () {
                $boo = $this->userRequest()->get('/api/v1/version');
                $foo = $this->userRequest()->get('/api/v1/pre');

                $this->assertStatus($boo, 200);
                $this->assertStatus($foo, 200);

                $boo->assertJson([
                    'boo' => 'far'
                ]);

                $foo->assertJson([
                    'foo' => 'bar'
                ]);
            });
    }

    // Hooks should be executed in the order they are defined
    // meaning first inserted are executed first.
    function testHookDefaultOrder() {
        $generator = new PluginGenerator([
            HookTemplate::createFrom(
                name: "HookOrderFirst",
                uuid: "123e4567-e89b-12d3-a456-426614174003",
                version: "1.0.0"
            )
                ->addBasic('hook-order', 'HookOrderFirst')
                ->constructManifest(),

            HookTemplate::createFrom(
                name: "HookOrderSecond",
                uuid: "123e4567-e89b-12d3-a456-426614174002",
                version: "1.0.0"
            )
                ->addBasic('hook-order', 'HookOrderSecond')
                ->constructManifest()
        ]);

        $generator->use(function () {
            $response = $this->userRequest()->get('/api/v1/version');

            $this->assertStatus($response, 200);

            $response->assertJson([
                'hook-order' => 'HookOrderSecond'
            ]);
        });
    }

    function testHookCustomOrder() {
        $generator = new PluginGenerator([
            HookTemplate::createFrom(
                name: "HookOrderFirst",
                uuid: "123e4567-e89b-12d3-a456-426614174003",
                version: "1.0.0"
            )
                ->addBasic('hook-order', 'HookOrderFirst', order: 2)
                ->constructManifest(),

            HookTemplate::createFrom(
                name: "HookOrderSecond",
                uuid: "123e4567-e89b-12d3-a456-426614174002",
                version: "1.0.0"
            )
                ->addBasic('hook-order', 'HookOrderSecond', order: 1)
                ->constructManifest()
        ]);

        $generator->use(function () {
            $response = $this->userRequest()->get('/api/v1/version');

            $this->assertStatus($response, 200);

            $response->assertJson([
                'hook-order' => 'HookOrderFirst'
            ]);
        });
    }
}