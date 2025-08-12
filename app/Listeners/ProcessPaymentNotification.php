<?php

namespace App\Listeners;

use App\Events\PaymentStatusChanged;
use App\Models\Customer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ProcessPaymentNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public $backoff = 10;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(PaymentStatusChanged $event): void
    {
        // Debug: Log that the listener was called
        Log::info('ProcessPaymentNotification listener called', [
            'payment_id' => $event->payment->id,
            'customer_id' => $event->payment->customer_id,
            'status' => $event->newStatus,
        ]);

        try {
            // Get customer information
            $customer = Customer::find($event->payment->customer_id);
            
            if (!$customer) {
                Log::error('Customer not found for payment notification', [
                    'payment_id' => $event->payment->id,
                    'customer_id' => $event->payment->customer_id,
                ]);
                return;
            }

            // Process payment notification based on status
            $this->processNotification($event, $customer);

            // Log successful notification processing
            Log::info('Payment notification processed successfully', [
                'payment_id' => $event->payment->id,
                'customer_id' => $customer->id,
                'status' => $event->newStatus,
                'amount' => $event->payment->amount,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process payment notification', [
                'payment_id' => $event->payment->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Re-throw to trigger job retry
            throw $e;
        }
    }

    /**
     * Process notification based on payment status
     */
    private function processNotification(PaymentStatusChanged $event, Customer $customer): void
    {
        $status = $event->newStatus;
        $amount = $event->payment->amount;
        $customerName = $customer->name;

        switch ($status) {
            case 'successful':
                $this->handleSuccessfulPayment($customer, $amount, $customerName);
                break;
            
            case 'failed':
                $this->handleFailedPayment($customer, $amount, $customerName);
                break;
            
            case 'refunded':
                $this->handleRefundedPayment($customer, $amount, $customerName);
                break;
            
            default:
                Log::info('Payment status change notification', [
                    'status' => $status,
                    'customer' => $customerName,
                    'amount' => $amount,
                ]);
        }
    }

    /**
     * Handle successful payment notification
     */
    private function handleSuccessfulPayment(Customer $customer, float $amount, string $customerName): void
    {
        // Here you could send email, SMS, or other notifications
        Log::info('Payment successful notification sent', [
            'customer' => $customerName,
            'amount' => $amount,
            'new_balance' => $customer->balance,
        ]);

        // Example: Send email notification
        // Mail::to($customer->email)->send(new PaymentSuccessfulMail($customer, $amount));
        
        // Example: Send SMS notification
        // SMS::send($customer->phone, "Payment of $${amount} received successfully. New balance: $${customer->balance}");
    }

    /**
     * Handle failed payment notification
     */
    private function handleFailedPayment(Customer $customer, float $amount, string $customerName): void
    {
        Log::warning('Payment failed notification sent', [
            'customer' => $customerName,
            'amount' => $amount,
        ]);

        // Example: Send failure notification
        // Mail::to($customer->email)->send(new PaymentFailedMail($customer, $amount));
    }

    /**
     * Handle refunded payment notification
     */
    private function handleRefundedPayment(Customer $customer, float $amount, string $customerName): void
    {
        Log::info('Payment refunded notification sent', [
            'customer' => $customerName,
            'amount' => $amount,
            'new_balance' => $customer->balance,
        ]);

        // Example: Send refund notification
        // Mail::to($customer->email)->send(new PaymentRefundedMail($customer, $amount));
    }

    /**
     * Handle a job failure.
     */
    public function failed(PaymentStatusChanged $event, \Throwable $exception): void
    {
        Log::error('Payment notification job failed permanently', [
            'payment_id' => $event->payment->id,
            'customer_id' => $event->payment->customer_id,
            'error' => $exception->getMessage(),
        ]);
    }
}
