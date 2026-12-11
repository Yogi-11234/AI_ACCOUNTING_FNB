<?php

namespace App\Models;

use Database\Factories\VendorBankAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorBankAccount extends Model
{
    /** @use HasFactory<VendorBankAccountFactory> */
    use HasFactory, SoftDeletes;

    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_REJECTED = 'rejected';

    /** @var list<string> */
    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_PENDING,
        self::VERIFICATION_VERIFIED,
        self::VERIFICATION_REJECTED,
    ];

    protected $attributes = [
        'currency' => 'IDR',
        'is_primary' => false,
        'verification_status' => self::VERIFICATION_PENDING,
        'is_active' => true,
    ];

    protected $fillable = [
        'vendor_id',
        'bank_name',
        'bank_code',
        'account_number',
        'account_holder_name',
        'branch_name',
        'currency',
        'is_primary',
        'verification_status',
        'verified_at',
        'verified_by',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Return a masked account number (e.g. ****7890) for safe audit logging.
     */
    public function maskedAccountNumber(): string
    {
        $raw = preg_replace('/\s+/', '', (string) $this->account_number) ?? '';
        $length = strlen($raw);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - 4) . substr($raw, -4);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
