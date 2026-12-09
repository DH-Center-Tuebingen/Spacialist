<?php

namespace App\Models\Plugin;

class AccessPoint extends PluginServiceModel {
    protected $table = 'plugin_service_access_points';

    protected $fillable = [
        'plugin_id',
        'path',
        'label',
        'identifier',
    ];
}
