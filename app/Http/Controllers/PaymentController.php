<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Payment;
use App\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    /**
     * Get current user's balance and latest transaction
     */
    public function getUserInfo(Request $request): JsonResponse
    {
        $user = auth()->user();
        $balance = $this->paymentService->getUserBalance($user);
        
        // Get only the latest transaction
        $latestPayment = $this->paymentService->getUserLatestPayment($user);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'balance' => $user->balance,
                'balance_formatted' => '$' . number_format($balance, 2),
                'is_admin' => $user->is_admin,
            ],
            'latest_transaction' => $latestPayment ? [
                'id' => $latestPayment->id,
                'transaction_id' => $latestPayment->transaction_id,
                'amount' => $latestPayment->amount,
                'status' => $latestPayment->status,
                'description' => $latestPayment->description,
                'created_at' => $latestPayment->created_at,
                'is_received' => $latestPayment->recipient_id === $user->id,
                'other_party' => $latestPayment->recipient_id === $user->id 
                    ? $latestPayment->sender->name 
                    : $latestPayment->recipient->name,
            ] : null,
        ]);
    }

    /**
     * Get all available users for payments
     */
    public function getAvailableUsers(Request $request): JsonResponse
    {
        $currentUser = auth()->user();
        $users = $this->paymentService->getAvailableUsers();

        return response()->json([
            'users' => $users->map(function ($user) use ($currentUser) {
                $userData = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ];

                // If current user is admin, show additional information
                if ($currentUser->isAdmin()) {
                    $userData['balance'] = $user->balance;
                    $userData['balance_formatted'] = '$' . number_format($user->balance, 2);
                    $userData['is_admin'] = $user->is_admin;
                    $userData['is_active'] = $user->is_active;
                }

                return $userData;
            }),
        ]);
    }

    /**
     * Process a payment to another user (admin only)
     */
    public function processPayment(Request $request): JsonResponse
    {
        $sender = auth()->user();
        
        // Only admins can initiate payments
        if (!$sender->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized. Only administrators can initiate payments.',
            ], 403);
        }

        // Backward compatibility: accept both recipient_id and customer_id
        $recipientId = $request->input('recipient_id') ?? $request->input('customer_id');
        
        // Log what we received for debugging
        \Log::info('Admin payment request received', [
            'all_inputs' => $request->all(),
            'recipient_id' => $request->input('recipient_id'),
            'customer_id' => $request->input('customer_id'),
            'resolved_recipient_id' => $recipientId,
            'admin_id' => $sender->id,
            'admin_name' => $sender->name,
        ]);
        
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ]);

        // Custom validation for recipient_id
        if (!$recipientId) {
            return response()->json([
                'errors' => [
                    'recipient_id' => ['The recipient id field is required.'],
                    'customer_id' => ['The customer id field is required.'],
                ]
            ], 422);
        }

        if (!User::find($recipientId)) {
            return response()->json([
                'errors' => [
                    'recipient_id' => ['The selected recipient id is invalid.'],
                    'customer_id' => ['The selected customer id field is invalid.'],
                ]
            ], 422);
        }

        $recipient = User::findOrFail($recipientId);
        
        try {
            $payment = $this->paymentService->processPayment(
                $sender,
                $recipient,
                $request->amount,
                $request->description
            );

            return response()->json([
                'message' => 'Admin payment initiated successfully',
                'payment' => [
                    'id' => $payment->id,
                    'transaction_id' => $payment->transaction_id,
                    'amount' => $payment->amount,
                    'status' => $payment->status,
                    'recipient_name' => $recipient->name,
                    'admin_name' => $sender->name,
                    'is_admin_payment' => true,
                    'created_at' => $payment->created_at,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Payment processing failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus(string $paymentId): JsonResponse
    {
        $payment = Payment::with(['sender', 'recipient'])->findOrFail($paymentId);

        return response()->json([
            'payment' => [
                'id' => $payment->id,
                'transaction_id' => $payment->transaction_id,
                'amount' => $payment->amount,
                'status' => $payment->status,
                'description' => $payment->description,
                'processed_at' => $payment->processed_at,
                'created_at' => $payment->created_at,
                'sender' => [
                    'id' => $payment->sender->id,
                    'name' => $payment->sender->name,
                    'balance' => $payment->sender->balance,
                ],
                'recipient' => [
                    'id' => $payment->recipient->id,
                    'name' => $payment->recipient->name,
                    'balance' => $payment->recipient->balance,
                ],
            ],
        ]);
    }

    /**
     * Get all users' balances (admin only)
     */
    public function getAllUsersBalances(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        if (!$user->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
            ], 403);
        }

        $users = User::where('is_active', true)
            ->select('id', 'name', 'email', 'balance', 'is_admin')
            ->orderBy('name')
            ->get();

        return response()->json([
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'balance' => $balance,
                    'is_admin' => $user->is_admin,
                    'balance_formatted' => '$' . number_format($user->balance, 2),
                ];
            }),
        ]);
    }

    /**
     * Get user's payment history (admin only)
     */
    public function getUserPaymentHistory(Request $request, int $userId): JsonResponse
    {
        $admin = auth()->user();
        
        if (!$admin->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
            ], 403);
        }

        $user = User::findOrFail($userId);
        $payments = $this->paymentService->getUserPayments($user, 20);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'balance' => $user->balance,
                'balance_formatted' => '$' . number_format($user->balance, 2),
            ],
            'payments' => $payments->map(function ($payment) {
                return [
                    'id' => $payment->id,
                    'transaction_id' => $payment->transaction_id,
                    'amount' => $payment->amount,
                    'status' => $payment->status,
                    'description' => $payment->description,
                    'created_at' => $payment->created_at,
                    'sender_name' => $payment->sender->name,
                    'recipient_name' => $payment->recipient->name,
                    'is_admin_payment' => $payment->sender->isAdmin(),
                ];
            }),
        ]);
    }
}
