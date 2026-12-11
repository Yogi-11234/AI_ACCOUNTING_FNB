<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorDocument extends Model
{
    use SoftDeletes;

    public const TYPE_BUSINESS_REGISTRATION = 'business_registration';
    public const TYPE_NPWP = 'npwp';
    public const TYPE_SUPPLIER_AGREEMENT = 'supplier_agreement';
    public const TYPE_HALAL_CERTIFICATION = 'halal_certification';
    public const TYPE_QUALITY_CERTIFICATION = 'quality_certification';
    public const TYPE_OTHER = 'other';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_BUSINESS_REGISTRATION,
        self::TYPE_NPWP,
        self::TYPE_SUPPLIER_AGREEMENT,
        self::TYPE_HALAL_CERTIFICATION,
        self::TYPE_QUALITY_CERTIFICATION,
        self::TYPE_OTHER,
    ];

    protected $attributes = [
        'storage_disk' => 'local',
    ];

    protected $fillable = [
        'vendor_id',
        'document_type',
        'title',
        'document_number',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'issued_at',
        'expires_at',
        'notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
