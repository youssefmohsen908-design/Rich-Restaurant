<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // role and is_admin are deliberately not mass-assignable.
    protected $fillable = ['name', 'password', 'phone', 'address', 'country'];

    protected $attributes = ['security_version' => 0];

    protected $hidden = ['password', 'remember_token', 'totp_secret', 'totp_last_step'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean', 'email_verified_at' => 'datetime', 'totp_secret' => 'encrypted', 'password_change_required_at' => 'datetime', 'security_version' => 'integer'];
    }

    /** Phone numbers are always stored in their canonical form (see App\Support\Phone). */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : Phone::normalize($value));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin || $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || in_array($this->role ?? 'customer', config('rich.staff_roles', []), true);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $permissions = config('rich.roles.' . ($this->role ?? 'customer'), []);

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }
}
