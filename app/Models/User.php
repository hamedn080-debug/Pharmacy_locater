<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// role_id and status are deliberately not fillable: a form must never set them.
#[Fillable(['name', 'email', 'password', 'phone', 'city_id', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use Notifiable;

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function pharmacies(): HasMany
    {
        return $this->hasMany(Pharmacy::class, 'owner_id');
    }

    public function hasPermission(string $name): bool
    {
        return $this->role->permissions->contains('name', $name);
    }

    public function homePath(): string
    {
        return match ($this->role->name) {
            'admin' => '/admin',
            'pharmacy_owner' => '/owner',
            default => '/',
        };
    }
}
