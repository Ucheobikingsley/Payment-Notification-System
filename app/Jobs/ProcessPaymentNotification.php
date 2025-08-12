<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPaymentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 30;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $paymentId,
        public int $senderId,
        public int $recipientId,
        public string $status
    ) {}

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            Log::info('ProcessPaymentNotification job started', [
                'payment_id' => $this->paymentId,
                'sender_id' => $this->senderId,
                'recipient_id' => $this->recipientId,
                'status' => $this->status,
            ]);

            // Get the payment and users
            $payment = Payment::with(['sender', 'recipient'])->find($this->paymentId);
            $sender = User::find($this->senderId);
            $recipient = User::find($this->recipientId);

            if (!$payment || !$sender || !$recipient) {
                Log::error('Payment or users not found', [
                    'payment_id' => $this->paymentId,
                    'sender_id' => $this->senderId,
                    'recipient_id' => $this->recipientId,
                ]);
                return;
            }

            // Process the notification based on status
            switch ($this->status) {
                case 'successful':
                    $notificationService->sendPaymentSuccessNotification($payment, $sender, $recipient);
                    break;
                case 'failed':
                    $notificationService->sendPaymentFailureNotification($payment, $sender, $recipient);
                    break;
                case 'refunded':
                    $notificationService->sendPaymentRefundNotification($payment, $sender, $recipient);
                    break;
                default:
                    Log::warning('Unknown payment status', ['status' => $this->status]);
            }

            Log::info('ProcessPaymentNotification job completed successfully', [
                'payment_id' => $this->paymentId,
                'sender_id' => $this->senderId,
                'recipient_id' => $this->recipientId,
                'status' => $this->status,
            ]);

        } catch (\Exception $e) {
            Log::error('ProcessPaymentNotification job failed', [
                'payment_id' => $this->paymentId,
                'sender_id' => $this->senderId,
                'recipient_id' => $this->recipientId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessPaymentNotification job failed permanently', [
            'payment_id' => $this->paymentId,
            'sender_id' => $this->senderId,
            'recipient_id' => $this->recipientId,
            'status' => $this->status,
            'error' => $exception->getMessage(),
        ]);

        // Here you could add:
        // - Alert administrators
        // - Create support tickets
        // - Send fallback notifications
    }
}
