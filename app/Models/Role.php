<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'permissions'];
    protected $casts = ['permissions' => 'array'];

    public function users() { return $this->hasMany(User::class); }

    public function can(string $perm): bool
    {
        $p = $this->permissions ?? [];
        return in_array('*', $p, true) || in_array($perm, $p, true);
    }
}
