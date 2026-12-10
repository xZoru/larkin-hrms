<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreCredit extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'payroll_id',
        'amount',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }
}
