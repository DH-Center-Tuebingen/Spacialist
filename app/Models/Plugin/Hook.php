<?php

namespace App\Models\Plugin;

class Hook extends PluginServiceModel {
    protected $table = 'plugin_service_hooks';

    protected $fillable = [
        'plugin_id',
        'src',
        'order',
        'on',
        'method',
    ];
    public function getApiIdentifier(): string {
        return $this->method . "::" . $this->on;
    }
}
