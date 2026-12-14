<?php

namespace Tests\Support\Plugin;

use App\Plugin;

use App\Plugin\Manifest;
use Exception;
use Stringable;
use Illuminate\Support\Str;
use Tests\Support\Plugin\PluginXml;

/**
 * The PluginTemplate class is used for testing to replicate PluginTemplates
 * on the FileSystem to mimic the actual plugin functionality.
 *
 * It works together with the PluginGenerator and PluginDirectoryGenerator
 * to create the database structure and also the physical structure on the filesystem.
 *
 * Normally it's sufficient to work with the PluginTemplate directly,
 * but if you have a more complex use-case you may create a child class
 * to mock templates more efficiently while keeping the test files tidy.
 *
 */
class Template implements Stringable {
    public Plugin $plugin;
    private $manifest = Manifest::PLUGIN_XML;
    protected $structure = [];
    protected array $xml = [];
    public ?string $changelog = null;
    public ?string $packageJson = null;

    /**
     * Creates a template for a plugin that can be generated on the filesystem
     * and the database by the PluginGenerator.
     *
     * The plugin will be installed by default.
     * If you require the plugin to be created without installation, set the $skipInstallation parameter to true.
     *
     * @param string $name - The name of the plugin.
     * @param string $version - The version of the plugin.
     * @param mixed $uuid - The UUID of the plugin. If null, a new UUID will be generated.
     * @param mixed $createdAt - The creation timestamp of the plugin.
     * @param mixed $installedAt - The installation timestamp of the plugin.
     * @param mixed $updatedAt - The last update timestamp of the plugin.
     * @param LifecycleState $lifecycleState - The state the plugin should be setup to. Default is 'installed'.
     * @param mixed $updateAvailable
     */
    public function __construct(
        string $name,
        string $version,
        ?string $uuid = null,
        ?string $createdAt = null,
        ?string $installedAt = null,
        ?string $updatedAt = null,
        ?string $updateAvailable = null,
        private LifecycleState $lifecycleState = LifecycleState::INSTALLED,
    ) {
        $this->plugin = new Plugin();
        $this->plugin->name = $name;
        $this->plugin->version = $version;

        if($uuid == null) {
            $uuid = Str::uuid()->toString();
        }
        $this->plugin->uuid = $uuid;

        if($updatedAt) {
            $this->plugin->updated_at = $updatedAt;
        }

        if($createdAt) {
            $this->plugin->created_at = $createdAt;
        }

        if($installedAt) {
            $this->plugin->installed_at = $installedAt;
        }

        if($updateAvailable !== null) {
            $this->plugin->update_available = $updateAvailable;
        }
    }

    /**
     * When we have an array describing the plugin similar to the
     * database representation of said plugin, we can generate it using
     * that slug named representation.
     *
     * @param array $array - Plugin definition as an associated arrays, where keys are plugin properties in slug_case. Required keys: 'name', 'uuid', 'version'. Optional keys: 'update_available', 'created_at', 'installed_at', 'updated_at'.
     * @throws Exception
     * @return $this
     */
    public static function fromSlugArray(array $array): static {
        if(!isset($array['name']) || !isset($array['uuid']) || !isset($array['version'])) {
            throw new Exception("Missing required fields 'name' or 'uuid' in array.");
        }

        return new static(
            name: $array['name'],
            uuid: $array['uuid'],
            version: $array['version'],
            updateAvailable: $array['update_available'] ?? null,
            createdAt: $array['created_at'] ?? null,
            installedAt: $array['installed_at'] ?? null,
            updatedAt: $array['updated_at'] ?? null,
        );
    }

    /**
     * Allows for setting the changelog afterwards.
     * This will overwrite an existing changelog.
     *
     * @param mixed $value - The content of the changelog, if null the changelog will be removed.
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function setChangelog(mixed $value): static {
        $this->changelog = $value;
        return $this;
    }

    /**
     * Sets the manifest file name, by default it's "plugin.xml".
     *
     * @param string $manifest - The manifest file name, e.g. "custom_manifest.xml"
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function setManifest(string $manifest): static {
        $this->manifest = $manifest;
        return $this;
    }

    /**
     * Sets the manifest file to the legacy "App/info.xml" path.
     *
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function setLegacyManifest(): static {
        $this->removeFile($this->manifest);
        $this->manifest = Manifest::LEGACY_INFO_XML;
        return $this;
    }

    /**
     * Sets the content of the package.json file.
     * This will overwrite an existing package.json content.
     *
     * @param mixed $packageJson - The content of the package.json file as a string, if null the package.json file will not be created.
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function packageJson(?string $packageJson = null): static {
        $this->packageJson = $packageJson;
        return $this;
    }

    /**
     * Validates and Transform a string path to its array representation.
     * @param string $filePath
     * @throws Exception - If the path is empty an error is thrown.
     * @return string[] 
     */
    private function filePathToArray(string $filePath): array {
        $filePath = trim(str_replace('\\', '/', $filePath));
        $parts = explode('/', $filePath);
        // Remove empty parts
        $parts = array_filter($parts); 

        if(count($parts) === 0) {
            throw new Exception("Invalid file path: $filePath");
        }
        return $parts;
    }

