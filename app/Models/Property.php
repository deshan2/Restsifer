<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'owner_id',
        'agent_id',
        'title',
        'description',
        'rules',
        'property_type_id',
        'rent',
        'deposit',
        'currency',
        'rent_period',
        'city_id',
        'area_id',
        'bedrooms',
        'bathrooms',
        'size',
        'size_unit',
        'is_furnished',
        'available_from',
    ];

    protected function casts(): array
    {
        return [
            'rent' => 'decimal:2',
            'deposit' => 'decimal:2',
            'size' => 'decimal:2',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'is_furnished' => 'boolean',
            'available_from' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id', 'area_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(
            Amenity::class,
            'property_amenities',
            'property_id',
            'amenity_id'
        );
    }

    public function savedRecords(): HasMany
    {
        return $this->hasMany(SavedProperty::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function viewingRequests(): HasMany
    {
        return $this->hasMany(ViewingRequest::class);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}