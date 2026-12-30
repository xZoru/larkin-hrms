<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fortnight extends Model
{
    protected $fillable = [
        'fortnight_number',
        'year',
        'sequence',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'year' => 'integer',
        'sequence' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForYear($query, int $year)
    {
        return $query->where('year', $year);
    }

    public function scopeContaining($query, $date)
    {
        $date = \Carbon\Carbon::parse($date)->toDateString();

        return $query->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }
}
