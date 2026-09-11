<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'email',
        'password',
        'role',
        'telephone',
        'active',
        'created_by',
        'signature_data',
        'signature_image_path',
        'date_creation_signature',
        'signature_active',
        'last_seen_at',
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
            'active' => 'boolean',
            'signature_active' => 'boolean',
            'date_creation_signature' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * Utilisateurs actifs d'un (ou plusieurs) rôle, encore considérés en ligne
     * (dans la fenêtre de présence définie par PRESENCE_OFFLINE_MINUTES, défaut 5 min).
     *
     * @param  string|list<string>  $roles
     */
    public function scopeOnlineForRole($query, string|array $roles): void
    {
        $list = is_array($roles) ? $roles : [$roles];
        $window = (int) config('app.presence_offline_minutes', 5);

        $query->whereIn('role', $list)
            ->where('active', true)
            ->where('last_seen_at', '>=', now()->subMinutes($window));
    }

    /**
     * @param  string|list<string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $list = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $list, true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(User::class, 'created_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }
}
