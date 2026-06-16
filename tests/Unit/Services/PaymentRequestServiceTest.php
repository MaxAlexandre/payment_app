<?php

namespace Tests\Unit\Services;

use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\ExchangeRateService;
use App\Services\PaymentRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class PaymentRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentRequestService $service;
    private MockInterface $exchangeServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock do ExchangeRateService para não fazer chamadas reais à API
        $this->exchangeServiceMock = Mockery::mock(ExchangeRateService::class);

        $this->service = new PaymentRequestService($this->exchangeServiceMock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ──────────────────────────────────────────────
    // create()
    // ──────────────────────────────────────────────

    /** @test */
    public function it_creates_a_payment_request_with_correct_data(): void
    {
        $user = User::factory()->create(['currency' => 'BRL', 'role' => 'employee']);

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')
            ->once()
            ->with('BRL')
            ->andReturn([
                'rate'       => 5.50,
                'source'     => 'exchangerate-api.com',
                'fetched_at' => now(),
            ]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')
            ->once()
            ->with(550.00, 5.50)
            ->andReturn(100.00);

        $payment = $this->service->create($user, [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
            'description'    => 'Reembolso de viagem',
        ]);

        $this->assertInstanceOf(PaymentRequest::class, $payment);
        $this->assertEquals(550.00,                $payment->amount_local);
        $this->assertEquals('BRL',                 $payment->currency_local);
        $this->assertEquals(100.00,                $payment->amount_eur);
        $this->assertEquals(5.50,                  $payment->exchange_rate);
        $this->assertEquals('exchangerate-api.com',$payment->exchange_rate_source);
        $this->assertEquals('pending',             $payment->status);
        $this->assertEquals('Reembolso de viagem', $payment->description);
        $this->assertEquals($user->id,             $payment->user_id);
    }

    /** @test */
    public function it_sets_expires_at_48_hours_after_creation(): void
    {
        $user = User::factory()->create();

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')
            ->once()
            ->andReturn(['rate' => 5.50, 'source' => 'exchangerate-api.com', 'fetched_at' => now()]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')
            ->once()
            ->andReturn(100.00);

        $before  = now()->addHours(47)->addMinutes(59);
        $payment = $this->service->create($user, [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
        ]);
        $after = now()->addHours(48)->addMinutes(1);

        $this->assertNotNull($payment->expires_at);
        $this->assertTrue($payment->expires_at->between($before, $after));
    }

    /** @test */
    public function it_creates_payment_without_description(): void
    {
        $user = User::factory()->create();

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')
            ->once()
            ->andReturn(['rate' => 1.10, 'source' => 'exchangerate-api.com', 'fetched_at' => now()]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')
            ->once()
            ->andReturn(90.91);

        $payment = $this->service->create($user, [
            'amount_local'   => 100.00,
            'currency_local' => 'USD',
        ]);

        $this->assertNull($payment->description);
        $this->assertEquals('pending', $payment->status);
    }

    /** @test */
    public function it_stores_exchange_rate_as_immutable_at_creation_time(): void
    {
        $user      = User::factory()->create();
        $fetchedAt = now();

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')
            ->once()
            ->andReturn([
                'rate'       => 6.00,
                'source'     => 'exchangerate-api.com',
                'fetched_at' => $fetchedAt,
            ]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')
            ->once()
            ->andReturn(166.67);

        $payment = $this->service->create($user, [
            'amount_local'   => 1000.00,
            'currency_local' => 'BRL',
        ]);

        // A taxa não deve mudar após criação
        $this->assertEquals(6.00, $payment->exchange_rate);
        $this->assertEquals(
            $fetchedAt->toDateTimeString(),
            $payment->exchange_rate_fetched_at->toDateTimeString()
        );
    }

    /** @test */
    public function it_uppercases_currency_code_on_create(): void
    {
        $user = User::factory()->create();

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')
            ->once()
            ->with('BRL') // deve receber em maiúsculo
            ->andReturn(['rate' => 5.50, 'source' => 'exchangerate-api.com', 'fetched_at' => now()]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')
            ->once()
            ->andReturn(100.00);

        $payment = $this->service->create($user, [
            'amount_local'   => 550.00,
            'currency_local' => 'brl', // minúsculo propositalmente
        ]);

        $this->assertEquals('BRL', $payment->currency_local);
    }

    /** @test */
    public function it_persists_payment_request_to_database(): void
    {
        $user = User::factory()->create();

        $this->exchangeServiceMock
            ->shouldReceive('getRateFromEur')->once()
            ->andReturn(['rate' => 5.50, 'source' => 'exchangerate-api.com', 'fetched_at' => now()]);

        $this->exchangeServiceMock
            ->shouldReceive('convertToEur')->once()
            ->andReturn(100.00);

        $this->service->create($user, [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
        ]);

        $this->assertDatabaseHas('payment_requests', [
            'user_id'        => $user->id,
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
            'status'         => 'pending',
        ]);
    }

    // ──────────────────────────────────────────────
    // approve()
    // ──────────────────────────────────────────────

    /** @test */
    public function it_approves_a_pending_payment_request(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $finance  = User::factory()->create(['role' => 'finance']);
        $payment  = PaymentRequest::factory()->create([
            'user_id' => $employee->id,
            'status'  => 'pending',
        ]);

        $result = $this->service->approve($payment, $finance);

        $this->assertEquals('approved',  $result->status);
        $this->assertEquals($finance->id, $result->approved_by);
        $this->assertNotNull($result->approved_at);
    }

    /** @test */
    public function it_persists_approval_to_database(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $payment = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->service->approve($payment, $finance);

        $this->assertDatabaseHas('payment_requests', [
            'id'          => $payment->id,
            'status'      => 'approved',
            'approved_by' => $finance->id,
        ]);
    }

    /** @test */
    public function it_sets_approved_at_timestamp_on_approval(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $payment = PaymentRequest::factory()->create(['status' => 'pending']);

        $before = now()->subSecond();
        $result = $this->service->approve($payment, $finance);
        $after  = now()->addSecond();

        $this->assertTrue($result->approved_at->between($before, $after));
    }

    // ──────────────────────────────────────────────
    // reject()
    // ──────────────────────────────────────────────

    /** @test */
    public function it_rejects_a_pending_payment_request(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $payment = PaymentRequest::factory()->create(['status' => 'pending']);

        $result = $this->service->reject($payment, $finance, 'Documentação incompleta.');

        $this->assertEquals('rejected',                  $result->status);
        $this->assertEquals($finance->id,                $result->approved_by);
        $this->assertEquals('Documentação incompleta.',  $result->rejection_reason);
        $this->assertNotNull($result->approved_at);
    }

    /** @test */
    public function it_persists_rejection_to_database(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $payment = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->service->reject($payment, $finance, 'Valor incorreto.');

        $this->assertDatabaseHas('payment_requests', [
            'id'               => $payment->id,
            'status'           => 'rejected',
            'approved_by'      => $finance->id,
            'rejection_reason' => 'Valor incorreto.',
        ]);
    }

    /** @test */
    public function it_stores_rejection_reason(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $payment = PaymentRequest::factory()->create(['status' => 'pending']);
        $reason  = 'Falta de orçamento no departamento.';

        $result = $this->service->reject($payment, $finance, $reason);

        $this->assertEquals($reason, $result->rejection_reason);
    }

    // ──────────────────────────────────────────────
    // listForUser()
    // ──────────────────────────────────────────────

    /** @test */
    public function it_returns_paginated_results(): void
    {
        $user = User::factory()->create(['role' => 'employee']);
        PaymentRequest::factory()->count(5)->create(['user_id' => $user->id]);

        $result = $this->service->listForUser($user);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    /** @test */
    public function employee_sees_only_own_payment_requests(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $other    = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(3)->create(['user_id' => $employee->id]);
        PaymentRequest::factory()->count(2)->create(['user_id' => $other->id]);

        $result = $this->service->listForUser($employee);

        $this->assertCount(3, $result->items());

        foreach ($result->items() as $payment) {
            $this->assertEquals($employee->id, $payment->user_id);
        }
    }

    /** @test */
    public function finance_user_sees_all_payment_requests(): void
    {
        $finance   = User::factory()->create(['role' => 'finance']);
        $employee1 = User::factory()->create(['role' => 'employee']);
        $employee2 = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(3)->create(['user_id' => $employee1->id]);
        PaymentRequest::factory()->count(2)->create(['user_id' => $employee2->id]);

        $result = $this->service->listForUser($finance);

        $this->assertEquals(5, $result->total());
    }

    /** @test */
    public function it_filters_by_status_for_employee(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'pending']);
        PaymentRequest::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'approved']);

        $result = $this->service->listForUser($user, 'pending');

        $this->assertCount(3, $result->items());

        foreach ($result->items() as $payment) {
            $this->assertEquals('pending', $payment->status);
        }
    }

    /** @test */
    public function it_filters_by_status_for_finance(): void
    {
        $finance   = User::factory()->create(['role' => 'finance']);
        $employee1 = User::factory()->create(['role' => 'employee']);
        $employee2 = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(2)->create(['user_id' => $employee1->id, 'status' => 'approved']);
        PaymentRequest::factory()->count(3)->create(['user_id' => $employee2->id, 'status' => 'rejected']);

        $result = $this->service->listForUser($finance, 'approved');

        $this->assertEquals(2, $result->total());
    }

    /** @test */
    public function it_returns_empty_paginator_when_no_results(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $result = $this->service->listForUser($user);

        $this->assertCount(0, $result->items());
        $this->assertEquals(0, $result->total());
    }

    // ──────────────────────────────────────────────
    // expireOldRequests()
    // ──────────────────────────────────────────────

    /** @test */
    public function it_expires_pending_requests_older_than_48_hours(): void
    {
        $user = User::factory()->create();

        // Deve expirar — expires_at no passado
        PaymentRequest::factory()->count(3)->create([
            'user_id'    => $user->id,
            'status'     => 'pending',
            'expires_at' => now()->subHours(49),
        ]);

        // Não deve expirar — expires_at no futuro
        PaymentRequest::factory()->count(2)->create([
            'user_id'    => $user->id,
            'status'     => 'pending',
            'expires_at' => now()->addHours(10),
        ]);

        $count = $this->service->expireOldRequests();

        $this->assertEquals(3, $count);

        $this->assertDatabaseCount('payment_requests', 5);

        $this->assertEquals(3, PaymentRequest::where('status', 'expired')->count());
        $this->assertEquals(2, PaymentRequest::where('status', 'pending')->count());
    }

    /** @test */
    public function it_does_not_expire_already_approved_requests(): void
    {
        $user = User::factory()->create();

        PaymentRequest::factory()->create([
            'user_id'    => $user->id,
            'status'     => 'approved',
            'expires_at' => now()->subHours(49),
        ]);

        $count = $this->service->expireOldRequests();

        $this->assertEquals(0, $count);
        $this->assertDatabaseHas('payment_requests', ['status' => 'approved']);
    }

    /** @test */
    public function it_does_not_expire_already_rejected_requests(): void
    {
        $user = User::factory()->create();

        PaymentRequest::factory()->create([
            'user_id'    => $user->id,
            'status'     => 'rejected',
            'expires_at' => now()->subHours(49),
        ]);

        $count = $this->service->expireOldRequests();

        $this->assertEquals(0, $count);
        $this->assertDatabaseHas('payment_requests', ['status' => 'rejected']);
    }

    /** @test */
    public function it_returns_zero_when_no_requests_to_expire(): void
    {
        $count = $this->service->expireOldRequests();

        $this->assertEquals(0, $count);
    }

    /** @test */
    public function it_does_not_expire_pending_requests_within_48_hours(): void
    {
        $user = User::factory()->create();

        PaymentRequest::factory()->count(3)->create([
            'user_id'    => $user->id,
            'status'     => 'pending',
            'expires_at' => now()->addHours(1),
        ]);

        $count = $this->service->expireOldRequests();

        $this->assertEquals(0, $count);
        $this->assertEquals(3, PaymentRequest::where('status', 'pending')->count());
    }
}
