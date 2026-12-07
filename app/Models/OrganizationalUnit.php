<?php

namespace App\Models;

use Database\Factories\OrganizationalUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationalUnit extends Model
{
    /** @use HasFactory<OrganizationalUnitFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_HEAD_OFFICE = 'head_office';
    public const TYPE_DIVISION = 'division';
    public const TYPE_CENTRAL_KITCHEN = 'central_kitchen';
    public const TYPE_OUTLET = 'outlet';

    /**
     * Allowed organizational unit types.
     *
     * @var list<string>
     */
    public const UNIT_TYPES = [
        self::TYPE_HEAD_OFFICE,
        self::TYPE_DIVISION,
        self::TYPE_CENTRAL_KITCHEN,
        self::TYPE_OUTLET,
    ];

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'outlet_id',
        'code',
        'name',
        'unit_type',
        'is_active',
        'notes',
    ];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Normalize organizational unit codes to trimmed uppercase.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'organizational_unit_id');
    }

    public function userAssignments(): HasMany
    {
        return $this->hasMany(UserOrganizationalAssignment::class, 'organizational_unit_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
