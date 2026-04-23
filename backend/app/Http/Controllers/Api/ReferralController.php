<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReferralController extends Controller
{
    public function getReferralCode(Request $request)
    {
        $user = $request->user();

        // Generate referral code if not exists
        $referralCode = 'CRED' . strtoupper(substr($user->name, 0, 3)) . $user->id;

        return response()->json([
            'status' => 'success',
            'data' => [
                'referral_code' => $referralCode,
                'referral_link' => url('/register?ref=' . $referralCode),
                'bonus_per_referral' => 50,
            ],
        ]);
    }

    public function getReferrals(Request $request)
    {
        $user = $request->user();

        $referrals = Referral::where('referrer_id', $user->id)
            ->with('referee:id,name,created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalEarned = $referrals->sum('bonus_amount');
        $totalClaimed = $referrals->where('is_claimed', true)->sum('bonus_amount');
        $pendingClaims = $referrals->where('is_claimed', false)->sum('bonus_amount');

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_referrals' => $referrals->count(),
                'total_earned' => $totalEarned,
                'total_claimed' => $totalClaimed,
                'pending_claims' => $pendingClaims,
                'referrals' => $referrals,
            ],
        ]);
    }

    public function claimBonus(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'referral_id' => 'required|exists:referrals,id',
        ]);

        $referral = Referral::where('id', $request->referral_id)
            ->where('referrer_id', $user->id)
            ->where('is_claimed', false)
            ->first();

        if (!$referral) {
            return response()->json([
                'status' => 'error',
                'message' => 'Referral not found or already claimed',
            ], 404);
        }

        // Credit bonus to wallet
        $wallet = Wallet::where('user_id', $user->id)->first();
        if ($wallet) {
            $wallet->increment('balance', $referral->bonus_amount);
        }

        $referral->update([
            'is_claimed' => true,
            'claimed_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Bonus of ₹' . $referral->bonus_amount . ' credited to your wallet',
            'data' => $referral,
        ]);
    }
}
