<?php

namespace App\Models\Plugin;

class Scope extends PluginServiceModel {
    protected $table = 'plugin_service_scopes';

    protected $fillable = [
        'plugin_id',
        'namespace',
        'on',
    ];
}