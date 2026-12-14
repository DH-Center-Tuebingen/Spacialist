<?php

namespace Tests;

use Tests\Support\Plugin\Template;

/**
 * Some PluginTests use a default template which can be overwritten by 
 * their child classes. 
 */
abstract class PluginWithDefaultsTestCase extends TestCase {
    abstract protected function createDefaultTemplate(): Template; 
}