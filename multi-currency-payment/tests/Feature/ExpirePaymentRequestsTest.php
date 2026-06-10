<?php

namespace Tests\Feature;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpirePaymentRequestsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test pending requests older than 48 hours are expired.
     */
    public function test_pending_requests_older_than_48_hours_are_expired(): void
    {
        $user = User::factory()->create();

        // Create a payment request that is 49 hours old
        $oldRequest = PaymentRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'created_at' => now()->subHours(49),
        ]);

        // Create a recent pending request (should NOT be expired)
        $recentRequest = PaymentRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'created_at' => now()->subHours(10),
        ]);

        $this->artisan('payments:expire')
             ->expectsOutputToContain('Expired 1 payment request(s)')
             ->assertExitCode(0);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $oldRequest->id,
            'status' => 'expired',
        ]);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $recentRequest->id,
            'status' => 'pending',
        ]);
    }

    /**
     * Test approved requests are not expired.
     */
    public function test_approved_requests_are_not_expired(): void
    {
        $user = User::factory()->create();
        $financeUser = User::factory()->finance()->create();

        $approvedRequest = PaymentRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'approved',
            'approved_by' => $financeUser->id,
            'approved_at' => now()->subHours(50),
            'created_at' => now()->subHours(72),
        ]);

        $this->artisan('payments:expire')
             ->expectsOutputToContain('Expired 0 payment request(s)')
             ->assertExitCode(0);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $approvedRequest->id,
            'status' => 'approved',
        ]);
    }

    /**
     * Test no requests to expire outputs zero count.
     */
    public function test_no_requests_to_expire(): void
    {
        $this->artisan('payments:expire')
             ->expectsOutputToContain('Expired 0 payment request(s)')
             ->assertExitCode(0);
    }

    /**
     * Test multiple expired requests are handled correctly.
     */
    public function test_multiple_expired_requests_are_handled(): void
    {
        $user = User::factory()->create();

        PaymentRequest::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'created_at' => now()->subHours(50),
        ]);

        $this->artisan('payments:expire')
             ->expectsOutputToContain('Expired 3 payment request(s)')
             ->assertExitCode(0);
    }
}
