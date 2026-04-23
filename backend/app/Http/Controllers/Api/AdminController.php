<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $stats = [
            'total_users' => User::where('role', 'user')->count(),
            'verified_users' => User::where('role', 'user')->where('is_verified', true)->count(),
            'pending_kyc' => \App\Models\KycDocument::where('status', 'pending')->count(),
            
            'total_loans' => Loan::count(),
            'total_loan_amount' => Loan::sum('amount'),
            'pending_loans' => Loan::where('status', 'pending')->count(),
            'approved_loans' => Loan::where('status', 'approved')->count(),
            'disbursed_loans' => Loan::where('status', 'disbursed')->count(),
            'completed_loans' => Loan::where('status', 'completed')->count(),
            'rejected_loans' => Loan::where('status', 'rejected')->count(),
            'defaulted_loans' => Loan::where('status', 'defaulted')->count(),
            
            'total_transactions' => Transaction::count(),
            'total_transaction_amount' => Transaction::where('status', 'completed')->sum('amount'),
            
            'approval_rate' => $this->calculateApprovalRate(),
            'default_risk' => $this->calculateDefaultRisk(),
            
            'monthly_stats' => $this->getMonthlyStats(),
        ];

        return response()->json([
            'status' => 'success',
            'data' => $stats,
        ]);
    }

    public function getUsers(Request $request)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $users = User::where('role', 'user')
            ->with(['kycDocuments', 'wallet'])
            ->when($request->search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                      ->orWhere('email', 'like', "%$search%")
                      ->orWhere('phone', 'like', "%$search%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $users,
        ]);
    }

    public function getUserDetails(Request $request, $id)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $user = User::where('role', 'user')
            ->with(['kycDocuments', 'wallet', 'loans.repayments', 'transactions'])
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $user,
        ]);
    }

    public function fraudDetectionReport(Request $request)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        // Identify potential fraud cases
        $fraudIndicators = [];

        // Multiple loans in short period
        $rapidLoanUsers = User::whereHas('loans', function ($query) {
            $query->where('created_at', '>=', now()->subDays(30));
        })
        ->withCount(['loans' => function ($query) {
            $query->where('created_at', '>=', now()->subDays(30));
        }])
        ->having('loans_count', '>', 2)
        ->get();

        foreach ($rapidLoanUsers as $user) {
            $fraudIndicators[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'type' => 'rapid_loan_applications',
                'description' => 'Applied for ' . $user->loans_count . ' loans in last 30 days',
                'severity' => 'medium',
            ];
        }

        // High rejection rate users
        $highRejectionUsers = User::whereHas('loans', function ($query) {
            $query->where('status', 'rejected');
        })
        ->withCount(['loans' => function ($query) {
            $query->where('status', 'rejected');
        }])
        ->having('loans_count', '>', 3)
        ->get();

        foreach ($highRejectionUsers as $user) {
            $fraudIndicators[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'type' => 'high_rejection_rate',
                'description' => 'Has ' . $user->loans_count . ' rejected loan applications',
                'severity' => 'low',
            ];
        }

        // Large loan requests with low credit score
        $suspiciousLoans = Loan::whereHas('user', function ($query) {
            $query->where('credit_score', '<', 400);
        })
        ->where('amount', '>', 20000)
        ->with('user')
        ->get();

        foreach ($suspiciousLoans as $loan) {
            $fraudIndicators[] = [
                'user_id' => $loan->user_id,
                'user_name' => $loan->user->name,
                'type' => 'high_risk_large_loan',
                'description' => 'Applied for ₹' . $loan->amount . ' with credit score ' . $loan->user->credit_score,
                'severity' => 'high',
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_flags' => count($fraudIndicators),
                'high_severity' => count(array_filter($fraudIndicators, fn($f) => $f['severity'] === 'high')),
                'medium_severity' => count(array_filter($fraudIndicators, fn($f) => $f['severity'] === 'medium')),
                'low_severity' => count(array_filter($fraudIndicators, fn($f) => $f['severity'] === 'low')),
                'indicators' => $fraudIndicators,
            ],
        ]);
    }

    private function calculateApprovalRate()
    {
        $total = Loan::count();
        if ($total == 0) return 0;
        
        $approved = Loan::whereIn('status', ['approved', 'disbursed', 'completed'])->count();
        return round(($approved / $total) * 100, 2);
    }

    private function calculateDefaultRisk()
    {
        $total = Loan::whereIn('status', ['disbursed', 'completed', 'defaulted'])->count();
        if ($total == 0) return 0;
        
        $defaulted = Loan::where('status', 'defaulted')->count();
        return round(($defaulted / $total) * 100, 2);
    }

    private function getMonthlyStats()
    {
        return DB::table('loans')
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();
    }
}
