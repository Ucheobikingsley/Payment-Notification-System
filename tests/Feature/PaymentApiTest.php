<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_customers_endpoint_returns_customers()
    {
        Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $response = $this->getJson('/api/customers');

        $response->assertStatus(200)
                ->assertJsonCount(1)
                ->assertJsonStructure([
                    '*' => ['id', 'name', 'email', 'balance']
                ]);
    }

    public function test_get_customer_info_endpoint_returns_customer_data()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_SUCCESSFUL,
            'transaction_id' => 'TXN_1',
        ]);

        $response = $this->getJson("/api/payments/customer-info?customer_id={$customer->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'customer' => ['id', 'name', 'email', 'balance'],
                    'payments' => ['*' => ['id', 'amount', 'status', 'created_at']]
                ]);
    }

    public function test_get_customer_info_endpoint_validates_customer_id()
    {
        $response = $this->getJson('/api/payments/customer-info');

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['customer_id']);
    }

    public function test_process_payment_endpoint_creates_payment()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $response = $this->postJson('/api/payments/process', [
            'customer_id' => $customer->id,
            'amount' => 25.50,
            'description' => 'Test payment',
        ]);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'payment' => ['id', 'transaction_id', 'amount', 'status', 'created_at']
                ]);

        $this->assertDatabaseHas('payments', [
            'customer_id' => $customer->id,
            'amount' => 25.50,
            'description' => 'Test payment',
        ]);
    }

    public function test_process_payment_endpoint_validates_input()
    {
        $response = $this->postJson('/api/payments/process', [
            'amount' => 'invalid',
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['customer_id', 'amount']);
    }

    public function test_get_payment_status_endpoint_returns_payment_data()
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
            'balance' => 100.00,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 50.00,
            'status' => Payment::STATUS_SUCCESSFUL,
            'transaction_id' => 'TXN_1',
        ]);

        $response = $this->getJson("/api/payments/{$payment->id}/status");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'payment' => [
                        'id',
                        'transaction_id',
                        'amount',
                        'status',
                        'description',
                        'processed_at',
                        'created_at',
                        'customer' => ['id', 'name', 'balance']
                    ]
                ]);
    }

    public function test_get_payment_status_endpoint_returns_404_for_invalid_payment()
    {
        $response = $this->getJson('/api/payments/999/status');

        $response->assertStatus(404);
    }
}
