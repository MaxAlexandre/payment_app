<?php

namespace Tests\Feature\Api;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentRequestApiTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    private function fakeExchangeApi(string $currency = 'BRL', float $rate = 5.50): void
    {
        Http::fake([
            'api.exchangerate-api.com/*' => Http::response([
                'rates' => [$currency => $rate],
            ], 200),
        ]);
    }

    private function fakeExchangeApiDown(): void
    {
        Http::fake([
            'api.exchangerate-api.com/*' => Http::response([], 500),
        ]);
    }

    private function actingAsEmployee(): array
    {
        $user  = User::factory()->create(['role' => 'employee', 'currency' => 'BRL']);
        $token = $user->createToken('api-token')->plainTextToken;

        return [$user, $token];
    }

    private function actingAsFinance(): array
    {
        $user  = User::factory()->create(['role' => 'finance', 'currency' => 'EUR']);
        $token = $user->createToken('api-token')->plainTextToken;

        return [$user, $token];
    }

    private function authHeader(string $token): array
    {
        return [
            'Authorization' => "Bearer $token",
            'Accept'        => 'application/json',
        ];
    }

    // ══════════════════════════════════════════════
    // AUTH — Register
    // ══════════════════════════════════════════════

    /** @test */
    public function register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Carlos Silva',
            'email'                 => 'carlos@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'currency'              => 'BRL',
            'country'               => 'BR',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email', 'currency', 'role'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'carlos@example.com']);
    }

    /** @test */
    public function register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'carlos@example.com']);

        $this->postJson('/api/auth/register', [
            'name'                  => 'Outro Carlos',
            'email'                 => 'carlos@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'currency'              => 'BRL',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function register_fails_with_invalid_currency_code(): void
    {
        $this->postJson('/api/auth/register', [
            'name'                  => 'Carlos Silva',
            'email'                 => 'carlos@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'currency'              => 'INVALIDO',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['currency']);
    }

    /** @test */
    public function register_fails_with_missing_required_fields(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'currency']);
    }

    /** @test */
    public function register_fails_when_password_confirmation_does_not_match(): void
    {
        $this->postJson('/api/auth/register', [
            'name'                  => 'Carlos Silva',
            'email'                 => 'carlos@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'diferente123',
            'currency'              => 'BRL',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    // ══════════════════════════════════════════════
    // AUTH — Login
    // ══════════════════════════════════════════════

    /** @test */
    public function login_returns_token_with_valid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'carlos@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'carlos@example.com',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'user']);
    }

    /** @test */
    public function login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'carlos@example.com']);

        $this->postJson('/api/auth/login', [
            'email'    => 'carlos@example.com',
            'password' => 'senha_errada',
        ])->assertStatus(401)
            ->assertJson(['message' => 'Credenciais inválidas.']);
    }

    /** @test */
    public function login_fails_with_nonexistent_email(): void
    {
        $this->postJson('/api/auth/login', [
            'email'    => 'naoexiste@example.com',
            'password' => 'password123',
        ])->assertStatus(401);
    }

    /** @test */
    public function login_fails_with_missing_fields(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    // ══════════════════════════════════════════════
    // AUTH — Logout
    // ══════════════════════════════════════════════

    /** @test */
    /** @test */
    public function logout_revokes_token(): void
    {
        [, $token] = $this->actingAsEmployee();

        // 1. Confirma que o token funciona antes do logout
        $this->getJson('/api/payment-requests', $this->authHeader($token))
            ->assertStatus(200);

        // 2. Faz o logout
        $this->postJson('/api/auth/logout', [], $this->authHeader($token))
            ->assertStatus(200)
            ->assertJson(['message' => 'Logout realizado com sucesso.']);

        // 3. Verifica que o token foi deletado do banco
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /** @test */
    public function logout_fails_without_token(): void
    {
        $this->postJson('/api/auth/logout', [], ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // ══════════════════════════════════════════════
    // PAYMENT REQUESTS — Store
    // ══════════════════════════════════════════════

    /** @test */
    public function employee_can_create_payment_request(): void
    {
        $this->fakeExchangeApi('BRL', 5.50);
        [, $token] = $this->actingAsEmployee();

        $response = $this->postJson('/api/payment-requests', [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
            'description'    => 'Reembolso de viagem',
        ], $this->authHeader($token));

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount_local', 550)
            ->assertJsonPath('data.currency_local', 'BRL')
            ->assertJsonPath('data.amount_eur', 100)
            ->assertJsonPath('data.exchange_rate', 5.50)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id', 'status', 'amount_local', 'currency_local',
                    'amount_eur', 'exchange_rate', 'exchange_rate_source',
                    'exchange_rate_fetched_at', 'expires_at',
                ],
            ]);
    }

    /** @test */
    public function payment_request_is_persisted_to_database(): void
    {
        $this->fakeExchangeApi('BRL', 5.50);
        [$user, $token] = $this->actingAsEmployee();

        $this->postJson('/api/payment-requests', [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
        ], $this->authHeader($token));

        $this->assertDatabaseHas('payment_requests', [
            'user_id'        => $user->id,
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
            'status'         => 'pending',
        ]);
    }

    /** @test */
    public function create_payment_fails_without_authentication(): void
    {
        $this->postJson('/api/payment-requests', [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
        ], ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    /** @test */
    public function create_payment_fails_with_invalid_amount(): void
    {
        [, $token] = $this->actingAsEmployee();

        // Valor zero
        $this->postJson('/api/payment-requests', [
            'amount_local'   => 0,
            'currency_local' => 'BRL',
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount_local']);

        // Valor negativo
        $this->postJson('/api/payment-requests', [
            'amount_local'   => -100,
            'currency_local' => 'BRL',
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount_local']);
    }

    /** @test */
    public function create_payment_fails_with_invalid_currency_code(): void
    {
        [, $token] = $this->actingAsEmployee();

        $this->postJson('/api/payment-requests', [
            'amount_local'   => 100.00,
            'currency_local' => 'INVALIDO',
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['currency_local']);
    }

    /** @test */
    public function create_payment_returns_502_when_exchange_api_is_down(): void
    {
        $this->fakeExchangeApiDown();
        [, $token] = $this->actingAsEmployee();

        $this->postJson('/api/payment-requests', [
            'amount_local'   => 550.00,
            'currency_local' => 'BRL',
        ], $this->authHeader($token))
            ->assertStatus(502);
    }

    // ══════════════════════════════════════════════
    // PAYMENT REQUESTS — Index
    // ══════════════════════════════════════════════

    /** @test */
    public function employee_sees_only_own_payment_requests(): void
    {
        [$employee, $token] = $this->actingAsEmployee();
        $other              = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(3)->create(['user_id' => $employee->id]);
        PaymentRequest::factory()->count(2)->create(['user_id' => $other->id]);

        $response = $this->getJson('/api/payment-requests', $this->authHeader($token));

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function finance_sees_all_payment_requests(): void
    {
        [, $token] = $this->actingAsFinance();

        $emp1 = User::factory()->create(['role' => 'employee']);
        $emp2 = User::factory()->create(['role' => 'employee']);

        PaymentRequest::factory()->count(3)->create(['user_id' => $emp1->id]);
        PaymentRequest::factory()->count(2)->create(['user_id' => $emp2->id]);

        $response = $this->getJson('/api/payment-requests', $this->authHeader($token));

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 5);
    }

    /** @test */
    public function can_filter_payment_requests_by_status(): void
    {
        [$employee, $token] = $this->actingAsEmployee();

        PaymentRequest::factory()->count(3)->create(['user_id' => $employee->id, 'status' => 'pending']);
        PaymentRequest::factory()->count(2)->create(['user_id' => $employee->id, 'status' => 'approved']);

        $this->getJson('/api/payment-requests?status=pending', $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/payment-requests?status=approved', $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function filter_with_invalid_status_returns_422(): void
    {
        [, $token] = $this->actingAsEmployee();

        $this->getJson('/api/payment-requests?status=invalido', $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    // ══════════════════════════════════════════════
    // PAYMENT REQUESTS — Show
    // ══════════════════════════════════════════════

    /** @test */
    public function employee_can_view_own_payment_request(): void
    {
        [$employee, $token] = $this->actingAsEmployee();
        $payment = PaymentRequest::factory()->create(['user_id' => $employee->id]);

        $this->getJson("/api/payment-requests/{$payment->id}", $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonPath('data.id', $payment->id);
    }

    /** @test */
    public function employee_cannot_view_another_users_payment_request(): void
    {
        [, $token]    = $this->actingAsEmployee();
        $other        = User::factory()->create(['role' => 'employee']);
        $payment      = PaymentRequest::factory()->create(['user_id' => $other->id]);

        $this->getJson("/api/payment-requests/{$payment->id}", $this->authHeader($token))
            ->assertStatus(403);
    }

    /** @test */
    public function finance_can_view_any_payment_request(): void
    {
        [, $token] = $this->actingAsFinance();
        $employee  = User::factory()->create(['role' => 'employee']);
        $payment   = PaymentRequest::factory()->create(['user_id' => $employee->id]);

        $this->getJson("/api/payment-requests/{$payment->id}", $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonPath('data.id', $payment->id);
    }

    /** @test */
    public function show_returns_404_for_nonexistent_payment(): void
    {
        [, $token] = $this->actingAsFinance();

        $this->getJson('/api/payment-requests/uuid-inexistente', $this->authHeader($token))
            ->assertStatus(404);
    }

    // ══════════════════════════════════════════════
    // PAYMENT REQUESTS — UpdateStatus (approve)
    // ══════════════════════════════════════════════

    /** @test */
    public function finance_can_approve_pending_payment(): void
    {
        [$employee]   = $this->actingAsEmployee();
        [, $token]    = $this->actingAsFinance();
        $payment      = PaymentRequest::factory()->create([
            'user_id' => $employee->id,
            'status'  => 'pending',
        ]);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'approve',
        ], $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        $this->assertDatabaseHas('payment_requests', [
            'id'     => $payment->id,
            'status' => 'approved',
        ]);
    }

    /** @test */
    public function finance_can_reject_pending_payment(): void
    {
        [$employee]   = $this->actingAsEmployee();
        [, $token]    = $this->actingAsFinance();
        $payment      = PaymentRequest::factory()->create([
            'user_id' => $employee->id,
            'status'  => 'pending',
        ]);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action'           => 'reject',
            'rejection_reason' => 'Documentação incompleta.',
        ], $this->authHeader($token))
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Documentação incompleta.');
    }

    /** @test */
    public function employee_cannot_approve_payment(): void
    {
        [, $token] = $this->actingAsEmployee();
        $payment   = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'approve',
        ], $this->authHeader($token))
            ->assertStatus(403);
    }

    /** @test */
    public function employee_cannot_reject_payment(): void
    {
        [, $token] = $this->actingAsEmployee();
        $payment   = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action'           => 'reject',
            'rejection_reason' => 'Motivo qualquer.',
        ], $this->authHeader($token))
            ->assertStatus(403);
    }

    /** @test */
    public function cannot_approve_already_approved_payment(): void
    {
        [, $token] = $this->actingAsFinance();
        $payment   = PaymentRequest::factory()->create(['status' => 'approved']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'approve',
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonPath('current_status', 'approved');
    }

    /** @test */
    public function cannot_reject_already_rejected_payment(): void
    {
        [, $token] = $this->actingAsFinance();
        $payment   = PaymentRequest::factory()->create(['status' => 'rejected']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action'           => 'reject',
            'rejection_reason' => 'Novo motivo.',
        ], $this->authHeader($token))
            ->assertStatus(422);
    }

    /** @test */
    public function cannot_approve_expired_payment(): void
    {
        [, $token] = $this->actingAsFinance();
        $payment   = PaymentRequest::factory()->create(['status' => 'expired']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'approve',
        ], $this->authHeader($token))
            ->assertStatus(422);
    }

    /** @test */
    public function reject_requires_rejection_reason(): void
    {
        [, $token] = $this->actingAsFinance();
        $payment   = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'reject',
            // sem rejection_reason
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rejection_reason']);
    }

    /** @test */
    public function update_status_fails_with_invalid_action(): void
    {
        [, $token] = $this->actingAsFinance();
        $payment   = PaymentRequest::factory()->create(['status' => 'pending']);

        $this->patchJson("/api/payment-requests/{$payment->id}/status", [
            'action' => 'acao_invalida',
        ], $this->authHeader($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['action']);
    }
}
