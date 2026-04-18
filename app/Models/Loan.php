<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'copy_id',
        'loan_date',
        'due_date',
        'returned_at'
    ];

    protected $casts = [
        'loan_date'   => 'datetime',
        'due_date'    => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function copy()
    {
        return $this->belongsTo(Copy::class);
    }

    public function fine()
    {
        return $this->hasOne(Fine::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function getOverdueDaysAttribute(): int
    {
        if ($this->returned_at || !$this->due_date) {
            return 0;
        }

        $days = Carbon::today()->diffInDays($this->due_date, false);

        return $days < 0 ? (int) abs($days) : 0;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->overdue_days > 0;
    }
}