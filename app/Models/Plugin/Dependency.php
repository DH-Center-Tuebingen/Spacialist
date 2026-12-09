<?php

namespace App\Models\Plugin;

class Dependency extends PluginServiceModel {
    protected $table = 'plugin_service_dependencies';

    protected $fillable = [
        'plugin_id',
        'depends_on',
    ];
}