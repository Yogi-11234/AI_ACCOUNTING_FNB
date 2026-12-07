<?php

namespace App\Models;

use Database\Factories\OutletFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    /** @use HasFactory<OutletFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_OUTLET = 'outlet';
    public const TYPE_CENTRAL_KITCHEN = 'central_kitchen';

    /**
     * Allowed outlet types defined by the F&B operational structure.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_OUTLET,
        self::TYPE_CENTRAL_KITCHEN,
    ];

    /**
     * Default model attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => self::TYPE_OUTLET,
        'timezone' => 'Asia/Jakarta',
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'type',
        'address',
        'city',
        'phone',
        'timezone',
        'opened_at',
        'is_active',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Always trim and uppercase outlet codes before storing.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    public function organizationalUnit(): HasOne
    {
        return $this->hasOne(OrganizationalUnit::class, 'outlet_id');
    }

    /**
     * Scope a query to only active outlets.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to a specific outlet type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
