<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'city_name',
    ];

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, 'city_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'city_id');
    }
}