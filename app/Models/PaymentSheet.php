<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSheet extends Model
{
    protected $guarded = ['id'];

    public function reports() { return $this->hasMany(MoneyReport::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
