<?php

namespace Tests\Feature\Plugin;

use App\Services\Plugin\PermissionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Tests\PluginWithDefaultsTestCase;
use Tests\Support\Plugin\Generator as PluginGenerator;
use Tests\Support\Plugin\Template as PluginTemplate;

class ApiPluginPermissionTest extends PluginWithDefaultsTestCase {

    private const PLUGIN_NAME = 'PermissionPlugin';
    private const PLUGIN_UUID = '00000000-0000-0000-0000-000000000005';

    private ?PluginGenerator $generator = null;

    protected string $filePath = "Custom/permissions.json";

    protected function createDefaultTemplate(): PluginTemplate {
        $template = new PluginTemplate(
            name: self::PLUGIN_NAME,
            uuid: self::PLUGIN_UUID,
            version: "1.0.0"
        );
        return $template->addBasic()
            ->addXml("permissions", null, [['src' => $this->filePath]])
            ->constructManifest();
    }

    protected function createTemplate(?array $permissions = null): PluginTemplate {
        $template = $this->createDefaultTemplate();
        if($permissions !== null) {
            $template->addFile($this->filePath, json_encode($permissions));
        }
        return $template;
    }

    protected function setUp(): void {
        parent::setUp();
        Carbon::setTestNow('2020-07-20 10:15:30');
    }

    private function ensureTeardown(): void {
        if($this->generator !== null) {
            $this->generator->tearDown();
            $this->generator = null;
        }
    }

    protected function tearDown(): void {
        parent::tearDown();
        Carbon::setTestNow();
        $this->ensureTeardown();
    }

    function testInstallAddsPermissionsFromDefaultManifestPath() {
        $permissions = [
            'permtest_group' => [
                ['name' => 'read', 'display_name' => 'Read', 'description' => 'Can read'],
                ['name' => 'write', 'display_name' => 'Write', 'description' => 'Can write'],
            ],
        ];
        $template = $this->createTemplate($permissions)->created()->constructManifest();
        $this->generator = PluginGenerator::with([$template], function() use ($template) {
            $response = $this->userRequest()
                ->post("/api/v1/plugin/install/{$template->plugin->id}");

            $response->assertStatus(200);

            $this->assertDatabaseHas('permissions', [
                'name' => 'permtest_group_read',
                'display_name' => 'Read',
                'description' => 'Can read',
                'guard_name' => 'web',
            ]);
            $this->assertDatabaseHas('permissions', [
                'name' => 'permtest_group_write',
                'display_name' => 'Write',
                'description' => 'Can write',
                'guard_name' => 'web',
            ]);
        });
    }

    function testInstallWithoutPermissionsCreatesNone() {
        $template = $this->createTemplate([])
            ->removeFile($this->filePath)
            ->removeXmlByTag(PermissionService::XML_TAG)
            ->created()
            ->constructManifest();

        $this->generator = PluginGenerator::with([$template], function() use ($template) {
            $permissionsBefore = DB::table('permissions')
                ->orderBy('id')
                ->get()
                ->toArray();

            $response = $this->userRequest()
                ->post("/api/v1/plugin/install/{$template->plugin->id}");

            $response->assertStatus(200);

            $permissionsAfter = DB::table('permissions')
                ->orderBy('id')
                ->get()
                ->toArray();

            $this->assertEquals($permissionsBefore, $permissionsAfter);
        }, true);
    }

    function testInstallWithMissingFileFails() {
        $template = $this->createTemplate(null)
            ->created()
            ->constructManifest();
            
        $this->generator = PluginGenerator::with([$template], function() use ($template) {
            $response = $this->userRequest()
                ->post("/api/v1/plugin/install/{$template->plugin->id}");

            $response->assertStatus(403);
        });
    }

    function testUninstallDoesNotRemovePermissions() {
        $permissions = [
            'permtest_kept' => [
                ['name' => 'read', 'display_name' => 'Read', 'description' => 'Can read'],
            ],
        ];
        $template = $this->createTemplate($permissions)->constructManifest();
        $this->generator = PluginGenerator::with([$template], function() use ($template) {
            $this->assertDatabaseHas('permissions', ['name' => 'permtest_kept_read']);
            $response = $this->userRequest()
                ->post("/api/v1/plugin/uninstall/{$template->plugin->id}");

            $response->assertStatus(200);

            // Permissions are intentionally kept across uninstalls so roles don't lose
            // their assignments when a plugin is merely toggled off.
            $this->assertDatabaseHas('permissions', ['name' => 'permtest_kept_read']);
        });
    }

    function testRemoveDoesRemovePermissions() {
        $permissions = [
            'permtest_kept' => [
                ['name' => 'read', 'display_name' => 'Read', 'description' => 'Can read'],
            ],
        ];
        $template = $this->createTemplate($permissions)->constructManifest();
        $this->generator = PluginGenerator::with([$template], function() use ($template) {
            $this->assertDatabaseHas('permissions', ['name' => 'permtest_kept_read']);

            $response = $this->userRequest()
                ->post("/api/v1/plugin/uninstall/{$template->plugin->id}");

            $response->assertStatus(200);

            $response = $this->userRequest()
                ->delete("/api/v1/plugin/remove/{$template->plugin->id}");

            $response->assertStatus(200);

            // Permissions are intentionally kept across uninstalls so roles don't lose
            // their assignments when a plugin is merely toggled off.
            $this->assertDatabaseMissing('permissions', ['name' => 'permtest_kept_read']);
        });
    }
}