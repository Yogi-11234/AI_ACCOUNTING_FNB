<?php

namespace App\Models;

use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_SUPPLIER = 'supplier';
    public const TYPE_SERVICE_PROVIDER = 'service_provider';
    public const TYPE_DISTRIBUTOR = 'distributor';
    public const TYPE_MANUFACTURER = 'manufacturer';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_SUPPLIER,
        self::TYPE_SERVICE_PROVIDER,
        self::TYPE_DISTRIBUTOR,
        self::TYPE_MANUFACTURER,
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_SUSPENDED,
    ];

    protected $attributes = [
        'vendor_type' => self::TYPE_SUPPLIER,
        'status' => self::STATUS_ACTIVE,
    ];

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'vendor_type',
        'business_id_number',
        'description',
        'email',
        'phone',
        'website',
        'payment_term_id',
        'registration_date',
        'status',
        'status_reason',
        'status_changed_at',
        'status_changed_by',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'status_changed_at' => 'datetime',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtolower(trim($value)) : null,
        );
    }

    /**
     * Generate the next unique vendor code (e.g. VND-0001).
     */
    public static function generateNextCode(): string
    {
        $nextNumber = ((int) self::withTrashed()->max('id')) + 1;

        do {
            $candidate = 'VND-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    public function paymentTerm(): BelongsTo
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(VendorCategory::class, 'vendor_category_assignments')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(VendorContact::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(VendorAddress::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(VendorBankAccount::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function taxProfile(): HasOne
    {
        return $this->hasOne(VendorTaxProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class)->orderByDesc('id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_vendor_assignments')
            ->withPivot(['vendor_sku', 'order_unit_id', 'is_preferred', 'is_active', 'notes'])
            ->withTimestamps();
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isActiveForProcurement(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
