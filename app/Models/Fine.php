<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Fine extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'amount',
        'paid'
    ];

    protected $casts = [
        'paid' => 'boolean'
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}