<?php

namespace App\Models\Plugin;

class Route extends PluginServiceModel {
    protected $table = 'plugin_service_routes';

    protected $fillable = [
        'plugin_id',
        'src',
        'plugin_name',
        'plugin_slug',
        'middleware',
    ];
}
