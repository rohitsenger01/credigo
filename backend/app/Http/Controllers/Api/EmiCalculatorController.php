<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmiCalculatorController extends Controller
{
    public function calculate(Request $request)
    {
        $request->validate([
            'principal' => 'required|numeric|min:500|max:50000',
            'tenure_months' => 'required|integer|min:1|max:24',
            'interest_rate' => 'required|numeric|min:1|max:36',
        ]);

        $principal = $request->principal;
        $tenure = $request->tenure_months;
        $annualRate = $request->interest_rate;

        $monthlyRate = ($annualRate / 12) / 100;
        
        if ($monthlyRate == 0) {
            $emi = $principal / $tenure;
        } else {
            $emi = ($principal * $monthlyRate * pow(1 + $monthlyRate, $tenure)) / 
                   (pow(1 + $monthlyRate, $tenure) - 1);
        }

        $totalPayable = $emi * $tenure;
        $totalInterest = $totalPayable - $principal;

        // Generate amortization schedule
        $schedule = [];
        $balance = $principal;

        for ($i = 1; $i <= $tenure; $i++) {
            $interestAmount = $balance * $monthlyRate;
            $principalAmount = $emi - $interestAmount;
            $balance -= $principalAmount;

            $schedule[] = [
                'month' => $i,
                'emi' => round($emi, 2),
                'principal' => round($principalAmount, 2),
                'interest' => round($interestAmount, 2),
                'balance' => max(0, round($balance, 2)),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'principal' => round($principal, 2),
                'tenure_months' => $tenure,
                'interest_rate' => $annualRate,
                'emi' => round($emi, 2),
                'total_payable' => round($totalPayable, 2),
                'total_interest' => round($totalInterest, 2),
                'schedule' => $schedule,
            ],
        ]);
    }
}
