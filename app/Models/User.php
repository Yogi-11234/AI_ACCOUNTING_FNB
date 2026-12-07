<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
        'must_change_password' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'name',
        'username',
        'email',
        'password',
        'is_active',
        'must_change_password',
        'password_changed_at',
        'last_login_at',
        'deactivated_at',
        'deactivated_by',
        'deactivation_reason',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtolower(trim($value)) : null,
        );
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtolower(trim($value)) : null,
        );
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    public function organizationalAssignments(): HasMany
    {
        return $this->hasMany(UserOrganizationalAssignment::class);
    }

    public function organizationalUnits(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationalUnit::class, 'user_organizational_assignments')
            ->withPivot(['is_primary', 'is_active', 'assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    /**
     * Determine whether this user holds an active role granting full system permissions.
     */
    public function isSuperAdmin(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->roles()
            ->where('roles.is_active', true)
            ->where('roles.grants_all_permissions', true)
            ->exists();
    }

    /**
     * Evaluate permission membership strictly through active roles.
     */
    public function hasPermission(string $permissionCode): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()
            ->where('roles.is_active', true)
            ->whereHas('permissions', function ($query) use ($permissionCode): void {
                $query->where('permissions.code', strtolower(trim($permissionCode)));
            })
            ->exists();
    }

    /**
     * Determine if any active role grants global cross-unit visibility.
     */
    public function hasGlobalOrganizationalScope(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->roles()
            ->where('roles.is_active', true)
            ->where(function ($query): void {
                $query->where('roles.grants_all_permissions', true)
                    ->orWhere('roles.scope_level', Role::SCOPE_GLOBAL);
            })
            ->exists();
    }

    /**
     * Return active organizational unit IDs explicitly assigned to this user.
     *
     * @return list<int>
     */
    public function authorizedOrganizationalUnitIds(): array
    {
        if (! $this->is_active) {
            return [];
        }

        if ($this->hasGlobalOrganizationalScope()) {
            return OrganizationalUnit::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        return $this->organizationalAssignments()
            ->where('user_organizational_assignments.is_active', true)
            ->whereHas('organizationalUnit', fn ($query) => $query->where('is_active', true))
            ->pluck('organizational_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Check whether the user is permitted to access a specific organizational unit.
     */
    public function canAccessOrganizationalUnit(int $organizationalUnitId): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasGlobalOrganizationalScope()) {
            return true;
        }

        return in_array($organizationalUnitId, $this->authorizedOrganizationalUnitIds(), true);
    }

    /**
     * Check whether the user can access a specific outlet via its organizational unit.
     */
    public function canAccessOutlet(Outlet $outlet): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasGlobalOrganizationalScope()) {
            return true;
        }

        $unitId = $outlet->organizationalUnit()->value('id');

        if ($unitId === null) {
            return false;
        }

        return $this->canAccessOrganizationalUnit((int) $unitId);
    }
}
