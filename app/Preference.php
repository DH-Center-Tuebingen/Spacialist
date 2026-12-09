<?php

namespace App;

use App\Preferences\OpenAccessPreference;
use App\Registries\PreferenceRegistry;
use App\UserPreference;
use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{
    /**
     * The attributes that are assignable.
     *
     * @var array
     */
    protected $fillable = [
        'label',
        'default_value',
    ];


    public static function getPreferences($simple = false) {
        $prefs = self::orderBy('id')->get();
        $prefObj = self::decodePreferences($prefs, $simple);
        return $prefObj;
    }

    public static function getUserPreferences($id, $simple = false) {
        $userPrefs = UserPreference::select('user_preferences.*', 'preferences.*', 'value as default_value')
            ->join('preferences', 'user_preferences.pref_id', 'preferences.id')
            ->where('user_id', $id)
            ->get();
        $systemPrefs = self::whereNotIn('id', $userPrefs->pluck('pref_id')->toArray())
            ->get();
        $prefs = $systemPrefs->merge($userPrefs);
        $prefObj = self::decodePreferences($prefs, $simple);
        return $prefObj;
    }

    public static function getUserPreference($uid, $label) {
        $pref = self::where('label', $label)
            ->join('user_preferences', 'pref_id', 'preferences.id')
            ->where('user_id', $uid)
            ->first();
        if(!isset($pref)) {
            $pref = self::where('label', $label)->first();
            $pref->value = $pref->default_value;
            unset($pref->default_value);
        }
        $pref->value = self::decodePreference($pref->label, $pref->value);
        return $pref;
    }

    public static function hasPublicAccess() {
        return OpenAccessPreference::enabled();
    }

    public static function decodePreference($label, $value) {
        info($label);
        $preference = PreferenceRegistry::getByLabel($label);
        if($preference === false) return $value;
        return $preference->unserialize($value);

        // TODO add to map plugin
        // switch($label) {
        //     case 'prefs.map-projection':
        //         $proj4 = DB::table('spatial_ref_sys')
        //             ->where('auth_srid', $value->epsg)
        //             ->value('proj4text');
        //         return [
        //             'epsg' => $value->epsg,
        //             'proj4' => $proj4
        //         ];
        // }
        // return $value;
    }

    public static function encodePreference($label, $value) {
        $preference = PreferenceRegistry::getByLabel($label);
        if($preference === false) return $value;
        return $preference->serialize($value);
    }

    private static function decodePreferences($prefs, $simple = false) {
        $prefObj = [];
        foreach($prefs as $p) {
            $p->value = self::decodePreference($p->label, $p->default_value);
            unset($p->default_value);
            if($simple) {
                $data = $p->value;
            } else {
                $data = $p;
            }
            $prefObj[$p->label] = $data;
        }
        return $prefObj;
    }
}
