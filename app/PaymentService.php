<?php

namespace App;

use App\Events\PaymentStatusChanged;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\ProcessPaymentNotification;

class PaymentService
{
    /**
     * Process a payment between two users (admin only)
     */
    public function processPayment(User $sender, User $recipient, float $amount, string $description = null): Payment
    {
        return DB::transaction(function () use ($sender, $recipient, $amount, $description) {
            // Only admins can initiate payments
            if (!$sender->isAdmin()) {
                throw new \Exception('Only administrators can initiate payments');
            }

            // Create payment record
            $payment = Payment::create([
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'amount' => $amount,
                'status' => Payment::STATUS_PENDING,
                'description' => $description,
                'transaction_id' => 'TXN_' . uniqid(),
            ]);

            // Simulate payment processing with random result for testing
            $this->simulatePaymentProcessing($payment);

            return $payment;
        });
    }

    /**
     * Simulate payment processing with random results for testing
     */
    private function simulatePaymentProcessing(Payment $payment): void
    {
        // Simulate processing delay
        sleep(1);

        // Random success/failure for testing (80% success rate)
        $isSuccessful = rand(1, 100) <= 80;
        
        $oldStatus = $payment->status;
        $newStatus = $isSuccessful ? Payment::STATUS_SUCCESSFUL : Payment::STATUS_FAILED;

        // Update payment status
        $payment->update([
            'status' => $newStatus,
            'processed_at' => now(),
        ]);

        // If successful, transfer money (admin payments only)
        if ($isSuccessful) {
            // Admin payments: only add to recipient (admin has unlimited funds)
            $payment->recipient->updateBalance($payment->amount);
            $payment->recipient->refresh();
        }

        // Ensure payment has fresh user relationships before dispatching event
        $payment->load(['sender', 'recipient']);

        // Log before dispatching event
        Log::info("About to dispatch PaymentStatusChanged event", [
            'payment_id' => $payment->id,
            'sender_id' => $payment->sender_id,
            'recipient_id' => $payment->recipient_id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'sender_balance' => $payment->sender->balance,
            'recipient_balance' => $payment->recipient->balance,
        ]);

        // Dispatch event for real-time updates
        event(new PaymentStatusChanged($payment, $oldStatus, $newStatus));

        Log::info("PaymentStatusChanged event dispatched successfully", [
            'payment_id' => $payment->id,
            'sender_id' => $payment->sender_id,
            'recipient_id' => $payment->recipient_id,
        ]);

        // Dispatch notification job to Redis queue
        ProcessPaymentNotification::dispatch(
            $payment->id,
            $payment->sender_id,
            $payment->recipient_id,
            $newStatus
        )->onQueue('notifications');

        Log::info("Payment notification job dispatched to queue", [
            'payment_id' => $payment->id,
            'sender_id' => $payment->sender_id,
            'recipient_id' => $payment->recipient_id,
            'status' => $newStatus,
            'queue' => 'notifications',
        ]);

        Log::info("Payment processed", [
            'payment_id' => $payment->id,
            'sender_id' => $payment->sender_id,
            'recipient_id' => $payment->recipient_id,
            'amount' => $payment->amount,
            'status' => $newStatus,
            'success' => $isSuccessful,
            'sender_balance' => $payment->sender->balance,
            'recipient_balance' => $payment->recipient->balance,
        ]);
    }

    /**
     * Get user's latest payment (sent or received)
     */
    public function getUserLatestPayment(User $user): ?Payment
    {
        return $user->sentPayments()
            ->union($user->receivedPayments())
            ->orderBy('created_at', 'desc')
            ->with(['sender', 'recipient'])
            ->first();
    }

    /**
     * Get user payment history (for admin use)
     */
    public function getUserPayments(User $user, int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return $user->sentPayments()
            ->union($user->receivedPayments())
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get user balance
     */
    public function getUserBalance(User $user): float
    {
        return $user->balance;
    }

    /**
     * Get all users for payment selection
     */
    public function getAvailableUsers(): \Illuminate\Database\Eloquent\Collection
    {
        return User::where('is_active', true)
            ->where('id', '!=', auth()->id()) // Exclude current user
            ->get();
    }
}
