<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only record of important actions.
 *
 *   AuditLog::record('student.archived', $student, 'Archived STU-0001', old: [...], new: [...]);
 *
 * Passwords, tokens and other secrets are stripped before saving.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    private const SECRET_KEYS = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'api_token', 'secret'];

    protected $fillable = ['user_id', 'action', 'auditable_type', 'auditable_id', 'description', 'old_values', 'new_values', 'ip_address'];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(string $action, ?Model $subject = null, ?string $description = null, ?array $old = null, ?array $new = null, ?User $by = null): self
    {
        $by ??= auth()->user();

        return static::create([
            'user_id' => $by?->id,
            'action' => $action,
            'auditable_type' => $subject ? \Illuminate\Support\Str::snake(class_basename($subject)) : null,
            'auditable_id' => $subject?->getKey(),
            'description' => $description ? \Illuminate\Support\Str::limit($description, 250) : null,
            'old_values' => $old === null ? null : self::clean($old),
            'new_values' => $new === null ? null : self::clean($new),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private static function clean(array $values): array
    {
        return collect($values)->reject(fn ($v, $k) => in_array(strtolower((string) $k), self::SECRET_KEYS, true))->all();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
