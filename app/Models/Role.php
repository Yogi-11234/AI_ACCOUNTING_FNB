<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
    use SoftDeletes;

    public const SCOPE_GLOBAL = 'global';
    public const SCOPE_UNIT = 'unit';

    /**
     * Allowed organizational access scope levels for a role.
     *
     * @var list<string>
     */
    public const SCOPE_LEVELS = [
        self::SCOPE_GLOBAL,
        self::SCOPE_UNIT,
    ];

    protected $attributes = [
        'scope_level' => self::SCOPE_UNIT,
        'is_system' => false,
        'grants_all_permissions' => false,
        'requires_org_assignment' => true,
        'is_active' => true,
    ];

    protected $fillable = [
        'code',
        'name',
        'description',
        'scope_level',
        'is_system',
        'grants_all_permissions',
        'requires_org_assignment',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'grants_all_permissions' => 'boolean',
            'requires_org_assignment' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtolower(trim($value)),
        );
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * Determine whether assigning this role elevates privilege beyond standard staff roles.
     */
    public function isPrivileged(): bool
    {
        if ($this->grants_all_permissions) {
            return true;
        }

        return $this->permissions()->where('is_critical', true)->exists();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
