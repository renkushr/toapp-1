<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\InvestorInvitation;
use App\Models\InvestorInvestment;
use App\Models\InvestorPackage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Lightweight investor flow checks.
 * Uses only the investor migration so the suite does not depend on legacy MySQL migrations.
 */
class InvestorFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'toapp.investor_route_mode' => 'path',
            'toapp.investor_allow_test_payments' => true,
            'toapp.investor_url' => 'http://localhost',
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\MaintenanceMode::class);

        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_11_17_000001_create_investor_system.php',
            '--force' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('investor_audit_logs');
        Schema::dropIfExists('investor_investments');
        Schema::dropIfExists('investor_packages');
        Schema::dropIfExists('investor_invitations');
        Schema::dropIfExists('investors');

        parent::tearDown();
    }

    public function test_investor_can_register_with_valid_invitation_code(): void
    {
        $invitation = InvestorInvitation::create([
            'name' => 'Test Person',
            'email' => 'tester@example.com',
            'code' => 'ABCD1234',
            'status' => InvestorInvitation::STATUS_PENDING,
            'expires_at' => now()->addDays(7),
            'send_count' => 1,
        ]);

        $response = $this->post('/investor/register', [
            'email' => 'tester@example.com',
            'code' => 'ABCD1234',
            'firstname' => 'Test',
            'lastname' => 'Person',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('investor.dashboard'));
        $this->assertDatabaseHas('investors', ['email' => 'tester@example.com']);
        $this->assertEquals(InvestorInvitation::STATUS_USED, $invitation->fresh()->status);
    }

    public function test_investor_can_complete_test_payment_flow(): void
    {
        $investor = Investor::create([
            'firstname' => 'Pay',
            'lastname' => 'Tester',
            'email' => 'pay@example.com',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);

        $package = InvestorPackage::create([
            'name' => 'Demo',
            'description' => 'Demo',
            'min_amount' => 100,
            'max_amount' => 1000,
            'status' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($investor, 'investor');

        $response = $this->post('/investor/packages/' . $package->id . '/invest', [
            'amount' => 200,
            'payment_provider' => 'test',
        ]);

        $investment = InvestorInvestment::first();
        $this->assertNotNull($investment);
        $this->assertEquals(InvestorInvestment::STATUS_REQUESTED, $investment->status);
        $response->assertRedirect(route('investor.payments.test.confirm', $investment));

        $confirm = $this->get(route('investor.payments.test.confirm', $investment));
        $confirm->assertRedirect(route('investor.portfolio.index'));
        $this->assertEquals(InvestorInvestment::STATUS_ACTIVE, $investment->fresh()->status);
        $this->assertEquals(200, $investment->fresh()->amount);
    }

    public function test_amount_must_be_multiple_of_100(): void
    {
        $investor = Investor::create([
            'firstname' => 'Pay',
            'email' => 'pay2@example.com',
            'password' => Hash::make('password123'),
            'status' => true,
        ]);
        $package = InvestorPackage::create([
            'name' => 'Demo',
            'min_amount' => 100,
            'status' => true,
        ]);

        $this->actingAs($investor, 'investor')
            ->from(route('investor.packages.show', $package))
            ->post(route('investor.packages.invest', $package), [
                'amount' => 150,
                'payment_provider' => 'test',
            ])
            ->assertRedirect(route('investor.packages.show', $package))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('investor_investments', 0);
    }
}
