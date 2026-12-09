<?php

namespace App\Models\Plugin;

class CssFile extends PluginServiceModel {
    protected $table = 'plugin_service_css_files';

    protected $fillable = [
        'plugin_id',
        'src',
        'order',
    ];
}
