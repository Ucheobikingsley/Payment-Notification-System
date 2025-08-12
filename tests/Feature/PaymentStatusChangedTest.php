<?php

namespace Tests\Feature;

use App\Events\PaymentStatusChanged;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PaymentStatusChangedTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_status_changed_event_is_dispatched()
    {
        Event::fake();

        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_PENDING,
        ]);

        $event = new PaymentStatusChanged($payment, 'pending', 'successful');
        event($event);

        Event::assertDispatched(PaymentStatusChanged::class);
    }

    public function test_payment_status_changed_event_broadcasts_on_correct_channel()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_PENDING,
        ]);

        $event = new PaymentStatusChanged($payment, 'pending', 'successful');
        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertEquals('customer.' . $customer->id, $channels[0]->name);
    }

    public function test_payment_status_changed_event_contains_correct_data()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_PENDING,
        ]);

        $event = new PaymentStatusChanged($payment, 'pending', 'successful');
        $broadcastData = $event->broadcastWith();

        $this->assertEquals($payment->id, $broadcastData['payment_id']);
        $this->assertEquals($customer->id, $broadcastData['customer_id']);
        $this->assertEquals(50.00, $broadcastData['amount']);
        $this->assertEquals('pending', $broadcastData['old_status']);
        $this->assertEquals('successful', $broadcastData['new_status']);
        $this->assertArrayHasKey('timestamp', $broadcastData);
        $this->assertEquals(100.00, $broadcastData['balance']);
    }

    public function test_payment_status_changed_event_has_correct_broadcast_name()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_PENDING,
        ]);

        $event = new PaymentStatusChanged($payment, 'pending', 'successful');
        
        $this->assertEquals('payment.status.changed', $event->broadcastAs());
    }
}