    /**
     * Add a filesystem file to the template.
     * This will be replicated on the file system when the plugin is generated.
     *
     * @param string $filePath - The file path relative to the plugin root, e.g. "src/Example.php"
     * @param string $fileContent - The content of the file as a string
     * @throws Exception if the file path is invalid or conflicts with an existing file/directory
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function addFile(string $filePath, string $fileContent): static {
        $parts = $this->filePathToArray($filePath);
        $fileName = array_pop($parts);
        $current = &$this->structure;
        foreach($parts as $part) {
            if(!isset($current[$part])) {
                $current[$part] = [];
            } else if(!is_array($current[$part])) {
                throw new Exception("Path conflict: $filePath conflicts with existing file.");
            }
            $current = &$current[$part];
        }

        $current[$fileName] = $fileContent;
        return $this;
    }

    /**
     * Removes a file from the template array using it's filePath.
     *
     * @param string $filePath
     * @return void
     */
    public function removeFile(string $filePath): static {
        $parts = $this->filePathToArray($filePath);
        $current = &$this->structure;

        $target = array_pop($parts);
        $up = [];

        // Keep references to each directory so the current node can be pruned
        // from its parent after the file is removed.
        foreach($parts as $part) {
            if(!isset($current[$part])) {
                throw new Exception("File does not exists at: {$filePath}");
            }
            $up[] = &$current[$part];
            $current = &$current[$part];
        }
        // Remove the file from the current directory
        unset($current[$target]);

        // Climb back through the directory stack, removing each empty directory.
        // The loop breaks the moment the directory is not empty!
        while(count($parts) > 0 && is_array($current) && count($current) === 0) {
            // ==> The current node is empty:
            $parentDirectory = array_pop($parts);
            array_pop($up);

            if(count($up) > 0) {
                // Not root dir:
                $current = &$up[array_key_last($up)];
            } else {
                // Root dir:
                $current = &$this->structure;
            }

            unset($current[$parentDirectory]);
        }

        return $this;
    }

    /**
     * Adds the basic features: changelog and js-script
     *
     * @return $this
     */
    public function addBasic(): static {
        return $this->addBasicChangelog()
            ->addBasicJs();
    }

    /**
     * Adds the mandatory script.js file to the plugin installation with the default content:
     * ```js
     *      console.log('Hello from {PluginName}');
     * ```
     *
     *
     * @return $this
     */
    public function addBasicJs(): static {
        $this->addFile("js/script.js", "console.log('Hello from {$this->plugin->name}');");
        return $this;
    }

    /**
     * Adds the default changelog file with the content "[DEFAULT CHANGELOG]"
     *
     * @return $this
     */
    public function addBasicChangelog(): static {
        $this->changelog = "[DEFAULT CHANGELOG]";
        return $this;
    }

    /**
     * Adds a custom xml node to the manifest file.
     * The XML should be kept simplistic and normally only has a maximum of 2 levels:
     *
     * ```xml
     * <rootTag>
     *    <childTag attribute1="value1" attribute2="value2" />
     *    <childTag attribute1="value3" attribute2="value4" />
     *    ...
     * </rootTag>
     * <!-- or, if childTag is null -->
     *
     * <rootTag attribute1="value1" attribute2="value2" />
     * <rootTag attribute1="value3" attribute2="value4" />
     * ```
     *
     * @param string $rootTag - The root tag name, e.g. "hooks"
     * @param string $childTag - The child tag name, e.g. "hook", can be set to null to only add the root tag with the provided content.
     * @param array $content - An array of child tag content, where each item is an associative array of attributes, e.g.: [["src" => "Hooks/Hook1@method", "on" => "api/v1/version" ],...]
     * @return $this - Returns the PluginTemplate instance for chaining
     */
    public function addXml(string $rootTag, string|null $childTag, array $content): static {
        $this->xml[] = [
            "rootTag" => $rootTag,
            "childTag" => $childTag,
            "content" => $content
        ];
        return $this;
    }

