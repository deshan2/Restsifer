<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = [
        'group', 'setting_key', 'value', 'type', 'is_public',
    ];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}