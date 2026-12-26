<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role_id', 'phone', 'active'];
    protected $attributes = ['active' => true];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function role() { return $this->belongsTo(Role::class); }

    public function allowed(string $perm): bool
    {
        return $this->active && $this->role && $this->role->can($perm);
    }
}