    /**
     * Removes a specific root tag from the xml array.
     * This will remove ALL the elements with said tag!
     *
     * @param string $rootTag
     * @return static
     */
    public function removeXmlByTag(string $rootTag) {
        $filteredXml = array_filter($this->getXml(), function($item) use ($rootTag) {
            return $item["rootTag"] !== $rootTag;
        });
        $this->xml = $filteredXml;
        return $this;
    }

    /***
     * Constructs the plugin.xml file structure on the template based on the plugin's properties and hooks
     * and writes it to the templates structure.
     *
     * The file location is defined by the $manifest property.
     *
     * @return $this
     */
    public function constructManifest(): static {
        $path = str_replace('\\', '/', trim($this->manifest));
        $parts = explode('/', $path);
        if(count($parts) === 0) {
            throw new Exception("Invalid file path: $path");
        }

        $fileName = array_pop($parts); // Remove file name
        $current = &$this->structure;
        while(count($parts) > 0) {
            $part = array_shift($parts);
            if(!isset($current[$part])) {
                $current[$part] = [];
            } else if(!is_array($current[$part])) {
                throw new Exception("Path conflict: $path conflicts with existing file.");
            }
            $current = &$current[$part];
        }
        $current[$fileName] = PluginXml::generate($this);
        return $this;
    }

    public function getStructure(): array {
        if($this->changelog !== null) {
            $this->addFile("CHANGELOG.md", $this->changelog);
        }
        return $this->structure;
    }

    /**
     * Returns the XML content.
     *
     * @return array
     */
    public function getXml(): array {
        return $this->xml;
    }

    /**
     * Set the template to install in CREATED state.
     * The plugin will not be installed when generated.
     * @return Template
     */
    public function created(): static {
        $this->lifecycleState = LifecycleState::CREATED;
        return $this;
    }

    /**
     * Sets the lifecycle state to INSTALLED to install the plugin
     * when generated.
     *
     * Note: Normally this is the default behavior, but some implementation
     * may want to change the default to skipped, so we need to be able to
     * revert that in some cases.
     *
     * @return $this
     */
    public function installed(): static {
        $this->lifecycleState = LifecycleState::INSTALLED;
        return $this;
    }

    /**
     * Set the template in UNINSTALLED state.
     * When generated the plugin will be: installed > uninstalled
     * @return Template
     */
    public function uninstalled(): static {
        $this->lifecycleState = LifecycleState::UNINSTALLED;
        return $this;
    }

    /**
     * Set the template in REMOVED state.
     * When generated the plugin will be: installed > uninstalled > removed
     * @return Template
     */
    public function removed(): static {
        $this->lifecycleState = LifecycleState::REMOVED;
        return $this;
    }

    public function getLifecycleState(): LifecycleState {
        return $this->lifecycleState;
    }

    private function printArrayRecursively(array $arr, $indent = 0): string {
        $text = str_repeat("  ", $indent);
        foreach($arr as $key => $value) {
            if(is_array($value)) {
                $text .= $key . ":\n" . $this->printArrayRecursively($value, ++$indent);
            } else {
                $value = preg_replace("/\n/m", "\n" . str_repeat("    ", $indent), $value);
                $text .= $key . ": " . $value . "\n";
            }
        }
        return $text;
    }

    public function __toString(): string {
        $output = "\n============  Plugin Template: " . $this->plugin->name . " ============\n";
        $output .= "Name: " . $this->plugin->name . "\n";
        $output .= "UUID: " . $this->plugin->uuid . "\n";
        $output .= "Version: " . $this->plugin->version . "\n";
        $output .= "Lifecycle State: " . $this->lifecycleState->name . "\n";
        $output .= "_________________ xml ___________________\n";
        $output .= $this->xml === [] ? "- EMPTY - \n" : $this->printArrayRecursively($this->xml) . "\n";
        $output .= "_________________ file __________________\n";
        $output .= $this->structure === [] ? "- EMPTY - \n" : $this->printArrayRecursively($this->structure) . "\n";
            $output .= "END =========  Plugin Template: " . $this->plugin->name . "======== END\n";
        return $output;
    }
}