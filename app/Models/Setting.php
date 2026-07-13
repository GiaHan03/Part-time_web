<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'default_salary',
        'allowed_late_minutes',
        'theme_color',
        'shift_start_time',
        'shift_end_time',
    ];

    protected $casts = [
        'shift_start_time' => 'datetime:H:i:s',
        'shift_end_time' => 'datetime:H:i:s',
        'default_salary' => 'float',
    ];

    public $timestamps = true;

    /**
     * Get a single setting value by column name.
     */
    public static function getValue(string $key)
    {
        $setting = static::first();
        return $setting ? $setting->$key : null;
    }

    /**
     * Set a single setting value.
     */
    public static function setValue(string $key, $value)
    {
        $setting = static::firstOrCreate([]);
        $setting->$key = $value;
        $setting->save();
    }
}
