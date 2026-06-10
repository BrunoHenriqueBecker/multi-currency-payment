<?php

namespace Tests\Feature;

use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;
    private User $financeUser;
    private string $employeeToken;
    private string $financeToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create([
            'role' => 'employee',
            'country' => 'Brazil',
            'currency' => 'BRL',
        ]);

        $this->financeUser = User::factory()->create([
            'role' => 'finance',
            'country' => 'Portugal',
            'currency' => 'EUR',
        ]);

        $this->employeeToken = $this->employee->createToken('test')->plainTextToken;
        $this->financeToken = $this->financeUser->createToken('test')->plainTextToken;
    }

    /**
     * Test employee can create a payment request.
     */
    public function test_employee_can_create_payment_request(): void
    {
        $this->mockExchangeRateService();

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->postJson('/api/payment-requests', [
                             'amount' => 1000.00,
                             'currency' => 'BRL',
                             'description' => 'Office supplies',
                         ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'payment_request' => [
                         'id',
                         'user_id',
                         'amount',
                         'currency',
                         'exchange_rate',
                         'exchange_rate_source',
                         'exchange_rate_timestamp',
                         'amount_in_eur',
                         'status',
                         'description',
                     ],
                 ]);

        $this->assertDatabaseHas('payment_requests', [
            'user_id' => $this->employee->id,
            'amount' => 1000.00,
            'currency' => 'BRL',
            'status' => 'pending',
        ]);
    }

    /**
     * Test payment request creation fails with invalid data.
     */
    public function test_payment_request_creation_fails_with_invalid_data(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->postJson('/api/payment-requests', [
                             'amount' => -100,
                             'currency' => 'INVALID',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['amount', 'currency']);
    }

    /**
     * Test payment request creation fails without amount.
     */
    public function test_payment_request_creation_fails_without_amount(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->postJson('/api/payment-requests', [
                             'currency' => 'BRL',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['amount']);
    }

    /**
     * Test employee can view their own payment requests.
     */
    public function test_employee_can_view_own_payment_requests(): void
    {
        PaymentRequest::factory()->count(3)->create([
            'user_id' => $this->employee->id,
        ]);

        // Create another user's payment request
        PaymentRequest::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->getJson('/api/payment-requests');

        $response->assertStatus(200);

        // Employee should only see their own 3 requests
        $this->assertCount(3, $response->json('data'));
    }

    /**
     * Test finance user can view all payment requests.
     */
    public function test_finance_user_can_view_all_payment_requests(): void
    {
        PaymentRequest::factory()->count(3)->create([
            'user_id' => $this->employee->id,
        ]);

        PaymentRequest::factory()->count(2)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->financeToken}")
                         ->getJson('/api/payment-requests');

        $response->assertStatus(200);

        // Finance user should see all 5 requests
        $this->assertCount(5, $response->json('data'));
    }

    /**
     * Test filtering payment requests by status.
     */
    public function test_can_filter_payment_requests_by_status(): void
    {
        PaymentRequest::factory()->count(2)->create([
            'user_id' => $this->employee->id,
            'status' => 'pending',
        ]);

        PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'approved',
            'approved_by' => $this->financeUser->id,
            'approved_at' => now(),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->getJson('/api/payment-requests?status=pending');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Test employee can view a specific payment request.
     */
    public function test_employee_can_view_specific_payment_request(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->getJson("/api/payment-requests/{$paymentRequest->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'payment_request' => [
                         'id',
                         'user_id',
                         'amount',
                         'currency',
                         'exchange_rate',
                         'exchange_rate_source',
                         'amount_in_eur',
                         'status',
                     ],
                 ]);
    }

    /**
     * Test employee cannot view another user's payment request.
     */
    public function test_employee_cannot_view_other_users_payment_request(): void
    {
        $otherUser = User::factory()->create();
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->getJson("/api/payment-requests/{$paymentRequest->id}");

        $response->assertStatus(403);
    }

    /**
     * Test finance user can approve a pending payment request.
     */
    public function test_finance_user_can_approve_payment_request(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->financeToken}")
                         ->patchJson("/api/payment-requests/{$paymentRequest->id}", [
                             'status' => 'approved',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Payment request approved successfully.',
                 ]);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $paymentRequest->id,
            'status' => 'approved',
            'approved_by' => $this->financeUser->id,
        ]);
    }

    /**
     * Test finance user can reject a pending payment request.
     */
    public function test_finance_user_can_reject_payment_request(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->financeToken}")
                         ->patchJson("/api/payment-requests/{$paymentRequest->id}", [
                             'status' => 'rejected',
                         ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Payment request rejected successfully.',
                 ]);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $paymentRequest->id,
            'status' => 'rejected',
            'approved_by' => $this->financeUser->id,
        ]);
    }

    /**
     * Test employee cannot approve payment requests.
     */
    public function test_employee_cannot_approve_payment_request(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->patchJson("/api/payment-requests/{$paymentRequest->id}", [
                             'status' => 'approved',
                         ]);

        $response->assertStatus(403);
    }

    /**
     * Test cannot update non-pending payment request.
     */
    public function test_cannot_update_non_pending_payment_request(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'approved',
            'approved_by' => $this->financeUser->id,
            'approved_at' => now(),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->financeToken}")
                         ->patchJson("/api/payment-requests/{$paymentRequest->id}", [
                             'status' => 'rejected',
                         ]);

        $response->assertStatus(422);
    }

    /**
     * Test invalid status value is rejected.
     */
    public function test_invalid_status_value_is_rejected(): void
    {
        $paymentRequest = PaymentRequest::factory()->create([
            'user_id' => $this->employee->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->financeToken}")
                         ->patchJson("/api/payment-requests/{$paymentRequest->id}", [
                             'status' => 'invalid_status',
                         ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status']);
    }

    /**
     * Test exchange rate is stored immutably.
     */
    public function test_exchange_rate_is_stored_immutably(): void
    {
        $this->mockExchangeRateService(0.17);

        $response = $this->withHeader('Authorization', "Bearer {$this->employeeToken}")
                         ->postJson('/api/payment-requests', [
                             'amount' => 1000.00,
                             'currency' => 'BRL',
                             'description' => 'Test immutability',
                         ]);

        $response->assertStatus(201);

        $paymentRequest = PaymentRequest::first();
        $this->assertEquals(0.17, (float) $paymentRequest->exchange_rate);

        // Verify the rate doesn't change even if we fetch again
        $this->mockExchangeRateService(0.20);

        $freshRequest = PaymentRequest::find($paymentRequest->id);
        $this->assertEquals(0.17, (float) $freshRequest->exchange_rate);
    }

    /**
     * Test unauthenticated user cannot access payment requests.
     */
    public function test_unauthenticated_user_cannot_access_payment_requests(): void
    {
        $response = $this->getJson('/api/payment-requests');
        $response->assertStatus(401);
    }

    /**
     * Helper to mock the ExchangeRateService.
     */
    private function mockExchangeRateService(float $rate = 0.17): void
    {
        $mock = Mockery::mock(ExchangeRateService::class);
        $mock->shouldReceive('convertToEur')
             ->andReturn([
                 'amount_in_eur' => round(1000 * $rate, 2),
                 'rate' => $rate,
                 'source' => 'api.exchangerate-api.com',
                 'timestamp' => now()->toIso8601String(),
             ]);

        $this->app->instance(ExchangeRateService::class, $mock);
    }
}
