<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'tenure_months',
        'interest_rate',
        'emi_amount',
        'total_payable',
        'total_paid',
        'status',
        'risk_score',
        'rejection_reason',
        'employment_type',
        'monthly_income',
        'education',
        'monthly_expenses',
        'has_existing_loans',
        'purpose',
        'approved_at',
        'disbursed_at',
        'completed_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'completed_at' => 'datetime',
        'has_existing_loans' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function repayments()
    {
        return $this->hasMany(Repayment::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
