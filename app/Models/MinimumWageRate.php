<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Effective-dated national minimum hourly wage. Managed under
 * Management > Minimum Wage; payroll reads it through MinimumWageService.
 */
class MinimumWageRate extends Model
{
    protected $fillable = [
        'effective_from',
        'hourly_rate',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'hourly_rate' => 'decimal:2',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
