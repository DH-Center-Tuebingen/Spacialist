<?php

namespace App\Models\Plugin;

use App\Plugin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PluginServiceModel extends Model {
    public function plugin(): BelongsTo {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }
}
