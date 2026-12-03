<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RolePreset extends Model
{
    /**
     * The attributes that are assignable.
     *
     * @var array
     */
    protected $fillable = [
    ];

    protected $appends = [
        'fullSet',
    ];

    protected $casts = [
        'rule_set' => 'array',
    ];

    public function plugin_presets(): HasMany {
        return $this->hasMany('App\RolePresetPlugin', 'extends');
    }

    public function getFullSetAttribute(): array {
        $allRules = $this->rule_set;
        $pluginPresets = $this->plugin_presets;

        foreach($pluginPresets as $pluginPreset) {
            $allRules = array_merge($allRules, $pluginPreset->rule_set);
        }

        return $allRules;
    }

    public function uninstallFrom(int $pluginId): void {
        $this->plugin_presets()->where('from', $pluginId)->delete();
    }
}
