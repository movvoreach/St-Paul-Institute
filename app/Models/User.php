<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'first_name_latin',
        'last_name_latin',
        'email',
        'password',
        'avatar_path',
    ];

    /** Full URL of the profile photo for the current request host, or null. */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? url('storage/'.$this->avatar_path).'?v='.optional($this->updated_at)->timestamp : null;
    }

    public function getKhmerNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getLatinNameAttribute(): string
    {
        return trim("{$this->first_name_latin} {$this->last_name_latin}");
    }

    public function getFullNameAttribute(): string
    {
        $khmer = $this->khmer_name;
        $latin = $this->latin_name;

        if ($khmer && $latin && $khmer !== $latin) {
            return "{$khmer} ({$latin})";
        }

        return $khmer ?: ($latin ?: ($this->attributes['name'] ?? ''));
    }

    public function getNameAttribute(?string $value): string
    {
        $khmer = $this->khmer_name;
        $latin = $this->latin_name;

        if ($khmer && $latin && $khmer !== $latin) {
            return "{$khmer} ({$latin})";
        }

        return $khmer ?: ($latin ?: ($value ?? ''));
    }

    public function scopeSearch($query, ?string $term)
    {
        if (!$term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
              ->orWhere('last_name', 'like', "%{$term}%")
              ->orWhere('first_name_latin', 'like', "%{$term}%")
              ->orWhere('last_name_latin', 'like', "%{$term}%")
              ->orWhere('name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%");
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'student_profile',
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
            'student_profile' => 'array',
            'must_change_password' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** Account states. Only "active" accounts may sign in (web, API and existing tokens). */
    public const ACCOUNT_ACTIVE = 'active';

    public const ACCOUNT_PENDING = 'pending';

    public const ACCOUNT_ARCHIVED = 'archived';

    public function isActiveAccount(): bool
    {
        return ($this->account_status ?? self::ACCOUNT_ACTIVE) === self::ACCOUNT_ACTIVE;
    }

    /** Khmer + English message shown when a non-active account tries to sign in. */
    public function inactiveAccountMessage(): string
    {
        return $this->account_status === self::ACCOUNT_PENDING
            ? __('គណនីរបស់អ្នកកំពុងរង់ចាំការអនុម័តពីអ្នកគ្រប់គ្រង។ (Your account is waiting for administrator approval.)')
            : __('គណនីនេះត្រូវបានបិទ។ សូមទាក់ទងការិយាល័យសិក្សា។ (This account has been deactivated. Please contact the academic office.)');
    }

    /** Stops every way back in: API tokens and saved web sessions. */
    public function revokeAccess(): void
    {
        $this->tokens()->delete();
        // A new remember token invalidates every "remember me" cookie.
        $this->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->saveQuietly();
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $this->id)->delete();
        }
    }

    public function archive(): void
    {
        $this->forceFill(['account_status' => self::ACCOUNT_ARCHIVED, 'archived_at' => now()])->save();
        $this->revokeAccess();
    }

    public function activate(): void
    {
        $this->forceFill(['account_status' => self::ACCOUNT_ACTIVE, 'archived_at' => null])->save();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function permissions(): array
    {
        return $this->roles()
            ->with('permissions:id,slug')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    /** Roles that may use the web admin (students use the student website / app). */
    public const STAFF_ROLES = ['super-admin', 'admin', 'course-manager', 'instructor', 'teacher', 'support', 'reviewer'];

    public function isStaff(): bool
    {
        return $this->hasRole(self::STAFF_ROLES);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        // Group the OR inside a closure so it stays scoped to THIS user's roles.
        return $this->roles()
            ->where(fn ($q) => $q->whereIn('slug', $roles)->orWhereIn('name', $roles))
            ->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $permission))
            ->exists();
    }

    public function hasAnyPermission(array $permissions): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->whereIn('slug', $permissions))
            ->exists();
    }

    public function hasAllPermissions(array $permissions): bool
    {
        return collect($permissions)->every(fn (string $permission) => $this->hasPermission($permission));
    }
}
