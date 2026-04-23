<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatController extends Controller
{
    private $openAiApiKey;
    private $openAiApiUrl = 'https://api.openai.com/v1/chat/completions';

    public function __construct()
    {
        $this->openAiApiKey = env('OPENAI_API_KEY');
    }

    public function sendMessage(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $userMessage = $request->message;

        // Try OpenAI API if key is available
        if ($this->openAiApiKey) {
            try {
                $response = $this->getOpenAiResponse($userMessage);
            } catch (\Exception $e) {
                $response = $this->getRuleBasedResponse($userMessage);
            }
        } else {
            $response = $this->getRuleBasedResponse($userMessage);
        }

        // Save chat message
        ChatMessage::create([
            'user_id' => $user->id,
            'message' => $userMessage,
            'response' => $response,
            'type' => 'user',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'message' => $userMessage,
                'response' => $response,
            ],
        ]);
    }

    public function getChatHistory(Request $request)
    {
        $user = $request->user();
        $messages = ChatMessage::where('user_id', $user->id)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $messages,
        ]);
    }

    private function getOpenAiResponse($message)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->openAiApiKey,
            'Content-Type' => 'application/json',
        ])->post($this->openAiApiUrl, [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a helpful loan assistant for Credigo, an AI-powered loan approval platform. 
                    You help users with questions about:
                    - Loan eligibility and requirements
                    - EMI calculations and repayment
                    - KYC verification process
                    - Loan application status
                    - Interest rates and fees
                    - Credit scores
                    Keep responses concise, helpful, and professional. Maximum 3-4 sentences.',
                ],
                [
                    'role' => 'user',
                    'content' => $message,
                ],
            ],
            'max_tokens' => 150,
            'temperature' => 0.7,
        ]);

        if ($response->successful()) {
            $data = $response->json();
            return $data['choices'][0]['message']['content'] ?? $this->getRuleBasedResponse($message);
        }

        return $this->getRuleBasedResponse($message);
    }

    private function getRuleBasedResponse($message)
    {
        $message = strtolower($message);

        // Loan eligibility responses
        if (strpos($message, 'eligible') !== false || strpos($message, 'qualify') !== false) {
            return 'To be eligible for a Credigo loan: 1) Complete KYC verification with Aadhaar & PAN, 2) Have a credit score of 500+, 3) Be 18+ years old. Eligible users can borrow ₹500 to ₹50,000 based on their credit score. Check your eligibility in the app!';
        }

        // EMI related responses
        if (strpos($message, 'emi') !== false || strpos($message, 'installment') !== false) {
            return 'Your EMI depends on the loan amount, tenure, and interest rate. Use our EMI Calculator to see exact monthly payments. Typically, loans range from 1-24 months at 12% annual interest. Early repayment is allowed without penalties!';
        }

        // KYC related responses
        if (strpos($message, 'kyc') !== false || strpos($message, 'verify') !== false || strpos($message, 'aadhaar') !== false || strpos($message, 'pan') !== false) {
            return 'KYC verification requires: Aadhaar card (front & back), PAN card, and optionally salary slip. Upload documents in the KYC section. Approval usually takes 24-48 hours. Once approved, you can apply for instant loans!';
        }

        // Interest rate responses
        if (strpos($message, 'interest') !== false || strpos($message, 'rate') !== false) {
            return 'Credigo charges a flat 12% annual interest rate on all loans. No hidden charges! Late payments incur 1% per day late fee (max ₹500). Early repayment is always welcome with no penalties.';
        }

        // Application status responses
        if (strpos($message, 'status') !== false || strpos($message, 'application') !== false || strpos($message, 'approved') !== false) {
            return 'Check your loan status in the Loans section. Most decisions are instant thanks to our AI engine. If under review, it typically takes 2-4 hours. You\'ll receive SMS and email notifications for any updates.';
        }

        // Credit score responses
        if (strpos($message, 'credit score') !== false || strpos($message, 'cibil') !== false) {
            return 'Your Credigo Credit Score ranges from 300-900. Higher scores get larger loan amounts (up to ₹50,000) and better terms. Improve your score by: 1) Repaying EMIs on time, 2) Completing loans successfully. Each on-time payment increases your score!';
        }

        // Loan amount responses
        if (strpos($message, 'amount') !== false || strpos($message, 'how much') !== false || strpos($message, 'maximum') !== false) {
            return 'Credigo offers loans from ₹500 to ₹50,000 based on your credit score: 800+ = ₹50,000, 700-799 = ₹40,000, 600-699 = ₹30,000, 500-599 = ₹20,000, Below 500 = ₹500-5,000. Build your score to unlock higher amounts!';
        }

        // Repayment responses
        if (strpos($message, 'repay') !== false || strpos($message, 'pay') !== false || strpos($message, 'payment') !== false) {
            return 'Repay EMIs easily through your Credigo wallet. We auto-deduct on due dates or you can pay manually. Late fees apply after 3 days of delay. Set up autopay to never miss a due date and boost your credit score!';
        }

        // Default greeting
        return 'Hi! I\'m your Credigo Loan Assistant. I can help you with loan eligibility, EMI calculations, KYC verification, interest rates, application status, and credit scores. What would you like to know?';
    }
}
