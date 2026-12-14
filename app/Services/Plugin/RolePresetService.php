<?php

namespace App\Services\Plugin;

use App\Plugin;
use App\Plugin\Directory as PluginDirectory;
use App\Plugin\Manifest as PluginManifest;
use App\RolePreset;
use App\RolePresetPlugin;
use App\Support\Log\PluginLog;
use Illuminate\Support\Facades\File;

/**
 * Service for managing role presets.
 * Role presets are additions to existing role presets. When a new role is generated
 * using an existing preset, the plugin functionality will be automatically be taken into account.
 *
 * LEGACY: Currently the file located at `App/role-presets.json` will be always evaluated. In future releases the role-presets must be specified in the `plugin.xml`
 *
 * [SO - Opinion] As the `plugin.xml` is the central configuration file for plugin features, I recommend to always document the src path in the xml, even when the default is used.
 *
 * '''xml
 * ...
 *    <role-presets src="/Path/To/presets.json" />
 * ...
 * '''
 */
class RolePresetService extends PluginService {

    public const XML_TAG = 'role-presets';
    public const DEFAULT_ROLE_FILE = 'App/role-presets.json';
    public const LEGACY_ROLE_FILE = self::DEFAULT_ROLE_FILE;

    /**
     * Install role presets defined in a plugin's role-presets.json
     */
    public function install(Plugin $plugin, PluginManifest $manifest): void {
        $rolePresets = $this->getRolePresetForPlugin($plugin, $manifest);
        foreach($rolePresets as $preset) {
            if(!$preset["rule_set"]) {
                PluginLog::for($plugin)->warning("Role preset entry in plugin '{$plugin->name}' is missing 'rule_set'. Skipping.");
                continue;
            }

            if(!$preset["extends"]) {
                PluginLog::for($plugin)->warning("Role preset entry in plugin '{$plugin->name}' is missing 'extends'. Skipping.");
                continue;
            }

            $extends = $preset["extends"];
            $ruleSet = $preset["rule_set"];

            if(!is_array($ruleSet)) {
                PluginLog::for($plugin)->warning("Role preset entry in plugin '{$plugin->name}' has 'rule_set' attribute that is not an array. Skipping.");
                continue;
            }

            $baseRolePreset = RolePreset::where('name', $extends)->firstOrCreate(['name' => $extends]);
            $pluginPreset = new RolePresetPlugin();
            $pluginPreset->rule_set = $ruleSet;
            $pluginPreset->extends = $baseRolePreset->id;
            $pluginPreset->from = $plugin->id;
            $pluginPreset->save();
        }
    }

    /**
     * Remove all role presets that belong to a plugin
     */
    public function uninstall(Plugin $plugin, PluginManifest $manifest): void {
        RolePresetPlugin::where('from', $plugin->id)->delete();
    }

    /**
     * Update role presets by uninstalling the old ones and installing the new ones.
     */
    public function update(Plugin $plugin, PluginManifest $manifest): void {
        $this->uninstall($plugin, $manifest);
        $this->install($plugin, $manifest);
    }

    public function getRolePresetForPlugin(Plugin $plugin, PluginManifest $manifest): array {
        $rolePresets = [];

        $rolePresetFiles = $manifest->getTagNodes(static::XML_TAG);

        if(count($rolePresetFiles) > 1) {
            PluginLog::warning("Multiple preset files found, only one is applied!");
        }

        if(count($rolePresetFiles) === 1) {
            $src = $this->getPresetSrc($rolePresetFiles[0], $plugin) ?? static::DEFAULT_ROLE_FILE;
            $parsedjson = $this->getRolePresetfromSrc($src, $plugin);
            if($parsedjson !== null) {
                $rolePresets = $parsedjson;
            }
        } else {
            // LEGACY:: TODO:: Remove in future version.
            $deprecatedPresets = $this->getDeprecatedRolePresets($plugin, $manifest);
            $rolePresets = $deprecatedPresets;
        }
        
        return $rolePresets;
    }

    public function getDeprecatedRolePresets(Plugin $plugin, PluginManifest $manifest): array {
        $directory = PluginDirectory::fromPlugin($plugin);
        $deprecatedFilePath = $directory->getAbsolutePluginPath(static::DEFAULT_ROLE_FILE);
        if(File::exists($deprecatedFilePath)) {
            $content = File::get($deprecatedFilePath);
            $parsedjson = json_decode($content, true);
            if($parsedjson === null) {
                PluginLog::for($plugin)->warning("Plugin '{$plugin->name}' has a 'role-presets.json' file that does not contain valid JSON. Skipping.\nJSON error: " . json_last_error_msg());
                return [];
            }
            PluginLog::for($plugin)->warning("Plugin '{$plugin->name}' is using the deprecated 'role-presets.json' file for role presets. Please migrate to using the 'role-presets/file' tag in the plugin manifest.");
            return $parsedjson;
        } else {
            return [];
        }
    }

    private function getPresetSrc(array $node, Plugin $plugin): ?string {
        $src = empty($node['attributes']['src']) ? static::DEFAULT_ROLE_FILE : $node["attributes"]["src"];
        $pluginSrc = PluginDirectory::fromPlugin($plugin)->getAbsolutePluginPath($src);
        if(!File::isFile($pluginSrc)) {
            PluginLog::for($plugin)->warning("Plugin '{$plugin->name}' has a role preset entry with 'src' field pointing to a non-existing file ('{$pluginSrc}'). Skipping.");
            return null;
        }

        return $src;
    }

    private function getRolePresetfromSrc(string $src, Plugin $plugin): ?array {
        if($src === "") return null;
        $pluginDirectory = PluginDirectory::fromPlugin($plugin);
        $pluginSrc = $pluginDirectory->getAbsolutePluginPath($src);
        $parsedjson = json_decode(File::get($pluginSrc), true);
        if($parsedjson === null) {
            PluginLog::for($plugin)->warning("Plugin '{$plugin->name}' has a role preset entry with 'src' field pointing to a file ('{$pluginSrc}') that does not contain valid JSON. Skipping.\nJSON error: " . json_last_error_msg());
            return null;
        }

        return $parsedjson;
    }
}