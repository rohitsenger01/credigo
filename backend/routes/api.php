<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\EmiCalculatorController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

// EMI Calculator (Public)
Route::post('/calculate-emi', [EmiCalculatorController::class, 'calculate']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    // KYC
    Route::post('/kyc/submit', [KycController::class, 'submitKyc']);
    Route::get('/kyc/status', [KycController::class, 'getKycStatus']);

    // Loans
    Route::post('/loans/apply', [LoanController::class, 'apply']);
    Route::get('/loans', [LoanController::class, 'getLoans']);
    Route::get('/loans/{id}', [LoanController::class, 'getLoanDetails']);
    Route::get('/loans/eligibility/check', [LoanController::class, 'checkEligibility']);

    // Wallet & Repayments
    Route::get('/wallet/balance', [WalletController::class, 'getBalance']);
    Route::get('/wallet/transactions', [WalletController::class, 'getTransactions']);
    Route::post('/wallet/pay-emi', [WalletController::class, 'payEmi']);
    Route::get('/wallet/emi-schedule', [WalletController::class, 'getEmiSchedule']);
    Route::get('/wallet/overdue-emis', [WalletController::class, 'getOverdueEmis']);

    // Chat
    Route::post('/chat/send', [ChatController::class, 'sendMessage']);
    Route::get('/chat/history', [ChatController::class, 'getChatHistory']);

    // Referral
    Route::get('/referral/code', [ReferralController::class, 'getReferralCode']);
    Route::get('/referrals', [ReferralController::class, 'getReferrals']);
    Route::post('/referral/claim', [ReferralController::class, 'claimBonus']);

    // Admin Routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::get('/users/{id}', [AdminController::class, 'getUserDetails']);
        
        // KYC Admin
        Route::get('/kyc/pending', [KycController::class, 'adminGetPendingKyc']);
        Route::put('/kyc/{id}/review', [KycController::class, 'adminReviewKyc']);
        
        // Loan Admin
        Route::get('/loans', [LoanController::class, 'adminGetLoans']);
        Route::put('/loans/{id}/status', [LoanController::class, 'adminUpdateLoanStatus']);
        
        // Fraud Detection
        Route::get('/fraud-report', [AdminController::class, 'fraudDetectionReport']);
    });
});
