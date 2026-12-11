<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class UserActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Keys that must never be persisted inside audit metadata.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'temporary_password',
        'token',
        'reset_token',
        'remember_token',
        'secret',
        'api_token',
        'account_number',
        'bank_account_number',
    ];

    protected $fillable = [
        'actor_id',
        'subject_type',
        'subject_id',
        'action',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Record an immutable audit log entry after redacting sensitive credentials.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function record(
        ?int $actorId,
        string $subjectType,
        ?int $subjectId,
        string $action,
        string $description,
        ?array $metadata = null,
        ?Request $request = null,
    ): self {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        return self::create([
            'actor_id' => $actorId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata !== null ? self::sanitizeMetadata($metadata) : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Recursively redact authentication and banking secrets from metadata payloads.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitizeMetadata(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)
                || str_contains($normalizedKey, 'password')
                || str_contains($normalizedKey, 'token')
                || str_contains($normalizedKey, 'secret')) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeMetadata($value);
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
