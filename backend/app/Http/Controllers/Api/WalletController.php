<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Repayment;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function getBalance(Request $request)
    {
        $user = $request->user();
        $wallet = Wallet::where('user_id', $user->id)->first();

        if (!$wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'total_loaned' => 0,
                'total_repaid' => 0,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $wallet,
        ]);
    }

    public function getTransactions(Request $request)
    {
        $user = $request->user();
        $transactions = Transaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $transactions,
        ]);
    }

    public function payEmi(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'repayment_id' => 'required|exists:repayments,id',
            'amount' => 'required|numeric|min:1',
        ]);

        $repayment = Repayment::where('id', $request->repayment_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($repayment->status === 'paid') {
            return response()->json([
                'status' => 'error',
                'message' => 'EMI already paid',
            ], 400);
        }

        $wallet = Wallet::where('user_id', $user->id)->first();

        if (!$wallet || $wallet->balance < $request->amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient wallet balance',
            ], 400);
        }

        // Calculate late fee if overdue
        $lateFee = 0;
        if (now()->gt($repayment->due_date) && $repayment->status === 'pending') {
            $daysOverdue = now()->diffInDays($repayment->due_date);
            $lateFee = min($repayment->emi_amount * 0.01 * $daysOverdue, 500); // Max late fee ₹500
        }

        $totalPayable = $repayment->emi_amount + $lateFee;

        if ($request->amount < $totalPayable) {
            return response()->json([
                'status' => 'error',
                'message' => 'Amount less than total payable (EMI + late fee)',
                'data' => [
                    'emi_amount' => $repayment->emi_amount,
                    'late_fee' => $lateFee,
                    'total_payable' => $totalPayable,
                ],
            ], 400);
        }

        // Deduct from wallet
        $wallet->decrement('balance', $totalPayable);
        $wallet->increment('total_repaid', $repayment->principal_amount);

        // Update repayment
        $repayment->update([
            'status' => 'paid',
            'paid_date' => now(),
            'amount_paid' => $totalPayable,
            'late_fee' => $lateFee,
        ]);

        // Create transaction
        Transaction::create([
            'user_id' => $user->id,
            'loan_id' => $repayment->loan_id,
            'type' => 'emi_payment',
            'amount' => $totalPayable,
            'transaction_id' => 'EMI-' . Str::random(12),
            'description' => 'EMI payment for loan #' . $repayment->loan_id,
            'status' => 'completed',
        ]);

        // Check if loan is fully repaid
        $loan = $repayment->loan;
        $pendingRepayments = $loan->repayments()->where('status', '!=', 'paid')->count();
        
        if ($pendingRepayments === 0) {
            $loan->update(['status' => 'completed', 'completed_at' => now()]);
            
            // Improve credit score on successful loan completion
            $user->increment('credit_score', min(50, 900 - $user->credit_score));
        } else {
            $loan->increment('total_paid', $repayment->principal_amount);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'EMI paid successfully',
            'data' => $repayment,
        ]);
    }

    public function getEmiSchedule(Request $request)
    {
        $user = $request->user();
        $repayments = Repayment::where('user_id', $user->id)
            ->with('loan')
            ->orderBy('due_date', 'asc')
            ->get();

        $grouped = $repayments->groupBy('loan_id');

        return response()->json([
            'status' => 'success',
            'data' => $grouped,
        ]);
    }

    public function getOverdueEmis(Request $request)
    {
        $user = $request->user();
        $overdueEmis = Repayment::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('due_date', '<', now())
            ->with('loan')
            ->get();

        // Calculate late fees
        $overdueEmis->each(function ($emi) {
            $daysOverdue = now()->diffInDays($emi->due_date);
            $emi->calculated_late_fee = min($emi->emi_amount * 0.01 * $daysOverdue, 500);
            $emi->days_overdue = $daysOverdue;
        });

        return response()->json([
            'status' => 'success',
            'data' => $overdueEmis,
        ]);
    }
}
