<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LoanController extends Controller
{
    private $mlApiUrl = 'http://localhost:5000/predict';

    public function apply(Request $request)
    {
        $user = $request->user();

        // Check if KYC is approved
        if (!$user->is_verified || !$user->kycDocuments || $user->kycDocuments->status !== 'approved') {
            return response()->json([
                'status' => 'error',
                'message' => 'KYC verification required before applying for loan',
            ], 403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:500|max:50000',
            'tenure_months' => 'required|integer|min:1|max:24',
            'employment_type' => 'required|in:salaried,self_employed,student,unemployed',
            'monthly_income' => 'required|numeric|min:0',
            'education' => 'required|in:high_school,graduate,post_graduate,other',
            'monthly_expenses' => 'required|numeric|min:0',
            'has_existing_loans' => 'boolean',
            'purpose' => 'nullable|string|max:500',
        ]);

        // Calculate EMI
        $interestRate = 12; // Annual interest rate
        $emiData = $this->calculateEMI(
            $request->amount,
            $request->tenure_months,
            $interestRate
        );

        // Call ML API for prediction
        $mlResponse = $this->getMLPrediction($request, $user);

        // Create loan application
        $loan = Loan::create([
            'user_id' => $user->id,
            'amount' => $request->amount,
            'tenure_months' => $request->tenure_months,
            'interest_rate' => $interestRate,
            'emi_amount' => $emiData['emi'],
            'total_payable' => $emiData['total_payable'],
            'total_paid' => 0,
            'status' => $mlResponse['approved'] ? 'approved' : 'rejected',
            'risk_score' => $mlResponse['risk_score'],
            'rejection_reason' => $mlResponse['approved'] ? null : $mlResponse['reason'],
            'employment_type' => $request->employment_type,
            'monthly_income' => $request->monthly_income,
            'education' => $request->education,
            'monthly_expenses' => $request->monthly_expenses,
            'has_existing_loans' => $request->has_existing_loans ?? false,
            'purpose' => $request->purpose,
            'approved_at' => $mlResponse['approved'] ? now() : null,
        ]);

        // If approved, disburse loan
        if ($mlResponse['approved']) {
            $this->disburseLoan($loan);
            $this->generateRepaymentSchedule($loan);
            $this->updateCreditScore($user, $mlResponse['risk_score']);
        }

        return response()->json([
            'status' => 'success',
            'message' => $mlResponse['approved'] ? 'Loan approved and disbursed' : 'Loan application rejected',
            'data' => [
                'loan' => $loan,
                'prediction' => $mlResponse,
                'emi_details' => $emiData,
            ],
        ]);
    }

    public function getLoans(Request $request)
    {
        $user = $request->user();
        $loans = Loan::where('user_id', $user->id)
            ->with('repayments')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $loans,
        ]);
    }

    public function getLoanDetails(Request $request, $id)
    {
        $user = $request->user();
        $loan = Loan::where('user_id', $user->id)
            ->with('repayments', 'transactions')
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $loan,
        ]);
    }

    public function checkEligibility(Request $request)
    {
        $user = $request->user();

        // Basic eligibility checks
        $eligibility = [
            'kyc_verified' => $user->is_verified && $user->kycDocuments && $user->kycDocuments->status === 'approved',
            'credit_score' => $user->credit_score,
            'min_credit_score' => 500,
            'max_loan_amount' => $this->getMaxLoanAmount($user->credit_score),
            'existing_loans_count' => Loan::where('user_id', $user->id)
                ->whereNotIn('status', ['completed', 'rejected'])
                ->count(),
            'is_eligible' => false,
        ];

        $eligibility['is_eligible'] = $eligibility['kyc_verified'] && 
            $user->credit_score >= $eligibility['min_credit_score'] &&
            $eligibility['existing_loans_count'] < 3;

        return response()->json([
            'status' => 'success',
            'data' => $eligibility,
        ]);
    }

    public function adminGetLoans(Request $request)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $loans = Loan::with('user')
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $loans,
        ]);
    }

    public function adminUpdateLoanStatus(Request $request, $id)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected,disbursed,completed',
            'remarks' => 'nullable|string',
        ]);

        $loan = Loan::findOrFail($id);

        $updateData = ['status' => $request->status];

        if ($request->status === 'approved') {
            $updateData['approved_at'] = now();
        } elseif ($request->status === 'disbursed') {
            $updateData['disbursed_at'] = now();
            $this->disburseLoan($loan);
            $this->generateRepaymentSchedule($loan);
        } elseif ($request->status === 'completed') {
            $updateData['completed_at'] = now();
        }

        if ($request->remarks) {
            $updateData['rejection_reason'] = $request->remarks;
        }

        $loan->update($updateData);

        return response()->json([
            'status' => 'success',
            'message' => 'Loan status updated successfully',
            'data' => $loan,
        ]);
    }

    private function calculateEMI($principal, $tenure, $annualRate)
    {
        $monthlyRate = ($annualRate / 12) / 100;
        
        if ($monthlyRate == 0) {
            $emi = $principal / $tenure;
        } else {
            $emi = ($principal * $monthlyRate * pow(1 + $monthlyRate, $tenure)) / 
                   (pow(1 + $monthlyRate, $tenure) - 1);
        }

        $totalPayable = $emi * $tenure;
        $totalInterest = $totalPayable - $principal;

        return [
            'emi' => round($emi, 2),
            'total_payable' => round($totalPayable, 2),
            'total_interest' => round($totalInterest, 2),
            'principal' => $principal,
            'tenure_months' => $tenure,
            'interest_rate' => $annualRate,
        ];
    }

    private function getMLPrediction($request, $user)
    {
        try {
            $response = Http::timeout(5)->post($this->mlApiUrl, [
                'monthly_income' => $request->monthly_income,
                'monthly_expenses' => $request->monthly_expenses,
                'loan_amount' => $request->amount,
                'tenure_months' => $request->tenure_months,
                'employment_type' => $request->employment_type,
                'education' => $request->education,
                'has_existing_loans' => $request->has_existing_loans ?? false,
                'credit_score' => $user->credit_score,
            ]);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            // If ML API fails, use fallback logic
            return $this->fallbackPrediction($request, $user);
        }

        return $this->fallbackPrediction($request, $user);
    }

    private function fallbackPrediction($request, $user)
    {
        $riskScore = 50;
        $reasons = [];

        // Income to loan ratio
        $incomeToLoanRatio = $request->monthly_income / $request->amount;
        if ($incomeToLoanRatio < 0.5) {
            $riskScore += 20;
            $reasons[] = 'low income relative to loan amount';
        }

        // Expense ratio
        $expenseRatio = $request->monthly_expenses / $request->monthly_income;
        if ($expenseRatio > 0.7) {
            $riskScore += 15;
            $reasons[] = 'high monthly expenses';
        }

        // Credit score
        if ($user->credit_score < 500) {
            $riskScore += 25;
            $reasons[] = 'low credit score';
        } elseif ($user->credit_score > 700) {
            $riskScore -= 15;
        }

        // Employment type
        if ($request->employment_type === 'unemployed') {
            $riskScore += 30;
            $reasons[] = 'unemployed status';
        } elseif ($request->employment_type === 'salaried') {
            $riskScore -= 10;
        }

        // Existing loans
        if ($request->has_existing_loans) {
            $riskScore += 10;
            $reasons[] = 'existing loans';
        }

        // Clamp risk score
        $riskScore = max(0, min(100, $riskScore));

        // Approve if risk score is low enough
        $approved = $riskScore <= 60;

        return [
            'approved' => $approved,
            'risk_score' => $riskScore,
             `'reasons' => $reasons ? implode(', ', $reasons) : 'High risk profile',` 
    }

    private function disburseLoan($loan)
    {
        $wallet = Wallet::where('user_id', $loan->user_id)->first();
        
        if ($wallet) {
            $wallet->increment('balance', $loan->amount);
            $wallet->increment('total_loaned', $loan->amount);
        }

        // Create transaction record
        Transaction::create([
            'user_id' => $loan->user_id,
            'loan_id' => $loan->id,
            'type' => 'loan_disbursement',
            'amount' => $loan->amount,
            'transaction_id' => 'DISB-' . Str::random(12),
            'description' => 'Loan amount disbursed to wallet',
            'status' => 'completed',
        ]);

        $loan->update(['status' => 'disbursed', 'disbursed_at' => now()]);
    }

    private function generateRepaymentSchedule($loan)
    {
        $monthlyRate = ($loan->interest_rate / 12) / 100;
        $emi = $loan->emi_amount;
        $balance = $loan->amount;

        for ($i = 1; $i <= $loan->tenure_months; $i++) {
            $interestAmount = $balance * $monthlyRate;
            $principalAmount = $emi - $interestAmount;
            $balance -= $principalAmount;

            Repayment::create([
                'loan_id' => $loan->id,
                'user_id' => $loan->user_id,
                'emi_number' => $i,
                'emi_amount' => round($emi, 2),
                'principal_amount' => round($principalAmount, 2),
                'interest_amount' => round($interestAmount, 2),
                'late_fee' => 0,
                'due_date' => now()->addMonths($i),
                'status' => 'pending',
                'amount_paid' => 0,
            ]);
        }
    }

    private function updateCreditScore($user, $riskScore)
    {
        // Adjust credit score based on loan approval
        if ($riskScore <= 40) {
            $user->increment('credit_score', min(50, 900 - $user->credit_score));
        } elseif ($riskScore <= 60) {
            $user->increment('credit_score', min(20, 900 - $user->credit_score));
        }
    }

    private function getMaxLoanAmount($creditScore)
    {
        if ($creditScore >= 800) return 50000;
        if ($creditScore >= 700) return 40000;
        if ($creditScore >= 600) return 30000;
        if ($creditScore >= 500) return 20000;
        return 500;
    }
}
