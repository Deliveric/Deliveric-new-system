<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    public const DEFAULT_DAYS = 3;

    protected $guarded = ['id'];
}
