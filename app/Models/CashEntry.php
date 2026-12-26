<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class CashEntry extends Model
{
    use SoftDeletes;

    /** Categories that can be typed in by hand. Only expense, salary and income count in profit. */
    public const MANUAL = ['expense' => 'Expense', 'salary' => 'Salary', 'income' => 'Other income', 'transfer' => 'Transfer', 'commission' => 'Commission payout', 'capital' => 'Capital'];
    public const AUTO = ['collection' => 'Courier collection', 'payment' => 'Shipper payment'];

    protected $guarded = ['id'];
    protected $casts = ['entry_date' => 'date'];

    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function paymentType() { return $this->belongsTo(PaymentType::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function deleter() { return $this->belongsTo(User::class, 'deleted_by'); }
}
