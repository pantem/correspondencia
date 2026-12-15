<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'activo', 'area_id', 'titular_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'activo' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function titular(): BelongsTo
    {
        return $this->belongsTo(Titular::class);
    }

    public function titularComoResponsable(): HasOne
    {
        return $this->hasOne(Titular::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<Certificado>
     */
    public function certificados(): HasMany
    {
        return $this->hasMany(Certificado::class);
    }

    public function ultimoCertificado(): HasOne
    {
        return $this->hasOne(Certificado::class)->latestOfMany();
    }

    public function esAsistente(): bool
    {
        return $this->titular_id !== null;
    }

    public function esTitular(): bool
    {
        if ($this->relationLoaded('titularComoResponsable')) {
            return $this->titularComoResponsable !== null;
        }

        return $this->titularComoResponsable()->exists();
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasPermission(string $slug): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $slug))
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function permissionsList(): array
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles
                ->flatMap(fn ($role) => $role->relationLoaded('permissions')
                    ? $role->permissions
                    : $role->permissions()->get())
                ->pluck('slug')
                ->unique()
                ->values()
                ->all();
        }

        return $this->roles()
            ->with('permissions:id,slug')
            ->get()
            ->flatMap->permissions
            ->pluck('slug')
            ->unique()
            ->values()
            ->all();
    }
}
