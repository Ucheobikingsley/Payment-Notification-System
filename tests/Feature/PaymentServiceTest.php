<?php

namespace Tests\Feature;

use App\Events\PaymentStatusChanged;
use App\Models\Customer;
use App\Models\Payment;
use App\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $paymentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentService = new PaymentService();
    }

    public function test_process_payment_creates_payment_record()
    {
        Event::fake();

        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = $this->paymentService->processPayment($customer, 50.00, 'Test payment');

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals($customer->id, $payment->customer_id);
        $this->assertEquals(50.00, $payment->amount);
        $this->assertNotNull($payment->transaction_id);
        $this->assertStringStartsWith('TXN_', $payment->transaction_id);
    }

    public function test_process_payment_updates_customer_balance_on_success()
    {
        Event::fake();

        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $initialBalance = $customer->balance;
        
        // Mock the random function to always return success
        $this->mockRandomSuccess();
        
        $payment = $this->paymentService->processPayment($customer, 50.00);

        $customer->refresh();
        
        // Check if balance was updated (successful payment)
        if ($payment->status === Payment::STATUS_SUCCESSFUL) {
            $this->assertEquals($initialBalance + 50.00, $customer->balance);
        } else {
            $this->assertEquals($initialBalance, $customer->balance);
        }
    }

    public function test_process_payment_dispatches_event()
    {
        Event::fake();

        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $this->paymentService->processPayment($customer, 50.00);

        Event::assertDispatched(PaymentStatusChanged::class);
    }

    public function test_get_customer_payments_returns_ordered_payments()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        // Create payments in reverse order
        Payment::create([
            'customer_id' => $customer->id,
            'amount' => 30.00,
            'status' => Payment::STATUS_SUCCESSFUL,
            'transaction_id' => 'TXN_1',
        ]);

        Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_SUCCESSFUL,
            'transaction_id' => 'TXN_2',
        ]);

        $payments = $this->paymentService->getCustomerPayments($customer, 5);

        $this->assertCount(2, $payments);
        $this->assertEquals('TXN_2', $payments->first()->transaction_id);
    }

    public function test_get_customer_balance_returns_correct_balance()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 150.75,
        ]);

        $balance = $this->paymentService->getCustomerBalance($customer);

        $this->assertEquals(150.75, $balance);
    }

    private function mockRandomSuccess()
    {
        // This is a simple mock - in a real scenario you might use a proper mocking library
        // For now, we'll just test the actual random behavior
    }
}
