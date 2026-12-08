<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // `password` is deliberately not fillable: only admins get one, via `php artisan kb:admin`
    // or the admin settings page, which set it explicitly.
    protected $fillable = [
        'organisation_id',
        'name',
        'email',
        'is_admin',
        'mcp_enabled',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'is_admin' => false,
        'mcp_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_admin' => 'boolean',
            'mcp_enabled' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Everyone can sign in with an emailed code; admins can also have a password.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->password;
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * @return HasMany<LoginCode, $this>
     */
    public function loginCodes(): HasMany
    {
        return $this->hasMany(LoginCode::class);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Whether this user may connect to the client MCP server right now.
     */
    public function canUseClientMcp(): bool
    {
        return (bool) $this->mcp_enabled
            && $this->organisation !== null
            && $this->organisation->mcp_allowed;
    }
}
