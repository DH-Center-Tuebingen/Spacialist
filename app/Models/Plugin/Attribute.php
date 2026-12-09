<?php

namespace App\Models\Plugin;

class Attribute extends PluginServiceModel {
    protected $table = 'plugin_service_attributes';

    protected $fillable = [
        'plugin_id',
        'src',
    ];
}