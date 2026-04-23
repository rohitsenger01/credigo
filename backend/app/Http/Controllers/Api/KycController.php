<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class KycController extends Controller
{
    public function submitKyc(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'aadhaar_number' => 'required|string|size:12',
            'aadhaar_front' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'aadhaar_back' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'pan_number' => 'required|string|size:10',
            'pan_card' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'salary_slip' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Store files securely
        $aadhaarFrontPath = $request->file('aadhaar_front')->store('kyc/' . $user->id, 'private');
        $aadhaarBackPath = $request->file('aadhaar_back')->store('kyc/' . $user->id, 'private');
        $panPath = $request->file('pan_card')->store('kyc/' . $user->id, 'private');
        
        $salarySlipPath = null;
        if ($request->hasFile('salary_slip')) {
            $salarySlipPath = $request->file('salary_slip')->store('kyc/' . $user->id, 'private');
        }

        // Update or create KYC record
        $kyc = KycDocument::updateOrCreate(
            ['user_id' => $user->id],
            [
                'aadhaar_number' => $request->aadhaar_number,
                'aadhaar_front_path' => $aadhaarFrontPath,
                'aadhaar_back_path' => $aadhaarBackPath,
                'pan_number' => $request->pan_number,
                'pan_path' => $panPath,
                'salary_slip_path' => $salarySlipPath,
                'status' => 'pending',
                'admin_remarks' => null,
                'verified_at' => null,
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'KYC documents submitted successfully',
            'data' => $kyc,
        ]);
    }

    public function getKycStatus(Request $request)
    {
        $user = $request->user();
        $kyc = KycDocument::where('user_id', $user->id)->first();

        if (!$kyc) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'status' => 'not_submitted',
                    'message' => 'KYC documents not submitted yet',
                ],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $kyc,
        ]);
    }

    public function adminReviewKyc(Request $request, $id)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'remarks' => 'required_if:status,rejected|string',
        ]);

        $kyc = KycDocument::findOrFail($id);

        $kyc->update([
            'status' => $request->status,
            'admin_remarks' => $request->remarks,
            'verified_at' => $request->status === 'approved' ? now() : null,
        ]);

        // Update user verification status
        if ($request->status === 'approved') {
            $kyc->user->update(['is_verified' => true]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'KYC status updated successfully',
            'data' => $kyc,
        ]);
    }

    public function adminGetPendingKyc(Request $request)
    {
        $admin = $request->user();

        if (!$admin->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized access',
            ], 403);
        }

        $kycDocs = KycDocument::with('user')
            ->where('status', 'pending')
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => $kycDocs,
        ]);
    }
}
