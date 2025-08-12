<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestPaymentEvent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-payment-event';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the PaymentStatusChanged event and listener';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Testing PaymentStatusChanged event dispatch...');

        try {
            // Create a test payment
            $customer = \App\Models\Customer::first();
            if (!$customer) {
                $this->error('No customers found. Please run the seeder first.');
                return 1;
            }

            $payment = \App\Models\Payment::create([
                'customer_id' => $customer->id,
                'amount' => 100.00,
                'status' => 'pending',
                'transaction_id' => 'TEST_' . uniqid(),
            ]);

            $this->info("Created test payment: {$payment->id}");

            // Dispatch the event
            $this->info('Dispatching PaymentStatusChanged event...');
            event(new \App\Events\PaymentStatusChanged($payment, 'pending', 'successful'));

            $this->info('Event dispatched successfully!');
            $this->info("Check the logs for broadcasting information.");
            $this->info("Event should be broadcast on channel: customer.{$customer->id}");

            // Clean up
            $payment->delete();
            $this->info('Test payment cleaned up.');

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
